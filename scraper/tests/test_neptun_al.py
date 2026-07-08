"""
Tests for NeptunAlScraper (WooCommerce Store API approach).

All HTTP calls are intercepted by respx — no live network requests.

Test coverage:
- fetch_products(): successful response, pagination header parsing,
  rate-limit (429), anti-block (403), network timeout
- parse_response(): item extraction from response envelope
- normalize_data(): price conversion, sale detection, stock mapping,
  SKU handling, description HTML stripping
- scrape() (integration): full paginated run with automatic stopping
"""
from __future__ import annotations

import json

import httpx
import pytest
import respx
from pydantic import ValidationError

from price_scraper.base import AntiBlockError, RateLimitError, ScraperError
from price_scraper.sites.neptun_al import NeptunAlScraper

_API_URL = "https://neptun.al/wp-json/wc/store/v1/products"


# ── Helpers ────────────────────────────────────────────────────────────────


def _make_response(payload: list, total_pages: int = 1, status: int = 200):
    return httpx.Response(
        status,
        json=payload,
        headers={
            "X-WP-TotalPages": str(total_pages),
            "X-WP-Total": str(len(payload)),
            "Content-Type": "application/json",
        },
    )


# ── fetch_products ─────────────────────────────────────────────────────────


class TestFetchProducts:
    @pytest.mark.asyncio
    async def test_success_returns_envelope(self, neptun_api_payload):
        with respx.mock:
            respx.get(_API_URL).mock(return_value=_make_response(neptun_api_payload, total_pages=3))
            async with httpx.AsyncClient() as client:
                scraper = NeptunAlScraper(client, "elektronike")
                result = await scraper.fetch_products(page=1)

        assert result["total_pages"] == 3
        assert result["page"] == 1
        assert len(result["items"]) == 4

    @pytest.mark.asyncio
    async def test_pagination_header_updates_total(self, neptun_api_payload):
        with respx.mock:
            respx.get(_API_URL).mock(return_value=_make_response(neptun_api_payload, total_pages=5))
            async with httpx.AsyncClient() as client:
                scraper = NeptunAlScraper(client, "elektronike")
                await scraper.fetch_products(page=1)
                assert scraper._total_pages == 5

    @pytest.mark.asyncio
    async def test_rate_limit_raises_rate_limit_error(self):
        with respx.mock:
            respx.get(_API_URL).mock(
                return_value=httpx.Response(429, json={"message": "Too Many Requests"})
            )
            async with httpx.AsyncClient() as client:
                scraper = NeptunAlScraper(client, "elektronike")
                with pytest.raises(RateLimitError):
                    await scraper._fetch_with_retry(1)

    @pytest.mark.asyncio
    async def test_anti_block_raises_anti_block_error(self):
        with respx.mock:
            respx.get(_API_URL).mock(return_value=httpx.Response(403, text="Forbidden"))
            async with httpx.AsyncClient() as client:
                scraper = NeptunAlScraper(client, "elektronike")
                with pytest.raises(AntiBlockError):
                    await scraper._fetch_with_retry(1)

    @pytest.mark.asyncio
    async def test_timeout_raises_scraper_error(self):
        with respx.mock:
            respx.get(_API_URL).mock(side_effect=httpx.TimeoutException("timed out"))
            async with httpx.AsyncClient() as client:
                scraper = NeptunAlScraper(client, "elektronike")
                with pytest.raises(ScraperError):
                    await scraper._fetch_with_retry(1)

    @pytest.mark.asyncio
    async def test_page_beyond_total_returns_empty_without_request(self):
        async with httpx.AsyncClient() as client:
            scraper = NeptunAlScraper(client, "elektronike")
            scraper._total_pages = 2
            result = await scraper.fetch_products(page=5)
        assert result["items"] == []


# ── parse_response ─────────────────────────────────────────────────────────


