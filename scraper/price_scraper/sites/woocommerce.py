"""
Generic WooCommerce scraper using the public Store API v1.

The WooCommerce Blocks Store API (/wp-json/wc/store/v1/products) is
available **without authentication** on any WooCommerce store running
the Blocks plugin (standard since WC 6.x).

Endpoint
--------
  GET /wp-json/wc/store/v1/products
      ?per_page=<n>
      &page=<n>
      [&category=<slug-or-id>]
      [&search=<term>]

Pagination
----------
Total pages are returned in the ``X-WP-TotalPages`` response header.
The response body is a JSON **array** of product objects.

Concrete subclasses only need to set ``domain`` and optionally override
``_build_api_url`` if the store uses a non-standard path.
"""
from __future__ import annotations

import logging
import re
from typing import Any

import httpx

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct
from ..utils.price import woocommerce_price

logger = logging.getLogger(__name__)

_DEFAULT_PER_PAGE = 100


class WooCommerceScraper(BaseScraper[dict[str, Any]]):
    """
    Reusable scraper for WooCommerce Store API v1.

    Configuration keys (from ``sites.yaml`` → ``config`` dict)
    -----------------------------------------------------------
    per_page       : Products per page (default 100).
    category_id    : Numeric WC category ID to filter by (optional).
    category_slug  : WC category slug to filter by (optional, preferred).
    category_slugs : List of WC slugs to scrape and merge (use instead of
                     category_slug when a platform category spans multiple
                     WC categories on the same store).
    api_path       : Override API path (default "/wp-json/wc/store/v1/products").
    """

    platform = "woocommerce"

    # Subclasses must set this
    domain: str

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
        self._per_page: int = self.config.get("per_page", _DEFAULT_PER_PAGE)
        self._category_id: int | None = self.config.get("category_id")
        self._category_slug: str | None = self.config.get("category_slug")
        # category_slugs lets one platform category span multiple WC categories
        self._category_slugs: list[str] = self.config.get("category_slugs", [])
        self._api_url: str = self._build_api_url()
        self._total_pages: int = 9_999  # sentinel; updated on first response

    def _build_api_url(self) -> str:
        path = self.config.get("api_path", "/wp-json/wc/store/v1/products")
        return f"https://{self.domain}{path}"

    # ── Multi-slug support ─────────────────────────────────────────────────

    async def scrape(self, max_pages: int = 50) -> list[ScrapedProduct]:
        """When category_slugs is set, scrape each WC slug and merge results."""
        if not self._category_slugs:
            return await super().scrape(max_pages=max_pages)

        seen_ids: set[str] = set()
        all_results: list[ScrapedProduct] = []
        for slug in self._category_slugs:
            self._category_slug = slug
            self._total_pages = 9_999
            products = await super().scrape(max_pages=max_pages)
            for p in products:
                if p.id not in seen_ids:
                    seen_ids.add(p.id)
                    all_results.append(p)
        return all_results

    # ── BaseScraper implementation ─────────────────────────────────────────

    async def fetch_products(self, page: int = 1) -> dict[str, Any]:
        if page > self._total_pages:
            return {"items": [], "total_pages": self._total_pages}

        params: dict[str, Any] = {"per_page": self._per_page, "page": page}
        if self._category_slug:
            params["category"] = self._category_slug
        elif self._category_id:
            params["category"] = self._category_id

        try:
            response = await self.client.get(self._api_url, params=params)
            response.raise_for_status()
        except httpx.HTTPStatusError:
            raise
        except httpx.RequestError as exc:
            raise ScraperError(str(exc)) from exc

        total_pages = int(response.headers.get("X-WP-TotalPages", "1"))
        self._total_pages = total_pages

        items = response.json()
        if not isinstance(items, list):
            raise ScraperError(
                f"Unexpected response shape from {self._api_url}: {type(items)}"
            )

        return {"items": items, "total_pages": total_pages, "page": page}

    def parse_response(self, raw_data: dict[str, Any]) -> list[dict[str, Any]]:
        return raw_data.get("items", [])

    def normalize_data(self, raw: dict[str, Any]) -> ScrapedProduct:
        prices_block: dict[str, Any] = raw.get("prices", {})
        minor_unit: int = int(prices_block.get("currency_minor_unit", 0))

        raw_price = prices_block.get("price") or prices_block.get("regular_price", "0")
        raw_regular = prices_block.get("regular_price", "0")

        price = woocommerce_price(str(raw_price), minor_unit)
        on_sale: bool = raw.get("on_sale", False)
        original_price: float | None = None
        if on_sale and raw_regular:
            reg = woocommerce_price(str(raw_regular), minor_unit)
            original_price = reg if reg > price else None

        images: list[dict] = raw.get("images", [])
        image_url: str | None = images[0].get("src") if images else None

        # The Store API v1 product list does not include a `stock_status`
        # string field — only `is_in_stock` / `is_on_backorder` booleans.
        # (A prior version of this code checked a `stock_status` key that
        # never exists here, so it silently defaulted to "in stock" always.)
        in_stock = bool(raw.get("is_in_stock", True)) or bool(
            raw.get("is_on_backorder", False)
        )

        external_id = str(raw.get("id", ""))
        description_raw = raw.get("short_description") or raw.get("description", "")
        description = re.sub(r"<[^>]+>", "", description_raw).strip() or None

        brands: list[dict] = raw.get("brands") or []
        brand = brands[0].get("name") if brands else None

        return ScrapedProduct(
            id=f"{self.domain}:{external_id}",
            title=raw.get("name", ""),
            price=price,
            original_price=original_price,
            category=self.category,
            source_domain=self.domain,
            product_url=raw.get("permalink", ""),
            image_url=image_url,
            in_stock=in_stock,
            sku=raw.get("sku") or None,
            description=description,
            brand=brand,
        )
