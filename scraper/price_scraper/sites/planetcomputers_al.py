"""
Scraper for planetcomputers.al — Magento 2 store.

The site runs Magento 2, not WooCommerce, so the standard WooCommerce API
returns 404. Products are scraped from HTML catalogue pages.

Key differences from the generic HTML scraper:
- Pagination uses ?p=N (Magento) instead of ?page=N
- Product name is extracted from img[alt] because the link text is truncated
- SKU is in form[data-product-sku]
- Final price is in span[data-price-type="finalPrice"]
- Sale/original prices are in span.price__value--special / span.price__value--old
"""
from __future__ import annotations

import html
from typing import Any

import httpx
from bs4 import BeautifulSoup, Tag

from ..base import ScraperError
from .globe_al import GlobeAlScraper


class PlanetComputersAlScraper(GlobeAlScraper):
    domain = "planetcomputers.al"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        config = config or {}
        config.setdefault("base_url", "https://www.planetcomputers.al")
        super().__init__(client, category, config)

    async def fetch_products(self, page: int = 1) -> str:
        if not self._has_next_page and page > 1:
            return ""

        url = f"{self._base_url}{self._category_path}"
        params: dict[str, Any] = {"p": page}  # Magento uses ?p=N, not ?page=N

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
        cards = soup.select("li.product-grid-item")

        # Stop when the page returns no products (fetched beyond last page)
        self._has_next_page = bool(cards)

        return [self._extract_magento_card(card) for card in cards]

    def _extract_magento_card(self, card: Tag) -> dict[str, Any]:
        # Full product name from img alt (link text is truncated by Magento)
        img = card.select_one("img.product-image-photo")
        name = ""
        if img and img.get("alt"):
            name = html.unescape(img["alt"]).strip()
        if not name:
            el = card.select_one("a.product-grid-item__name-link")
            name = el.get_text(strip=True) if el else ""

        link_el = card.select_one("a.product-grid-item__link")
        url: str = link_el.get("href", "") if link_el else ""  # type: ignore[assignment]

        image_url: str | None = None
        if img:
            image_url = img.get("data-src") or img.get("src") or None  # type: ignore[assignment]

        sale_el = card.select_one("span.price__value--special")
        old_el = card.select_one("span.price__value--old")
        final_el = card.select_one("span[data-price-type='finalPrice']")

        sale_price = sale_el.get_text(strip=True) if sale_el else ""
        old_price = old_el.get_text(strip=True) if old_el else ""
        final_price = final_el.get_text(strip=True) if final_el else ""

        current_price = sale_price or final_price
        original_price = old_price if (sale_price and old_price) else None

        form = card.select_one("form[data-product-sku]")
        sku: str | None = form.get("data-product-sku") if form else None  # type: ignore[assignment]

        external_id = card.get("id") or url or name

        out_of_stock_el = card.select_one(
            "span.product-grid-item__stock-status--out-of-stock"
        )
        in_stock = out_of_stock_el is None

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
