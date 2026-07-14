"""
Generic OpenCart HTML scraper.

OpenCart stores render product listings as HTML. Products are in
``.product`` divs containing ``.name`` (title), ``.price-new``
(discounted price), ``.price-old`` (original price), and image with
``data-echo`` lazy-loading attribute.

Configuration keys (sites.yaml)
--------------------------------
  category_path : URL path, e.g. "/smartphone"
  base_url      : Optional override (default: "https://<domain>")
"""
from __future__ import annotations

import re
from typing import Any
from urllib.parse import urljoin

import httpx
from bs4 import BeautifulSoup, Tag

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct
from ..utils.price import parse_price


class OpenCartScraper(BaseScraper[str]):
    """HTML scraper for OpenCart-based stores."""

    platform = "opencart"
    domain: str  # set by subclass or dynamic instantiation

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
        self._base_url: str = self.config.get("base_url", f"https://{self.domain}")
        self._category_path: str = self.config.get("category_path", "/")
        self._has_next: bool = True

    async def fetch_products(self, page: int = 1) -> str:
        if not self._has_next and page > 1:
            return ""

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

        return response.text

    def parse_response(self, raw_data: str) -> list[dict[str, Any]]:
        if not raw_data:
            return []

        soup = BeautifulSoup(raw_data, "lxml")

        # Detect next page
        next_link = soup.select_one("a[rel=next], .pagination .next a, li.next a")
        self._has_next = bool(next_link)

        cards = soup.select(".product")
        return [self._extract(card) for card in cards]

    def normalize_data(self, raw: dict[str, Any]) -> ScrapedProduct:
        return ScrapedProduct(
            id=f"{self.domain}:{raw['id']}",
            title=raw["name"],
            price=raw["price"],
            original_price=raw.get("original_price"),
            category=self.category,
            source_domain=self.domain,
            product_url=raw.get("url", ""),
            image_url=raw.get("image_url"),
            in_stock=raw.get("in_stock", True),
            sku=raw.get("sku"),
        )

    def _extract(self, card: Tag) -> dict[str, Any]:
        name_el = card.select_one(".name a") or card.select_one(".name")
        name = name_el.get_text(strip=True) if name_el else ""

        link_el = card.select_one(".name a") or card.select_one("a[href]")
        href = link_el.get("href", "") if link_el else ""
        if href and not href.startswith("http"):
            href = urljoin(self._base_url, href)

        price_new = card.select_one(".price-new")
        price_old = card.select_one(".price-old")
        price_generic = card.select_one(".price") if not price_new else None

        current_price_str = (
            price_new.get_text(strip=True) if price_new
            else (price_generic.get_text(strip=True) if price_generic else "0")
        )
        original_price_str = price_old.get_text(strip=True) if price_old and price_new else None

        current_price = parse_price(current_price_str) or 0.0
        original_price = parse_price(original_price_str) if original_price_str else None

        img = card.select_one("img")
        image_url: str | None = None
        if img:
            image_url = (
                img.get("data-echo")
                or img.get("data-src")
                or img.get("src")
                or None
            )
            if isinstance(image_url, str) and image_url.startswith("//"):
                image_url = "https:" + image_url

        external_id = _id_from_url(href) or name
        sku_match = re.search(r"product_id=(\d+)", card.decode_contents())
        sku = sku_match.group(1) if sku_match else None

        return {
            "id": str(external_id),
            "name": name,
            "price": current_price,
            "original_price": original_price if original_price and original_price > current_price else None,
            "url": href,
            "image_url": image_url,
            "in_stock": True,
            "sku": sku,
        }


def _id_from_url(url: str) -> str | None:
    match = re.search(r"/([^/?#]+)\.html$", url)
    return match.group(1) if match else None