class TestParseResponse:
    def test_extracts_items_from_envelope(self, neptun_api_payload):
        scraper = NeptunAlScraper.__new__(NeptunAlScraper)
        scraper.config = {}
        envelope = {"items": neptun_api_payload, "total_pages": 1, "page": 1}
        items = scraper.parse_response(envelope)
        assert len(items) == 4

    def test_empty_items_returns_empty_list(self):
        scraper = NeptunAlScraper.__new__(NeptunAlScraper)
        result = scraper.parse_response({"items": [], "total_pages": 0, "page": 1})
        assert result == []

    def test_missing_items_key_returns_empty_list(self):
        scraper = NeptunAlScraper.__new__(NeptunAlScraper)
        result = scraper.parse_response({})
        assert result == []


# ── normalize_data ─────────────────────────────────────────────────────────


class TestNormalizeData:
    """Tests for individual product normalization."""

    def _scraper(self) -> NeptunAlScraper:
        scraper = NeptunAlScraper.__new__(NeptunAlScraper)
        scraper.domain = "neptun.al"
        scraper.category = "elektronike"
        scraper.config = {}
        scraper._log = __import__("logging").getLogger("test")
        return scraper

    def test_price_minor_unit_division(self):
        """Price "8999900" with minor_unit=2 → 89999.00 ALL."""
        scraper = self._scraper()
        raw = {
            "id": 1,
            "name": "Test Product",
            "permalink": "https://neptun.al/product/test/",
            "on_sale": False,
            "prices": {
                "price": "8999900",
                "regular_price": "8999900",
                "currency_minor_unit": 2,
            },
            "images": [],
            "stock_status": "instock",
            "sku": "TEST-001",
        }
        product = scraper.normalize_data(raw)
        assert product.price == 89999.00

    def test_sale_price_sets_original_price(self, neptun_api_payload):
        scraper = self._scraper()
        raw = neptun_api_payload[0]  # Samsung S24 — on sale
        product = scraper.normalize_data(raw)
        assert product.price == 89999.00
        assert product.original_price == 99999.00

    def test_no_sale_leaves_original_price_none(self, neptun_api_payload):
        scraper = self._scraper()
        raw = neptun_api_payload[1]  # iPhone 15 — not on sale
        product = scraper.normalize_data(raw)
        assert product.original_price is None

    def test_instock_maps_true(self, neptun_api_payload):
        scraper = self._scraper()
        raw = neptun_api_payload[0]  # "instock"
        product = scraper.normalize_data(raw)
        assert product.in_stock is True

    def test_outofstock_maps_false(self, neptun_api_payload):
        scraper = self._scraper()
        raw = neptun_api_payload[1]  # "outofstock"
        product = scraper.normalize_data(raw)
        assert product.in_stock is False

    def test_onbackorder_maps_true(self, neptun_api_payload):
        scraper = self._scraper()
        raw = neptun_api_payload[3]  # "onbackorder"
        product = scraper.normalize_data(raw)
        assert product.in_stock is True

    def test_image_url_extracted(self, neptun_api_payload):
        scraper = self._scraper()
        product = scraper.normalize_data(neptun_api_payload[0])
        assert product.image_url == "https://cdn.neptun.al/samsung-s24-256gb.jpg"

    def test_empty_images_gives_none(self, neptun_api_payload):
        scraper = self._scraper()
        product = scraper.normalize_data(neptun_api_payload[1])
        assert product.image_url is None

    def test_sku_extracted(self, neptun_api_payload):
        scraper = self._scraper()
        product = scraper.normalize_data(neptun_api_payload[0])
        assert product.sku == "SAM-S24-256-BLK"

    def test_empty_sku_becomes_none(self, neptun_api_payload):
        scraper = self._scraper()
        product = scraper.normalize_data(neptun_api_payload[1])
        assert product.sku is None

    def test_composite_id_format(self, neptun_api_payload):
        scraper = self._scraper()
        product = scraper.normalize_data(neptun_api_payload[0])
        assert product.id == "neptun.al:1001"

    def test_description_html_stripped(self, neptun_api_payload):
        scraper = self._scraper()
        product = scraper.normalize_data(neptun_api_payload[0])
        assert "<p>" not in (product.description or "")
        assert "Latest Samsung flagship smartphone" in (product.description or "")

    def test_source_domain_set(self, neptun_api_payload):
        scraper = self._scraper()
        product = scraper.normalize_data(neptun_api_payload[0])
        assert product.source_domain == "neptun.al"

    def test_category_set(self, neptun_api_payload):
        scraper = self._scraper()
        product = scraper.normalize_data(neptun_api_payload[0])
        assert product.category == "elektronike"

    def test_sale_price_not_higher_clears_original(self):
        """Guard: if regular==sale, original_price must be None."""
        scraper = self._scraper()
        raw = {
            "id": 99,
            "name": "Widget",
            "permalink": "https://neptun.al/product/widget/",
            "on_sale": True,
            "prices": {
                "price": "1000000",
                "regular_price": "1000000",  # same as sale — not actually on sale
                "currency_minor_unit": 2,
            },
            "images": [],
            "stock_status": "instock",
            "sku": "",
        }
        product = scraper.normalize_data(raw)
        assert product.original_price is None


