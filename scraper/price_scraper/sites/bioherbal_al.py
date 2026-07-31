"""
Scraper for bioherbal.al — custom PHP search-based catalogue.

Products are fetched via /search.php?kategoria=<name> and rendered
server-side on a single page (no pagination).

Configuration keys (sites.yaml, per category)
---------------------------------------------
category_name : Albanian category name passed as the kategoria param
"""
from __future__ import annotations

from typing import Any
from urllib.parse import urljoin

import httpx
from bs4 import BeautifulSoup, Tag

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct


class BioherbalAlScraper(BaseScraper[str]):
    domain = "bioherbal.al"
    platform = "html"

    _BASE = "https://www.bioherbal.al"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
        self._category_name: str = self.config.get("category_name", "")
        self._has_next_page: bool = True

    async def fetch_products(self, page: int = 1) -> str:
        if not self._has_next_page and page > 1:
            return ""

        url = f"{self._BASE}/search.php"
        try:
            params: dict[str, Any] = {"kategoria": self._category_name}
            if page > 1:
                params["page"] = page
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

        # Detect next page: pagination has a ">" link when more pages exist
        next_links = soup.select("ul.pagination li a")
        self._has_next_page = any(a.get_text(strip=True) == ">" for a in next_links)

        return [self._extract_card(c) for c in soup.select("div.probox")]

    def _extract_card(self, card: Tag) -> dict[str, Any]:
        link_el = card.select_one("a.product-image")
        href = str(link_el.get("href", "")) if link_el else ""
        url = urljoin(self._BASE + "/", href) if href else ""

        name = ""
        if link_el:
            h4 = link_el.select_one("h4")
            name = h4.get_text(strip=True) if h4 else str(link_el.get("title", ""))

        price_el = card.select_one(".price")
        price = price_el.get_text(strip=True) if price_el else "0"

        img_el = card.select_one(".proImg img")
        image_url = str(img_el.get("src", "")) if img_el else None
        if image_url:
            image_url = urljoin(self._BASE + "/", image_url)

        in_stock = card.select_one(".sold-out") is None

        return {
            "id": href or name,
            "name": name,
            "price": price,
            "url": url,
            "image_url": image_url or None,
            "in_stock": in_stock,
        }

    def normalize_data(self, raw: dict[str, Any]) -> ScrapedProduct:
        return ScrapedProduct(
            id=f"{self.domain}:{raw['id']}",
            title=raw["name"],
            price=raw["price"],
            category=self.category,
            source_domain=self.domain,
            product_url=raw["url"],
            image_url=raw.get("image_url"),
            in_stock=raw.get("in_stock", True),
        )
