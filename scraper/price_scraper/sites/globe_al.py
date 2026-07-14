"""
Scraper for globe.al — BeautifulSoup HTML fallback.

globe.al does not expose a public JSON API.  Products are scraped by
parsing the HTML catalogue pages.

Network reverse-engineering notes
----------------------------------
1. Open DevTools → Network → Doc.  Navigate to a category page, e.g.:
       https://globe.al/categories/elektronike
2. Observe the page URL pattern.  Pagination is typically:
       ?page=2, ?faqe=2, or path-based /page/2
3. If products load lazily (XHR after scroll), use the Network → XHR tab
   to find an internal API.  If found, implement as WooCommerceScraper or
   a custom JSON subclass instead of this HTML scraper.

Selector strategy
-----------------
The scraper tries a cascade of CSS selectors (most-specific first).
If none match, it falls back to ``data-*`` attribute detection.
All selectors are configurable via ``sites.yaml`` under the ``selectors``
key so that CSS changes only require a YAML edit, not a code change.
"""
from __future__ import annotations

import re
from typing import Any
from urllib.parse import urljoin

import httpx
from bs4 import BeautifulSoup, Tag

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct

# ── Default selector cascades (override via config["selectors"]) ───────────

_DEFAULT_SELECTORS: dict[str, list[str]] = {
    "product_list": [
        "div.product-card",
        "div.product-item",
        "article.product",
        "li.product",
        "div[data-product-id]",
    ],
    "name": [
        "h2.product-title a",
        "h3.product-title a",
        ".product-name a",
        "a.product-title",
        "h2",
        "h3",
    ],
    "link": ["a.product-link", "a.product-title", "a[href]"],
    "price_sale": [
        ".price-sale",
        ".sale-price",
        "ins .amount",
        ".special-price .price",
        "span.sale",
    ],
    "price_regular": [
        ".price-regular",
        ".regular-price",
        "del .amount",
        ".old-price",
        "span.compare-price",
    ],
    "price_generic": [
        ".price .amount",
        "span.amount",
        ".product-price",
        ".price",
    ],
    "image": ["img.product-image", "img.wp-post-image", "img[data-src]", "img[src]"],
    "out_of_stock": [
        ".out-of-stock",
        ".stock-out",
        "[data-stock='0']",
        ".unavailable",
        ".sold-out",
    ],
    "pagination_next": [
        "a.pagination__next",
        "a.next",
        ".pagination .next",
        "a[rel='next']",
        "a[rel=\"next\"]",
        "[aria-label='Next page']",
    ],
}


class GlobeAlScraper(BaseScraper[str]):
    """
    Concrete HTML scraper for globe.al.

    Configuration keys (``sites.yaml`` → ``config``)
    -------------------------------------------------
    category_path : URL path for the catalogue page, e.g. "/elektronike".
    per_page      : Products per page hint (passed as query param if site
                    supports it).  Defaults to 36.
    selectors     : Dict of CSS selector overrides (merged with defaults).
    base_url      : Override the base URL (default: "https://globe.al").
    """

    domain = "globe.al"
    platform = "html"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
        self._base_url: str = self.config.get("base_url", f"https://{self.domain}")
        self._category_path: str = self.config.get("category_path", "/products")
        self._per_page: int = self.config.get("per_page", 36)
        self._has_next_page: bool = True

        # Merge user selectors over defaults
        user_selectors: dict[str, list[str]] = self.config.get("selectors", {})
        self._sel: dict[str, list[str]] = {
            **_DEFAULT_SELECTORS,
            **{k: v if isinstance(v, list) else [v] for k, v in user_selectors.items()},
        }

    # ── BaseScraper implementation ─────────────────────────────────────────

    async def fetch_products(self, page: int = 1) -> str:
        if not self._has_next_page and page > 1:
            return ""

        url = f"{self._base_url}{self._category_path}"
        params: dict[str, Any] = {"page": page}
        if self._per_page:
            params["per_page"] = self._per_page

        try:
            response = await self.client.get(url, params=params)
            response.raise_for_status()
        except httpx.HTTPStatusError:
            raise
        except httpx.RequestError as exc:
            raise ScraperError(f"Request error for {url}: {exc}") from exc

        return response.text

    def parse_response(self, raw_data: str) -> list[dict[str, Any]]:
        if not raw_data:
            return []

        soup = BeautifulSoup(raw_data, "lxml")

        # Detect whether a next page exists (stop if not)
        self._has_next_page = bool(self._find_first(soup, "pagination_next"))

        cards: list[Tag] = []
        for selector in self._sel["product_list"]:
            cards = soup.select(selector)
            if cards:
                break

        return [self._extract_card(card) for card in cards]

    def normalize_data(self, raw: dict[str, Any]) -> ScrapedProduct:
        external_id = str(raw.get("id") or raw.get("name", "unknown"))
        return ScrapedProduct(
            id=f"{self.domain}:{external_id}",
            title=raw.get("name", ""),
            price=raw.get("price", "0"),
            original_price=raw.get("original_price"),
            category=self.category,
            source_domain=self.domain,
            product_url=raw.get("url", ""),
            image_url=raw.get("image_url"),
            in_stock=raw.get("in_stock", True),
            sku=raw.get("sku"),
        )

    # ── HTML extraction helpers ────────────────────────────────────────────

    def _extract_card(self, card: Tag) -> dict[str, Any]:
        name = self._text(card, "name")
        url = self._href(card)
        sale_price = self._text(card, "price_sale")
        regular_price = self._text(card, "price_regular")
        generic_price = self._text(card, "price_generic")

        current_price = sale_price or generic_price
        original_price = regular_price if (sale_price and regular_price) else None

        image_url = self._image_src(card)
        in_stock = not bool(self._find_first(card, "out_of_stock"))

        external_id = (
            card.get("data-id")
            or card.get("data-product-id")
            or _id_from_url(url)
            or name
        )
        sku = card.get("data-sku") or card.get("data-sku-id") or None

        return {
            "id": str(external_id),
            "name": name,
            "price": current_price,
            "original_price": original_price,
            "url": url,
            "image_url": image_url,
            "in_stock": in_stock,
            "sku": sku,
        }

    def _find_first(self, node: Tag | BeautifulSoup, key: str) -> Tag | None:
        for selector in self._sel.get(key, []):
            found = node.select_one(selector)
            if found:
                return found
        return None

    def _text(self, node: Tag | BeautifulSoup, key: str) -> str:
        el = self._find_first(node, key)
        return el.get_text(strip=True) if el else ""

    def _href(self, card: Tag) -> str:
        el = self._find_first(card, "link")
        if not el:
            return ""
        href: str = el.get("href", "")  # type: ignore[assignment]
        if href and not href.startswith("http"):
            href = urljoin(self._base_url, href)
        return href

    def _image_src(self, card: Tag) -> str | None:
        el = self._find_first(card, "image")
        if not el:
            return None
        src: str = el.get("data-src") or el.get("src") or ""  # type: ignore[assignment]
        if src.startswith("//"):
            src = "https:" + src
        return src or None


def _id_from_url(url: str) -> str | None:
    """Extract a numeric/slug ID from a product URL."""
    match = re.search(r"/(?:product|p)/([^/?#]+)", url)
    return match.group(1) if match else None
