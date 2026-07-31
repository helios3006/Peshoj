"""
Abstract base class for all site-specific scrapers.

Subclass contract
-----------------
1.  Set the class-level `domain` attribute (e.g. ``domain = "neptun.al"``).
2.  Implement the three abstract methods:
    - ``fetch_products(page)``  → raw HTTP response payload
    - ``parse_response(raw)``   → list of raw product dicts
    - ``normalize_data(item)``  → validated ScrapedProduct

Everything else (retry logic, pagination, error classification) is handled
here so individual scrapers stay thin.
"""
from __future__ import annotations

import logging
from abc import ABC, abstractmethod
from typing import Any, Generic, TypeVar

import httpx
from tenacity import (
    retry,
    retry_if_exception_type,
    stop_after_attempt,
    wait_exponential,
)

from .models import ScrapedProduct
from .utils.brand import extract_brand_from_title

RawData = TypeVar("RawData")

logger = logging.getLogger(__name__)


# ── Custom exceptions ──────────────────────────────────────────────────────


class ScraperError(Exception):
    """Base class for all scraper-level errors."""


class RateLimitError(ScraperError):
    """HTTP 429 — back off and retry."""


class AntiBlockError(ScraperError):
    """HTTP 403 / CAPTCHA wall — stop scraping this session."""


class EmptyResponseError(ScraperError):
    """Server returned 200 but with no usable content."""


# ── Base scraper ───────────────────────────────────────────────────────────


class BaseScraper(ABC, Generic[RawData]):
    """
    Abstract base scraper.  All site-specific scrapers inherit from this.

    Parameters
    ----------
    client   : Pre-configured ``httpx.AsyncClient`` (see ``http_client.py``).
    category : Category name to attach to every product from this run.
    config   : Optional site-level config dict loaded from ``sites.yaml``.
    """

    domain: str  # Must be overridden by every subclass
    platform: str = "unknown"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        if not getattr(self.__class__, "domain", None):
            raise TypeError(
                f"{self.__class__.__name__} must define a non-empty `domain` class attribute"
            )
        self.client = client
        self.category = category
        self.config = config or {}
        self._log = logging.getLogger(f"{__name__}.{self.__class__.__name__}")

    # ── Abstract interface (subclasses must implement) ─────────────────────

    @abstractmethod
    async def fetch_products(self, page: int = 1) -> RawData:
        """
        Execute an HTTP request and return the raw response payload.

        This may be a JSON dict/list (for API scrapers) or an HTML string
        (for HTML scrapers).  The return type is passed directly to
        ``parse_response``.

        Raise ``ScraperError`` (or a subclass) for unrecoverable failures.
        The base ``_fetch_with_retry`` wrapper handles HTTP status errors
        before calling this method, but implementors may raise ScraperError
        themselves for platform-specific conditions (e.g. empty JSON body).
        """

    @abstractmethod
    def parse_response(self, raw_data: RawData) -> list[dict[str, Any]]:
        """
        Extract raw product dicts from the response payload.

        Return an **empty list** to signal "no more pages" and stop
        pagination — do NOT raise an exception.
        """

    @abstractmethod
    def normalize_data(self, raw_product: dict[str, Any]) -> ScrapedProduct:
        """
        Map a single raw product dict to a validated ``ScrapedProduct``.

        Raise ``pydantic.ValidationError`` or ``ValueError`` for items that
        cannot be normalised.  The orchestration layer will skip them and
        log the error.
        """

    # ── Public orchestration ───────────────────────────────────────────────

    async def scrape(self, max_pages: int = 50) -> list[ScrapedProduct]:
        """
        Run the full scrape: paginate, parse, normalize, collect.

        - Stops early on ``RateLimitError`` or ``AntiBlockError``.
        - Continues on individual item validation failures (logs + skips).
        - Returns all successfully normalised products.
        """
        results: list[ScrapedProduct] = []

        for page in range(1, max_pages + 1):
            self._log.info("Scraping %s — page %d", self.domain, page)

            try:
                raw = await self._fetch_with_retry(page)
            except (RateLimitError, AntiBlockError) as exc:
                self._log.warning(
                    "Stopping %s after page %d: %s", self.domain, page, exc
                )
                break
            except ScraperError as exc:
                self._log.error(
                    "Unrecoverable error on %s page %d: %s",
                    self.domain, page, exc,
                )
                break

            items = self.parse_response(raw)
            if not items:
                self._log.info(
                    "No items on page %d for %s — end of catalogue.",
                    page, self.domain,
                )
                break

            for item in items:
                try:
                    product = self.normalize_data(item)
                    if not product.brand:
                        product.brand = extract_brand_from_title(product.title)
                    results.append(product)
                except Exception as exc:
                    self._log.debug(
                        "Skipping item from %s: %s — %s",
                        self.domain,
                        item.get("id") or item.get("name", "?"),
                        exc,
                    )

        self._log.info(
            "Finished scraping %s: %d products collected.",
            self.domain, len(results),
        )
        return results

    # ── Internal retry wrapper ─────────────────────────────────────────────

    @retry(
        retry=retry_if_exception_type(ScraperError),
        stop=stop_after_attempt(3),
        wait=wait_exponential(multiplier=1, min=2, max=30),
        reraise=True,
    )
    async def _fetch_with_retry(self, page: int) -> RawData:
        """Wraps ``fetch_products`` with HTTP error classification and retries."""
        try:
            return await self.fetch_products(page=page)
        except httpx.TimeoutException as exc:
            raise ScraperError(f"Timeout on {self.domain} page {page}") from exc
        except httpx.HTTPStatusError as exc:
            status = exc.response.status_code
            if status == 429:
                raise RateLimitError(
                    f"Rate limited ({status}) on {self.domain} page {page}"
                ) from exc
            if status == 403:
                raise AntiBlockError(
                    f"Blocked ({status}) on {self.domain} page {page}"
                ) from exc
            raise ScraperError(
                f"HTTP {status} on {self.domain} page {page}"
            ) from exc
        except httpx.RequestError as exc:
            raise ScraperError(
                f"Request error on {self.domain} page {page}: {exc}"
            ) from exc
