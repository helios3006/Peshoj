"""
Scraper for sportreality.al and buzzsneakers.al — shared custom platform.

All products are server-rendered on /produkte in one batch (~120 items).
Product data lives in HTML data-* attributes on the product card element.
The ?page=N param is a no-op — the server always returns the same set.

Stock status: the page also embeds a schema.org JSON-LD ItemList keyed by
product URL, which we use for the real ``availability`` field. Note that
``[data-productid]`` matches ~5 DOM nodes per product (grid/list views,
etc.), so the "~120 items" figure above is DOM nodes, not unique products
— the real catalogue per page is much smaller and the JSON-LD block has
covered every unique product seen in testing. Any product URL missing
from the block still defaults to True as a safe fallback.
"""
from __future__ import annotations

import json
import re
from typing import Any
from urllib.parse import urljoin

import httpx
from bs4 import BeautifulSoup, Tag

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct

_JSONLD_RE = re.compile(
    r'<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>',
    re.DOTALL,
)


def _parse_availability_by_url(html: str) -> dict[str, bool]:
    """Map product URL -> in_stock, from the embedded schema.org ItemList (partial coverage)."""
    result: dict[str, bool] = {}
    for block in _JSONLD_RE.finditer(html):
        try:
            data = json.loads(block.group(1))
        except (json.JSONDecodeError, ValueError):
            continue
        main_entity = data.get("mainEntity") if isinstance(data, dict) else None
        if not isinstance(main_entity, dict):
            continue
        for item in main_entity.get("itemListElement", []):
            url = item.get("url")
            offers = item.get("offers")
            if not url or not isinstance(offers, dict):
                continue
            availability = offers.get("availability", "")
            result[url] = "OutOfStock" not in availability
    return result


class SportrealityAlScraper(BaseScraper[str]):
    domain = "sportreality.al"
    platform = "html"

    _BASE = "https://www.sportreality.al"
    _PRODUCTS_PATH = "/produkte"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)

    async def fetch_products(self, page: int = 1) -> str:
        if page > 1:
            return ""

        url = f"{self._BASE}{self._PRODUCTS_PATH}"
        try:
            response = await self.client.get(url)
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
        availability = _parse_availability_by_url(raw_data)
        return [
            self._extract_card(c, availability)
            for c in soup.select("[data-productid]")
        ]

    def _extract_card(
        self, card: Tag, availability: dict[str, bool]
    ) -> dict[str, Any]:
        name = card.get("data-productname", "") or ""
        price = card.get("data-productprice", "0") or "0"
        prev_price = card.get("data-productprevprice") or None
        brand = card.get("data-productbrand") or None
        product_id = card.get("data-productid", "")

        link_el = card.select_one(f'a[href*="{self._BASE}"]')
        if not link_el:
            link_el = card.select_one("a[href]")
        url = str(link_el.get("href", "")) if link_el else ""

        img_el = card.select_one("img[data-original-img]")
        image_url: str | None = None
        if img_el:
            src = str(img_el.get("data-original-img", "")).strip()
            if src:
                image_url = urljoin(self._BASE, src)

        return {
            "id": product_id or url or name,
            "name": name,
            "price": price,
            "original_price": prev_price if prev_price and prev_price not in ("0", "0.0") else None,
            "url": url,
            "image_url": image_url,
            "brand": brand,
            "in_stock": availability.get(url, True),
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
            in_stock=raw.get("in_stock", True),
            brand=raw.get("brand"),
        )
