"""
Tests for GlobeAlScraper (BeautifulSoup HTML fallback approach).

All HTTP calls are intercepted by respx — no live network requests.

Test coverage:
- fetch_products(): successful HTML response, 403/429 errors, timeout
- parse_response(): product card extraction, selector cascade,
  pagination detection, out-of-stock detection
- normalize_data(): price parsing, sale price handling, image URL,
  protocol-relative URLs, composite ID
- scrape() integration: pagination stops when no next page
"""
from __future__ import annotations

import httpx
import pytest
import respx
from bs4 import BeautifulSoup

from price_scraper.base import AntiBlockError, RateLimitError, ScraperError
from price_scraper.sites.globe_al import GlobeAlScraper

_CATALOGUE_URL = "https://globe.al/products"


# ── Helpers ────────────────────────────────────────────────────────────────


def _make_html_response(html: str, status: int = 200) -> httpx.Response:
    return httpx.Response(
        status,
        text=html,
        headers={"Content-Type": "text/html; charset=utf-8"},
    )


def _scraper_no_client(category: str = "elektronike", config=None) -> GlobeAlScraper:
    """Instantiate GlobeAlScraper without an httpx client (for parse/normalize tests)."""
    s = GlobeAlScraper.__new__(GlobeAlScraper)
    s.domain = "globe.al"
    s.category = category
    s.config = config or {}
    s._base_url = "https://globe.al"
    s._category_path = "/products"
    s._per_page = 36
    s._has_next_page = True
    # Build selectors using the same logic as __init__
    from price_scraper.sites.globe_al import _DEFAULT_SELECTORS
    s._sel = dict(_DEFAULT_SELECTORS)
    s._log = __import__("logging").getLogger("test")
    return s


# ── fetch_products ─────────────────────────────────────────────────────────


class TestFetchProducts:
    @pytest.mark.asyncio
    async def test_success_returns_html_string(self, globe_html):
        with respx.mock:
            respx.get(_CATALOGUE_URL).mock(return_value=_make_html_response(globe_html))
            async with httpx.AsyncClient() as client:
                scraper = GlobeAlScraper(client, "elektronike")
                html = await scraper.fetch_products(page=1)

        assert "<html" in html.lower()
        assert "product-card" in html

    @pytest.mark.asyncio
    async def test_rate_limit_raises(self):
        with respx.mock:
            respx.get(_CATALOGUE_URL).mock(return_value=httpx.Response(429))
            async with httpx.AsyncClient() as client:
                scraper = GlobeAlScraper(client, "elektronike")
                with pytest.raises(RateLimitError):
                    await scraper._fetch_with_retry(1)

    @pytest.mark.asyncio
    async def test_anti_block_raises(self):
        with respx.mock:
            respx.get(_CATALOGUE_URL).mock(return_value=httpx.Response(403))
            async with httpx.AsyncClient() as client:
                scraper = GlobeAlScraper(client, "elektronike")
                with pytest.raises(AntiBlockError):
                    await scraper._fetch_with_retry(1)

    @pytest.mark.asyncio
    async def test_no_request_when_no_next_page(self):
        """When _has_next_page is False, fetch_products returns empty string."""
        async with httpx.AsyncClient() as client:
            scraper = GlobeAlScraper(client, "elektronike")
            scraper._has_next_page = False
            html = await scraper.fetch_products(page=2)
        assert html == ""

    @pytest.mark.asyncio
    async def test_request_includes_page_param(self, globe_html):
        with respx.mock:
            route = respx.get(_CATALOGUE_URL).mock(
                return_value=_make_html_response(globe_html)
            )
            async with httpx.AsyncClient() as client:
                scraper = GlobeAlScraper(client, "elektronike")
                await scraper.fetch_products(page=2)

        request = route.calls.last.request
        assert "page=2" in str(request.url)


# ── parse_response ─────────────────────────────────────────────────────────


