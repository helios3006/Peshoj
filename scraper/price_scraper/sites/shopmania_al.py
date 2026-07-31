"""
Scraper for shopmania.al — custom Albanian marketplace (NBSHOP platform).

Products are listed at /search?subcategory=<SLUG> with ?page=N pagination
(40 products per page). Multiple subcategory slugs can be configured per
category via the subcategory_slugs list in sites.yaml.

Stock status is NOT present on the listing/search page — it only appears
on each product's own detail page as a disabled "Nuk Ka Gjendje" (out of
stock) buy button. ``fetch_products`` therefore fetches the listing page
and then concurrently fetches every product's detail page to check that
marker; ``parse_response`` is a passthrough since the merge already
happened.
"""
from __future__ import annotations

import asyncio
from typing import Any

import httpx
from bs4 import BeautifulSoup, Tag

from ..base import BaseScraper, ScraperError
from ..models import ScrapedProduct

_OUT_OF_STOCK_MARKER = "Nuk Ka Gjendje"


class ShopmaniaAlScraper(BaseScraper[list[dict[str, Any]]]):
    domain = "shopmania.al"
    platform = "html"

    _BASE = "https://shopmania.al"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
        self._subcategory_slugs: list[str] = self.config.get("subcategory_slugs", [])
        self._current_slug: str = self._subcategory_slugs[0] if self._subcategory_slugs else ""
        self._has_next_page: bool = True

    async def fetch_products(self, page: int = 1) -> list[dict[str, Any]]:
        if not self._has_next_page and page > 1:
            return []
        if not self._current_slug:
            return []

        url = f"{self._BASE}/search"
        params: dict[str, Any] = {"subcategory": self._current_slug}
        if page > 1:
            params["page"] = page

        try:
            response = await self.client.get(url, params=params)
            response.raise_for_status()
        except httpx.HTTPStatusError:
            raise
        except httpx.RequestError as exc:
            raise ScraperError(f"Request error for {url}: {exc}") from exc

        soup = BeautifulSoup(response.text, "lxml")

        active_li = soup.select_one(".pagination .page-item.active")
        if active_li:
            next_items = active_li.find_next_siblings("li", class_="page-item")
            self._has_next_page = any(
                li for li in next_items
                if "disabled" not in li.get("class", []) and li.find("a")
            )
        else:
            self._has_next_page = False

        cards = [self._extract_card(c) for c in soup.select("div.product-box-2")]
        if not cards:
            return []

        stock_flags = await asyncio.gather(
            *[self._check_in_stock(c["url"]) for c in cards],
            return_exceptions=True,
        )
        for card, flag in zip(cards, stock_flags):
            card["in_stock"] = flag if isinstance(flag, bool) else True

        return cards

    async def _check_in_stock(self, url: str) -> bool:
        if not url:
            return True
        try:
            response = await self.client.get(url)
            response.raise_for_status()
        except Exception as exc:
            self._log.debug("Stock check failed for %s: %s", url, exc)
            return True
        return _OUT_OF_STOCK_MARKER not in response.text

    def parse_response(self, raw_data: list[dict[str, Any]]) -> list[dict[str, Any]]:
        return raw_data

    def _extract_card(self, card: Tag) -> dict[str, Any]:
        link_el = card.select_one("h2.product-title a")
        url = str(link_el.get("href", "")) if link_el else ""
        name = link_el.get_text(strip=True) if link_el else ""

        img_el = card.select_one("img.img-fit")
        image_url: str | None = None
        if img_el:
            src = str(img_el.get("data-src", "")).strip()
            if src and "placeholder" not in src:
                image_url = src

        price_el = card.select_one("span.product-price")
        price = price_el.get_text(strip=True) if price_el else "0"

        orig_el = card.select_one("del.old-product-price")
        orig_price: str | None = orig_el.get_text(strip=True) if orig_el else None

        slug = url.split("/product/")[-1] if "/product/" in url else url or name

        return {
            "id": slug,
            "name": name,
            "price": price,
            "original_price": orig_price,
            "url": url,
            "image_url": image_url,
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
        )

    async def scrape(self, max_pages: int = 50) -> list[ScrapedProduct]:
        all_results: list[ScrapedProduct] = []
        for slug in self._subcategory_slugs:
            self._current_slug = slug
            self._has_next_page = True
            results = await super().scrape(max_pages=max_pages)
            all_results.extend(results)
        return all_results
