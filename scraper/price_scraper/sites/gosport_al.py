"""
Scraper for gosport.al — custom PHP product listing system.

Products for each category are rendered server-side on a single page
with no pagination. Client-side JS handles filtering/sorting by CSS classes.

Configuration keys (sites.yaml)
--------------------------------
category_ku_ids : list of integer category IDs (the ku= query param)
"""
from __future__ import annotations

import re
from typing import Any

import httpx
from bs4 import BeautifulSoup, Tag

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct


class GosportAlScraper(BaseScraper[str]):
    domain = "gosport.al"
    platform = "html"

    _BASE = "https://www.gosport.al"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
        self._ku_ids: list[int] = self.config.get("category_ku_ids", [])
        self._current_ku: int = self._ku_ids[0] if self._ku_ids else 0

    async def fetch_products(self, page: int = 1) -> str:
        # All products are rendered on one page — no pagination
        if page > 1:
            return ""

        url = f"{self._BASE}/lista.php"
        try:
            response = await self.client.get(url, params={"ku": self._current_ku})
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
        return [self._extract_card(c) for c in soup.select("div.produkti")]

    def _extract_card(self, card: Tag) -> dict[str, Any]:
        brand_el = card.select_one(".font13.zi.exo")
        brand = brand_el.get_text(strip=True) if brand_el else None
        if not brand:
            brand = None

        name = ""
        for el in card.select(".font10.gri.exo"):
            text = el.get_text(strip=True)
            if text and text != "\xa0":
                name = text
                break

        price_el = card.select_one(".font13.kuqe.exo")
        price = "0"
        original_price: str | None = None
        if price_el:
            old_el = price_el.select_one(".ishte")
            if old_el:
                # Sale layout: <span class="zi ishte">OLD</span><span>NEW</span> Leke
                original_price = old_el.get_text(strip=True)
                old_el.extract()
                price = price_el.get_text(strip=True)
            else:
                price = price_el.get_text(strip=True)

        link_el = card.select_one("a[href*='produkti.php']")
        href = str(link_el.get("href", "")) if link_el else ""
        url = f"{self._BASE}/{href}" if href and not href.startswith("http") else href

        image_url: str | None = None
        foto_el = card.select_one("div.fotoskede")
        if foto_el:
            style = str(foto_el.get("style", ""))
            m = re.search(r"url\('([^']+)'", style)
            if m:
                image_url = m.group(1)

        return {
            "id": url or name,
            "name": name,
            "price": price,
            "original_price": original_price,
            "url": url,
            "image_url": image_url,
            "brand": brand,
        }

    def normalize_data(self, raw: dict[str, Any]) -> ScrapedProduct:
        return ScrapedProduct(
            id=f"{self.domain}:{raw['id']}",
            title=raw["name"],
            price=raw["price"],
            original_price=raw.get("original_price"),
            category=self.category,
            source_domain=self.domain,
            product_url=raw["url"],
            image_url=raw.get("image_url"),
            in_stock=True,
            brand=raw.get("brand"),
        )

    async def scrape(self, max_pages: int = 50) -> list[ScrapedProduct]:
        all_results: list[ScrapedProduct] = []
        for ku in self._ku_ids:
            self._current_ku = ku
            results = await super().scrape(max_pages=1)
            all_results.extend(results)
        return all_results
