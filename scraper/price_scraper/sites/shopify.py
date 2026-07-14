"""
Generic Shopify scraper using the public products.json endpoint.

All Shopify stores expose ``/products.json`` without authentication.
Pagination uses the ``page`` query parameter (legacy) or Link headers.

Usage
-----
Subclass and set ``domain``.  No other overrides needed for standard
Shopify stores::

    class SomeSiteScraper(ShopifyScraper):
        domain = "somesite.al"
"""
from __future__ import annotations

from typing import Any

import httpx

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct
from ..utils.price import parse_price

_DEFAULT_LIMIT = 250


class ShopifyScraper(BaseScraper[dict[str, Any]]):
    """Generic scraper for Shopify stores using the public /products.json API."""

    platform = "shopify"
    domain: str  # Must be set by subclass

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
        self._limit: int = self.config.get("limit", _DEFAULT_LIMIT)
        self._collection_handle: str | None = self.config.get("collection_handle")
        self._total_fetched: int = 0

    def _build_url(self) -> str:
        if self._collection_handle:
            return f"https://{self.domain}/collections/{self._collection_handle}/products.json"
        return f"https://{self.domain}/products.json"

    async def fetch_products(self, page: int = 1) -> dict[str, Any]:
        params = {"limit": self._limit, "page": page}
        url = self._build_url()
        try:
            response = await self.client.get(url, params=params)
            response.raise_for_status()
        except httpx.HTTPStatusError:
            raise
        except httpx.RequestError as exc:
            raise ScraperError(str(exc)) from exc

        data = response.json()
        return data

    def parse_response(self, raw_data: dict[str, Any]) -> list[dict[str, Any]]:
        products = raw_data.get("products", [])
        # Shopify returns an empty list when past the last page
        return products

    def normalize_data(self, raw: dict[str, Any]) -> ScrapedProduct:
        variants: list[dict] = raw.get("variants", [{}])
        first_variant: dict = variants[0] if variants else {}

        price = parse_price(first_variant.get("price", "0")) or 0.0
        compare_at = parse_price(first_variant.get("compare_at_price"))

        images: list[dict] = raw.get("images", [])
        image_url = images[0].get("src") if images else None

        available = any(v.get("available", True) for v in variants)

        return ScrapedProduct(
            id=f"{self.domain}:{raw.get('id', '')}",
            title=raw.get("title", ""),
            price=price,
            original_price=compare_at,
            category=self.category,
            source_domain=self.domain,
            product_url=f"https://{self.domain}/products/{raw.get('handle', '')}",
            image_url=image_url,
            in_stock=available,
            sku=first_variant.get("sku") or None,
            description=raw.get("body_html") or None,
            brand=raw.get("vendor") or None,
        )
