"""
Scraper for kosport.al — PrestaShop store with HTML-only access.

The PrestaShop JSON API is not exposed, so products are scraped from
HTML catalogue pages.

Key differences from the generic HTML scraper:
- Supports multiple category_paths per category
- PrestaShop-specific CSS selectors
- Pagination uses ?page=N (PrestaShop default)
"""
from __future__ import annotations

from typing import Any

import httpx

from ..base import ScrapedProduct, ScraperError
from .globe_al import GlobeAlScraper


class KosportAlScraper(GlobeAlScraper):
    domain = "kosport.al"

    _KOSPORT_SELECTORS: dict[str, list[str]] = {
        "product_list": ["article.product-miniature"],
        "name": [".product-title a"],
        "price_sale": ["span.price"],
        "price_regular": ["span.regular-price"],
        "link": [".product-title a", "a[href]"],
        "image": ["img[src]"],
    }

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        config = config or {}
        config.setdefault("base_url", "https://kosport.al")
        merged = {**self._KOSPORT_SELECTORS, **config.get("selectors", {})}
        config["selectors"] = merged
        super().__init__(client, category, config)
        raw_paths = config.get("category_paths", [])
        self._category_paths: list[str] = raw_paths if raw_paths else [self._category_path]

    async def fetch_products(self, page: int = 1) -> str:
        if not self._has_next_page and page > 1:
            return ""

        url = f"{self._base_url}{self._category_path}"
        params: dict[str, Any] = {"page": page}

        try:
            # Force text/html so PrestaShop returns a full HTML page instead
            # of its AJAX JSON response (triggered by Accept: application/json).
            response = await self.client.get(
                url, params=params, headers={"Accept": "text/html"}
            )
            response.raise_for_status()
        except httpx.HTTPStatusError:
            raise
        except httpx.RequestError as exc:
            raise ScraperError(f"Request error for {url}: {exc}") from exc

        return response.text

    async def scrape(self, max_pages: int = 50) -> list[ScrapedProduct]:
        all_results: list[ScrapedProduct] = []
        for path in self._category_paths:
            self._category_path = path
            self._has_next_page = True
            results = await super().scrape(max_pages=max_pages)
            all_results.extend(results)
        return all_results
