"""
Scraper for pcstore.al — WooCommerce store with locked REST API.

The WooCommerce API requires authentication (returns 401), so products are
scraped from HTML catalogue pages instead.

Key differences from the generic HTML scraper:
- Supports multiple category_paths per category (deep subcategory structure)
- Pagination uses ?paged=N (WooCommerce) instead of ?page=N
- Product name is in h3.product-title (not inside an <a>)
- Subcategory <li> items must be filtered out from the product list
"""
from __future__ import annotations

from typing import Any

import httpx
from bs4 import BeautifulSoup, Tag

from ..base import ScrapedProduct, ScraperError
from .globe_al import GlobeAlScraper


class PcStoreAlScraper(GlobeAlScraper):
    domain = "pcstore.al"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        config = config or {}
        config.setdefault("base_url", "https://pcstore.al")
        super().__init__(client, category, config)
        # Support multiple paths per category (pcstore.al has deep subcategories)
        raw_paths = config.get("category_paths", [])
        self._category_paths: list[str] = raw_paths if raw_paths else [self._category_path]

    async def scrape(self, max_pages: int = 50) -> list[ScrapedProduct]:
        """Scrape all configured category paths and combine results."""
        all_results: list[ScrapedProduct] = []
        for path in self._category_paths:
            self._category_path = path
            self._has_next_page = True
            results = await super().scrape(max_pages=max_pages)
            all_results.extend(results)
        return all_results

    async def fetch_products(self, page: int = 1) -> str:
        if not self._has_next_page and page > 1:
            return ""

        url = f"{self._base_url}{self._category_path}"
        params: dict[str, Any] = {"paged": page}  # WooCommerce uses ?paged=N

        try:
            response = await self.client.get(url, params=params, follow_redirects=True)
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
        self._has_next_page = bool(soup.select_one("a.next"))

        # Filter out subcategory tiles (li.product.product-category)
        cards = [
            c for c in soup.select("li.product")
            if "product-category" not in (c.get("class") or [])
        ]
        return [self._extract_pcstore_card(card) for card in cards]

    def _extract_pcstore_card(self, card: Tag) -> dict[str, Any]:
        name_el = card.select_one("h3.product-title")
        name = name_el.get_text(strip=True) if name_el else ""

        link_el = card.select_one("a.woocommerce-LoopProduct-link")
        url: str = link_el.get("href", "") if link_el else ""  # type: ignore[assignment]

        img_el = card.select_one("img.wp-post-image") or card.select_one("img")
        image_url: str | None = None
        if img_el:
            image_url = img_el.get("data-src") or img_el.get("src") or None  # type: ignore[assignment]

        price_el = card.select_one(".price")
        price_text = price_el.get_text(strip=True) if price_el else ""

        # WooCommerce sale price: <del> is old, <ins> is current
        sale_el = card.select_one(".price ins")
        old_el = card.select_one(".price del")
        sale_price = sale_el.get_text(strip=True) if sale_el else ""
        old_price = old_el.get_text(strip=True) if old_el else ""
        current_price = sale_price or price_text
        original_price = old_price if (sale_price and old_price) else None

        sku_el = card.select_one("[data-product_sku]")
        sku: str | None = sku_el.get("data-product_sku") if sku_el else None  # type: ignore[assignment]

        in_stock = "outofstock" not in " ".join(card.get("class") or [])

        external_id = card.get("id") or url or name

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