# ── scrape() integration ───────────────────────────────────────────────────


class TestScrapeIntegration:
    @pytest.mark.asyncio
    async def test_single_page_scrape(self, neptun_api_payload):
        with respx.mock:
            respx.get(_API_URL).mock(
                return_value=_make_response(neptun_api_payload, total_pages=1)
            )
            async with httpx.AsyncClient() as client:
                scraper = NeptunAlScraper(client, "elektronike")
                products = await scraper.scrape(max_pages=5)

        assert len(products) == 4
        assert all(p.source_domain == "neptun.al" for p in products)
        assert all(p.category == "elektronike" for p in products)

    @pytest.mark.asyncio
    async def test_multi_page_scrape_stops_on_empty(self, neptun_api_payload):
        call_count = 0

        def side_effect(request):
            nonlocal call_count
            call_count += 1
            if call_count == 1:
                return _make_response(neptun_api_payload, total_pages=3)
            if call_count == 2:
                return _make_response(neptun_api_payload, total_pages=3)
            return _make_response([], total_pages=3)  # empty → stop

        with respx.mock:
            respx.get(_API_URL).mock(side_effect=side_effect)
            async with httpx.AsyncClient() as client:
                scraper = NeptunAlScraper(client, "elektronike")
                products = await scraper.scrape(max_pages=10)

        assert call_count == 3
        assert len(products) == 8  # 4 from page 1 + 4 from page 2

    @pytest.mark.asyncio
    async def test_scrape_skips_invalid_items(self):
        """Items that fail Pydantic validation are skipped, not raised."""
        bad_item = {"id": 9, "name": "", "prices": {}, "stock_status": "instock", "images": []}
        valid_item = {
            "id": 10,
            "name": "Valid Product",
            "permalink": "https://neptun.al/product/valid/",
            "on_sale": False,
            "prices": {"price": "500000", "regular_price": "500000", "currency_minor_unit": 2},
            "images": [],
            "stock_status": "instock",
            "sku": "",
        }
        with respx.mock:
            respx.get(_API_URL).mock(
                return_value=_make_response([bad_item, valid_item], total_pages=1)
            )
            async with httpx.AsyncClient() as client:
                scraper = NeptunAlScraper(client, "elektronike")
                products = await scraper.scrape(max_pages=1)

        assert len(products) == 1
        assert products[0].title == "Valid Product"

    @pytest.mark.asyncio
    async def test_scrape_stops_on_rate_limit(self):
        with respx.mock:
            respx.get(_API_URL).mock(return_value=httpx.Response(429))
            async with httpx.AsyncClient() as client:
                scraper = NeptunAlScraper(client, "elektronike")
                products = await scraper.scrape(max_pages=5)

        assert products == []
