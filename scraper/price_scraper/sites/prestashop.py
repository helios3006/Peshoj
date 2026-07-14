"""
Generic PrestaShop 1.7+ JSON API scraper.

When the HTTP client sends Accept: application/json, PrestaShop returns a
JSON payload instead of a full HTML page. The payload always contains:
  - products: list of structured product dicts
  - pagination: { pages_count, current_page, total_items, ... }

This works for any PrestaShop site that exposes AJAX product rendering.
Albanian stores using this scraper: ozone.al, elektrotek-al.com.

Configuration keys (sites.yaml)
--------------------------------
category_path : URL path for the catalogue page (required).
base_url      : Override base URL; defaults to https://{domain}.
"""
from __future__ import annotations

import json
from typing import Any

import httpx

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct


class PrestaShopScraper(BaseScraper[dict]):
    """
    JSON API scraper for PrestaShop 1.7+ storefronts.

    Registered as platform="prestashop" in the registry.
    Override domain per-site via registry dynamic subclassing.
    """

    domain = "prestashop.example"
    platform = "prestashop"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
        self._base_url: str = self.config.get("base_url", f"https://{self.domain}")
        self._category_path: str = self.config.get("category_path", "/products")
        self._pages_count: int | None = None

    async def fetch_products(self, page: int = 1) -> dict:
        if self._pages_count is not None and page > self._pages_count:
            return {}

        url = f"{self._base_url}{self._category_path}"
        params: dict[str, Any] = {}
        if page > 1:
            params["page"] = page

        try:
            response = await self.client.get(url, params=params)
            response.raise_for_status()
        except httpx.HTTPStatusError:
            raise
        except httpx.RequestError as exc:
            raise ScraperError(f"Request error for {url}: {exc}") from exc

        try:
            return response.json()
        except (json.JSONDecodeError, Exception):
            return {}

    def parse_response(self, raw_data: dict) -> list[dict[str, Any]]:
        if not raw_data:
            return []

        pagination = raw_data.get("pagination", {})
        self._pages_count = int(pagination.get("pages_count", 1))

        return list(raw_data.get("products", []))

    def normalize_data(self, raw: dict[str, Any]) -> ScrapedProduct:
        product_id = str(raw.get("id_product") or raw.get("name", "unknown"))
        price = raw.get("price_amount") or 0
        regular = raw.get("regular_price_amount") or price

        image_url: str | None = None
        cover = raw.get("cover") or {}
        by_size = cover.get("bySize") or {}
        for size_key in ("home_default", "small_default", "medium_default"):
            size_data = by_size.get(size_key) or {}
            if size_data.get("url"):
                image_url = size_data["url"]
                break

        in_stock = bool(raw.get("add_to_cart_url"))

        return ScrapedProduct(
            id=f"{self.domain}:{product_id}",
            title=raw.get("name", ""),
            price=price,
            original_price=regular if regular != price else None,
            category=self.category,
            source_domain=self.domain,
            product_url=raw.get("url") or raw.get("link") or "",
            image_url=image_url,
            in_stock=in_stock,
            brand=raw.get("manufacturer_name") or None,
            sku=raw.get("reference") or None,
        )
