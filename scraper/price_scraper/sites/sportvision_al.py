"""
Scraper for sportvision.al — NBSHOP7 platform with schema.org JSON-LD.

sportvision.al uses NBSHOP7, a proprietary Balkan e-commerce platform.
Product listing pages embed a JSON-LD ItemList with product URLs only;
prices are not included in listings and must be fetched from individual
product detail pages, which carry a full schema.org Product block.

Strategy
--------
1. Fetch the listing page → parse JSON-LD ItemList → collect product URLs.
2. Concurrently fetch each product detail page.
3. Extract name / price / image from the schema.org Product JSON-LD.

Configuration keys (sites.yaml)
--------------------------------
  category_path : URL path for the catalogue page,
                  e.g. "/shapka/meshkuj/te-rritur"
"""
from __future__ import annotations

import asyncio
import json
import logging
import re
from typing import Any

import httpx

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct

logger = logging.getLogger(__name__)

_BASE = "https://www.sportvision.al"
_JSONLD_RE = re.compile(
    r'<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>',
    re.DOTALL,
)


class SportvisionAlScraper(BaseScraper[list[dict[str, Any]]]):
    """Scraper for sportvision.al using schema.org JSON-LD on product detail pages."""

    domain = "sportvision.al"
    platform = "html"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
        # Support category_path (single string) or category_paths (list of strings)
        paths = self.config.get("category_paths") or []
        if not paths and self.config.get("category_path"):
            paths = [self.config["category_path"]]
        self._category_paths: list[str] = paths or ["/shapka/meshkuj/te-rritur"]
        self._done = False

    async def fetch_products(self, page: int = 1) -> list[dict[str, Any]]:
        if self._done or page > 1:
            return []

        seen_urls: set[str] = set()
        all_product_urls: list[str] = []

        for path in self._category_paths:
            url = f"{_BASE}{path}"
            try:
                response = await self.client.get(url)
                response.raise_for_status()
            except httpx.HTTPStatusError:
                continue
            except httpx.RequestError as exc:
                self._log.warning("Listing page failed for %s: %s", url, exc)
                continue
            for product_url in _parse_item_list(response.text):
                if product_url not in seen_urls:
                    seen_urls.add(product_url)
                    all_product_urls.append(product_url)

        self._done = True

        if not all_product_urls:
            return []

        results = await asyncio.gather(
            *[self._fetch_detail(u) for u in all_product_urls],
            return_exceptions=True,
        )
        return [r for r in results if isinstance(r, dict)]

    async def _fetch_detail(self, url: str) -> dict[str, Any] | None:
        try:
            resp = await self.client.get(url)
            resp.raise_for_status()
        except Exception as exc:
            self._log.debug("Detail fetch failed for %s: %s", url, exc)
            return None
        return _parse_product_page(resp.text, url)

    def parse_response(self, raw_data: list[dict[str, Any]]) -> list[dict[str, Any]]:
        return raw_data

    def normalize_data(self, raw: dict[str, Any]) -> ScrapedProduct:
        name = raw.get("name", "").strip()
        brand = raw.get("brand", "")
        if brand and name and brand.lower() not in name.lower():
            title = f"{brand} {name}"
        else:
            title = name or brand

        try:
            price = float(raw.get("price", 0) or 0)
        except (ValueError, TypeError):
            price = 0.0

        availability = raw.get("availability", "")
        in_stock = "OutOfStock" not in availability

        return ScrapedProduct(
            id=f"{self.domain}:{raw.get('id') or raw.get('sku') or name}",
            title=title,
            price=price,
            original_price=None,
            category=self.category,
            source_domain=self.domain,
            product_url=raw.get("url", ""),
            image_url=raw.get("image_url"),
            in_stock=in_stock,
            sku=raw.get("sku"),
        )


_DECODER_LENIENT = json.JSONDecoder(strict=False)


def _load_json(text: str) -> Any:
    """Parse JSON, tolerating unescaped control characters (e.g. literal tabs in descriptions)."""
    try:
        return _DECODER_LENIENT.decode(text)
    except (json.JSONDecodeError, ValueError):
        return None


def _parse_item_list(html: str) -> list[str]:
    for block in _JSONLD_RE.finditer(html):
        data = _load_json(block.group(1))
        if data and data.get("@type") == "ItemList":
            return [
                item["url"]
                for item in data.get("itemListElement", [])
                if item.get("url")
            ]
    return []


def _parse_product_page(html: str, url: str) -> dict[str, Any] | None:
    for block in _JSONLD_RE.finditer(html):
        data = _load_json(block.group(1))
        if data and data.get("@type") == "Product":
            images = data.get("image", [])
            offers = data.get("offers", {})
            brand_raw = data.get("brand", {})
            return {
                "id": data.get("productID", ""),
                "name": data.get("name", ""),
                "price": offers.get("price", "0"),
                "sku": data.get("sku"),
                "brand": brand_raw.get("name") if isinstance(brand_raw, dict) else None,
                "image_url": images[0] if isinstance(images, list) and images else None,
                "url": url,
                "availability": offers.get("availability", ""),
            }
    return None