class TestParseResponse:
    def test_correct_number_of_products_parsed(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        assert len(items) == 4

    def test_empty_html_returns_empty_list(self):
        scraper = _scraper_no_client()
        assert scraper.parse_response("") == []

    def test_next_page_detected(self, globe_html):
        scraper = _scraper_no_client()
        scraper.parse_response(globe_html)
        assert scraper._has_next_page is True

    def test_no_pagination_sets_has_next_false(self):
        html = """
        <html><body>
          <div class="product-card" data-id="1">
            <a class="product-link" href="/p/item1">
              <h2 class="product-title"><a href="/p/item1">Product 1</a></h2>
            </a>
            <span class="product-price">5,990</span>
          </div>
        </body></html>
        """
        scraper = _scraper_no_client()
        items = scraper.parse_response(html)
        assert scraper._has_next_page is False
        assert len(items) == 1

    def test_product_names_extracted(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        names = [i["name"] for i in items]
        assert "Lenovo IdeaPad 5 Pro 16\" AMD Ryzen 7" in names
        assert "Canon EOS R50 Mirrorless Camera" in names
        assert "Sony WH-1000XM5 Wireless Headphones" in names
        assert "Samsung Galaxy A55 5G 256GB" in names

    def test_out_of_stock_detected(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        # Canon EOS R50 has class="out-of-stock"
        canon = next(i for i in items if "Canon" in i["name"])
        assert canon["in_stock"] is False

    def test_in_stock_product_detected(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        lenovo = next(i for i in items if "Lenovo" in i["name"])
        assert lenovo["in_stock"] is True

    def test_sale_price_extracted(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        lenovo = next(i for i in items if "Lenovo" in i["name"])
        assert lenovo["price"] == "99,990"
        assert lenovo["original_price"] == "119,990"

    def test_no_sale_original_price_none(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        canon = next(i for i in items if "Canon" in i["name"])
        assert canon["original_price"] is None

    def test_data_id_extracted(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        assert items[0]["id"] == "5001"

    def test_sku_extracted_from_data_attr(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        lenovo = next(i for i in items if "Lenovo" in i["name"])
        assert lenovo["sku"] == "GL-LAPTOP-001"

    def test_sku_none_when_empty_data_attr(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        canon = next(i for i in items if "Canon" in i["name"])
        assert canon["sku"] is None

    def test_image_url_extracted_from_src(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        lenovo = next(i for i in items if "Lenovo" in i["name"])
        assert lenovo["image_url"] == "https://cdn.globe.al/lenovo-ideapad-5.jpg"

    def test_image_url_extracted_from_data_src(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        canon = next(i for i in items if "Canon" in i["name"])
        assert canon["image_url"] == "https://cdn.globe.al/canon-eosr50.jpg"

    def test_protocol_relative_image_prefixed(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        samsung = next(i for i in items if "Samsung Galaxy A55" in i["name"])
        assert samsung["image_url"] == "https://cdn.globe.al/samsung-a55.jpg"

    def test_product_url_absolute(self, globe_html):
        scraper = _scraper_no_client()
        items = scraper.parse_response(globe_html)
        lenovo = next(i for i in items if "Lenovo" in i["name"])
        assert lenovo["url"] == "https://globe.al/product/lenovo-ideapad-5-pro-16"


# ── normalize_data ─────────────────────────────────────────────────────────


class TestNormalizeData:
    def _raw_lenovo(self) -> dict:
        return {
            "id": "5001",
            "name": "Lenovo IdeaPad 5 Pro 16 AMD Ryzen 7",
            "price": "99,990",
            "original_price": "119,990",
            "url": "https://globe.al/product/lenovo-ideapad-5-pro-16",
            "image_url": "https://cdn.globe.al/lenovo-ideapad-5.jpg",
            "in_stock": True,
            "sku": "GL-LAPTOP-001",
        }

    def test_price_parsed_from_albanian_format(self):
        scraper = _scraper_no_client()
        product = scraper.normalize_data(self._raw_lenovo())
        assert product.price == 99990.00

    def test_original_price_parsed(self):
        scraper = _scraper_no_client()
        product = scraper.normalize_data(self._raw_lenovo())
        assert product.original_price == 119990.00

    def test_composite_id_format(self):
        scraper = _scraper_no_client()
        product = scraper.normalize_data(self._raw_lenovo())
        assert product.id == "globe.al:5001"

    def test_source_domain(self):
        scraper = _scraper_no_client()
        product = scraper.normalize_data(self._raw_lenovo())
        assert product.source_domain == "globe.al"

    def test_category(self):
        scraper = _scraper_no_client()
        product = scraper.normalize_data(self._raw_lenovo())
        assert product.category == "elektronike"

    def test_in_stock_true(self):
        scraper = _scraper_no_client()
        product = scraper.normalize_data(self._raw_lenovo())
        assert product.in_stock is True

    def test_in_stock_false(self):
        scraper = _scraper_no_client()
        raw = {**self._raw_lenovo(), "in_stock": False, "original_price": None}
        product = scraper.normalize_data(raw)
        assert product.in_stock is False

    def test_image_url_set(self):
        scraper = _scraper_no_client()
        product = scraper.normalize_data(self._raw_lenovo())
        assert product.image_url == "https://cdn.globe.al/lenovo-ideapad-5.jpg"

    def test_none_image_url(self):
        scraper = _scraper_no_client()
        raw = {**self._raw_lenovo(), "image_url": None}
        product = scraper.normalize_data(raw)
        assert product.image_url is None

    def test_european_price_without_sale(self):
        scraper = _scraper_no_client()
        raw = {
            "id": "5003",
            "name": "Sony WH-1000XM5",
            "price": "29.990",
            "original_price": None,
            "url": "https://globe.al/product/sony-wh1000xm5",
            "image_url": None,
            "in_stock": True,
            "sku": None,
        }
        product = scraper.normalize_data(raw)
        assert product.price == 29990.00
        assert product.original_price is None


# ── scrape() integration ───────────────────────────────────────────────────


class TestScrapeIntegration:
    @pytest.mark.asyncio
    async def test_scrape_parses_all_products(self, globe_html):
        with respx.mock:
            # Page 1: has products + next page link
            # Page 2: return HTML without next page link (signals end)
            call_count = 0

            def side_effect(request):
                nonlocal call_count
                call_count += 1
                if call_count == 1:
                    return _make_html_response(globe_html)
                # No pagination on page 2
                return _make_html_response(
                    "<html><body>"
                    '<div class="product-card" data-id="9999">'
                    '<a class="product-link" href="/p/extra"><h2 class="product-title">'
                    '<a href="/p/extra">Extra Product</a></h2></a>'
                    '<span class="product-price">1,990</span>'
                    "</div></body></html>"
                )

            respx.get("https://globe.al/products").mock(side_effect=side_effect)
            async with httpx.AsyncClient() as client:
                scraper = GlobeAlScraper(client, "elektronike")
                products = await scraper.scrape(max_pages=10)

        # 4 from page 1 + 1 from page 2
        assert len(products) == 5
        assert all(p.source_domain == "globe.al" for p in products)

    @pytest.mark.asyncio
    async def test_scrape_stops_after_no_next_page(self, globe_html):
        """Scraper must stop when parse_response signals no next page."""
        no_pagination_html = globe_html.replace(
            '<a class="pagination__next" href="/categories/elektronike?page=2">Faqja tjetër &rarr;</a>',
            "",
        )
        with respx.mock:
            respx.get("https://globe.al/products").mock(
                return_value=_make_html_response(no_pagination_html)
            )
            async with httpx.AsyncClient() as client:
                scraper = GlobeAlScraper(client, "elektronike")
                products = await scraper.scrape(max_pages=10)

        assert len(products) == 4

    @pytest.mark.asyncio
    async def test_scrape_respects_category(self, globe_html):
        with respx.mock:
            respx.get("https://globe.al/products").mock(
                return_value=_make_html_response(globe_html.replace(
                    "pagination__next", "no-next"
                ))
            )
            async with httpx.AsyncClient() as client:
                scraper = GlobeAlScraper(client, "elektroshtepiake")
                products = await scraper.scrape()

        assert all(p.category == "elektroshtepiake" for p in products)
