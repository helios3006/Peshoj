"""
Scraper for neptun.al — custom CMS with data-categorydetails JSON.

neptun.al is Albania's largest electronics & home-appliance retailer.
The site uses a custom CMS that does NOT expose a WooCommerce API.
Product data is embedded in the HTML as an HTML-entity-encoded JSON
object in a ``data-categorydetails`` attribute on a container div.
Pagination is tracked via JSON-LD ``nextPage`` link.

Page URL pattern
----------------
  https://neptun.al/<category-path>.nspx?page=<n>

Each page returns up to 20 products in the JSON payload.

Configuration keys (sites.yaml)
--------------------------------
  category_path : URL path for the catalogue, e.g. "/telefoni-celulare.nspx"
"""
from __future__ import annotations

import html
import json
import logging
from typing import Any

import httpx
from bs4 import BeautifulSoup

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct

logger = logging.getLogger(__name__)

_BASE = "https://neptun.al"
_IMAGE_BASE = "https://neptun.al/"


class NeptunAlScraper(BaseScraper[dict[str, Any]]):
    """
    Scraper for neptun.al using the data-categorydetails JSON attribute.

    Paginates by following the ``nextPage`` URL from JSON-LD structured data.
    """

    domain = "neptun.al"
    platform = "html"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
        self._category_path: str = self.config.get("category_path", "/telefoni-celulare.nspx")
        self._next_url: str | None = f"{_BASE}{self._category_path}"
        self._has_next: bool = True

    async def fetch_products(self, page: int = 1) -> dict[str, Any]:
        if not self._has_next:
            return {"items": [], "next_url": None}

        url = f"{_BASE}{self._category_path}?page={page}" if page > 1 else f"{_BASE}{self._category_path}"

        try:
            response = await self.client.get(url)
            response.raise_for_status()
        except httpx.HTTPStatusError:
            raise
        except httpx.RequestError as exc:
            raise ScraperError(str(exc)) from exc

        soup = BeautifulSoup(response.text, "html.parser")

        # Extract product JSON from data-categorydetails attribute
        el = soup.find(attrs={"data-categorydetails": True})
        if not el:
            return {"items": [], "next_url": None}

        try:
            data = json.loads(html.unescape(el["data-categorydetails"]))
        except (json.JSONDecodeError, KeyError) as exc:
            raise ScraperError(f"Failed to parse data-categorydetails: {exc}") from exc

        # Check for next page via JSON-LD
        next_url: str | None = None
        jsonld_tag = soup.find("script", type="application/ld+json")
        if jsonld_tag and jsonld_tag.string:
            try:
                ld = json.loads(jsonld_tag.string)
                next_url = ld.get("nextPage")
            except json.JSONDecodeError:
                pass

        self._has_next = bool(next_url)

        return {"items": data.get("Products", []), "next_url": next_url}

    def parse_response(self, raw_data: dict[str, Any]) -> list[dict[str, Any]]:
        return raw_data.get("items", [])

    def normalize_data(self, raw: dict[str, Any]) -> ScrapedProduct:
        product_code = raw.get("ProductCode", "")
        title = raw.get("Title", "")

        price = float(raw.get("ActualPrice") or raw.get("RegularPrice") or 0)
        has_discount = raw.get("HasDiscount", False)
        original_price: float | None = None
        if has_discount:
            reg = float(raw.get("RegularPrice") or 0)
            if reg > price:
                original_price = reg

        thumbnail = raw.get("Thumbnail", "")
        image_url = f"{_IMAGE_BASE}{thumbnail}" if thumbnail else None

        url_slug = raw.get("Url") or product_code
        product_url = f"{_BASE}/categories/{url_slug}" if url_slug else ""

        in_stock = raw.get("AvailableOnline", True) or raw.get("AvailableWebshop", True)

        return ScrapedProduct(
            id=f"{self.domain}:{raw.get('Id', product_code)}",
            title=title,
            price=price,
            original_price=original_price,
            category=self.category,
            source_domain=self.domain,
            product_url=product_url,
            image_url=image_url,
            in_stock=bool(in_stock),
            sku=product_code or None,
        )
