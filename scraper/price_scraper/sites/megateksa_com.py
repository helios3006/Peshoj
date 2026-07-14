"""
Scraper for megateksa.com — Magento 2 store with Albanian language prefix.

The site runs Magento 2 under /sq/ (Albanian locale). Products only appear
at leaf-level category pages — parent category pages show subcategories only.

Key differences from the generic HTML scraper:
- base_url includes https://www.megateksa.com (www required, /sq/ prefix in paths)
- Pagination uses ?p=N (Magento)
- Supports multiple category_paths per category
- Product container: li.item.product.product-item
- Name: .product-item-name a (full text, not truncated)
- Price: span[data-price-type="finalPrice"] / span[data-price-type="oldPrice"]
"""
from __future__ import annotations

from typing import Any

import httpx
from bs4 import BeautifulSoup, Tag

from ..base import ScrapedProduct, ScraperError
from .globe_al import GlobeAlScraper


class MegateksaComScraper(GlobeAlScraper):
    domain = "megateksa.com"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        config = config or {}
        config.setdefault("base_url", "https://www.megateksa.com")
        super().__init__(client, category, config)
        raw_paths = config.get("category_paths", [])
        self._category_paths: list[str] = raw_paths if raw_paths else [self._category_path]

    async def scrape(self, max_pages: int = 50) -> list[ScrapedProduct]:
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
        params: dict[str, Any] = {"p": page}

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
        cards = soup.select("li.item.product.product-item")
        self._has_next_page = bool(cards)
        return [self._extract_magento_card(card) for card in cards]

    def _extract_magento_card(self, card: Tag) -> dict[str, Any]:
        name_el = card.select_one(".product-item-name a")
        name = name_el.get_text(strip=True) if name_el else ""

        link_el = card.select_one("a.product-item-photo") or card.select_one("a.product-item-link")
        url: str = link_el.get("href", "") if link_el else ""  # type: ignore[assignment]

        img_el = card.select_one("img.product-image-photo")
        image_url: str | None = img_el.get("src") or img_el.get("data-src") if img_el else None  # type: ignore[assignment]

        final_el = card.select_one("span[data-price-type='finalPrice']")
        old_el = card.select_one("span[data-price-type='oldPrice']")

        final_price = final_el.get_text(strip=True) if final_el else ""
        old_price = old_el.get_text(strip=True) if old_el else ""
        original_price = old_price if (old_price and old_price != final_price) else None

        external_id = card.get("data-gtm-item_id") or url or name

        return {
            "id": str(external_id),
            "name": name,
            "price": final_price,
            "original_price": original_price,
            "url": url,
            "image_url": image_url,
            "in_stock": True,
        }
