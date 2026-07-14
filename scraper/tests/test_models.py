"""
Unit tests for the ScrapedProduct Pydantic model.

Tests cover:
- Valid construction
- Price coercion from multiple string formats
- Validation errors for invalid data
- original_price sanity-check (must exceed price)
- HTML stripping in description
- Empty SKU → None coercion
"""
from __future__ import annotations

import pytest
from pydantic import ValidationError

from price_scraper.models import ScrapedProduct, _parse_price


# ── _parse_price helper ────────────────────────────────────────────────────


class TestParsePriceHelper:
    def test_integer(self):
        assert _parse_price(12999) == 12999.00

    def test_float(self):
        assert _parse_price(129.99) == 129.99

    def test_plain_string(self):
        assert _parse_price("12999") == 12999.00

    def test_us_format(self):
        assert _parse_price("12,999.00") == 12999.00

    def test_european_format(self):
        assert _parse_price("12.999,00") == 12999.00

    def test_currency_suffix(self):
        assert _parse_price("12 999 Lekë") == 12999.00

    def test_currency_prefix(self):
        assert _parse_price("€ 29.99") == 29.99

    def test_decimal_comma(self):
        assert _parse_price("29,99") == 29.99

    def test_none_returns_none(self):
        assert _parse_price(None) is None

    def test_empty_string_returns_none(self):
        assert _parse_price("") is None

    def test_invalid_raises(self):
        with pytest.raises(ValueError):
            _parse_price("no-numbers-here")


# ── ScrapedProduct construction ────────────────────────────────────────────


VALID_PAYLOAD = {
    "id": "neptun.al:1001",
    "title": "Samsung Galaxy S24",
    "price": 89999.00,
    "category": "elektronike",
    "source_domain": "neptun.al",
    "product_url": "https://neptun.al/product/samsung-s24/",
}


class TestScrapedProductValid:
    def test_minimal_valid(self):
        product = ScrapedProduct(**VALID_PAYLOAD)
        assert product.title == "Samsung Galaxy S24"
        assert product.price == 89999.00
        assert product.in_stock is True
        assert product.original_price is None

    def test_price_from_string(self):
        product = ScrapedProduct(**{**VALID_PAYLOAD, "price": "89,999.00"})
        assert product.price == 89999.00

    def test_price_from_european_string(self):
        product = ScrapedProduct(**{**VALID_PAYLOAD, "price": "89.999,00"})
        assert product.price == 89999.00

    def test_price_from_integer(self):
        product = ScrapedProduct(**{**VALID_PAYLOAD, "price": 89999})
        assert product.price == 89999.00

    def test_with_sale_price(self):
        product = ScrapedProduct(
            **VALID_PAYLOAD,
            original_price=99999.00,
        )
        assert product.original_price == 99999.00

    def test_in_stock_false(self):
        product = ScrapedProduct(**{**VALID_PAYLOAD, "in_stock": False})
        assert product.in_stock is False

    def test_optional_fields_default_none(self):
        product = ScrapedProduct(**VALID_PAYLOAD)
        assert product.image_url is None
        assert product.brand is None
        assert product.sku is None
        assert product.description is None
        assert product.specifications is None

    def test_title_stripped(self):
        product = ScrapedProduct(**{**VALID_PAYLOAD, "title": "  Sony TV  "})
        assert product.title == "Sony TV"

    def test_description_html_stripped(self):
        product = ScrapedProduct(
            **VALID_PAYLOAD,
            description="<p>Latest <strong>flagship</strong> phone.</p>",
        )
        assert product.description == "Latest flagship phone."

    def test_empty_description_to_none(self):
        product = ScrapedProduct(**{**VALID_PAYLOAD, "description": "<p></p>"})
        assert product.description is None

    def test_empty_sku_to_none(self):
        product = ScrapedProduct(**{**VALID_PAYLOAD, "sku": ""})
        assert product.sku is None

    def test_whitespace_sku_to_none(self):
        product = ScrapedProduct(**{**VALID_PAYLOAD, "sku": "   "})
        assert product.sku is None

    def test_valid_sku_preserved(self):
        product = ScrapedProduct(**{**VALID_PAYLOAD, "sku": "SAM-S24-256"})
        assert product.sku == "SAM-S24-256"

    def test_specifications_dict(self):
        specs = {"ram": "8GB", "storage": "256GB"}
        product = ScrapedProduct(**{**VALID_PAYLOAD, "specifications": specs})
        assert product.specifications == specs


# ── original_price sanity check ────────────────────────────────────────────


class TestOriginalPriceSanity:
    def test_original_price_higher_than_price_kept(self):
        product = ScrapedProduct(**VALID_PAYLOAD, original_price=99999.00)
        assert product.original_price == 99999.00

    def test_original_price_equal_to_price_nullified(self):
        product = ScrapedProduct(**VALID_PAYLOAD, original_price=89999.00)
        assert product.original_price is None

    def test_original_price_lower_than_price_nullified(self):
        product = ScrapedProduct(**VALID_PAYLOAD, original_price=50000.00)
        assert product.original_price is None

    def test_original_price_none_stays_none(self):
        product = ScrapedProduct(**VALID_PAYLOAD, original_price=None)
        assert product.original_price is None

    def test_original_price_empty_string_to_none(self):
        product = ScrapedProduct(**{**VALID_PAYLOAD, "original_price": ""})
        assert product.original_price is None


# ── Validation errors ──────────────────────────────────────────────────────


class TestScrapedProductInvalid:
    def test_empty_title_raises(self):
        with pytest.raises(ValidationError) as exc_info:
            ScrapedProduct(**{**VALID_PAYLOAD, "title": "   "})
        assert "title must not be empty" in str(exc_info.value)

    def test_negative_price_raises(self):
        with pytest.raises(ValidationError):
            ScrapedProduct(**{**VALID_PAYLOAD, "price": -1.0})

    def test_unparseable_price_raises(self):
        with pytest.raises(ValidationError):
            ScrapedProduct(**{**VALID_PAYLOAD, "price": "free"})

    def test_missing_required_field_raises(self):
        payload = {k: v for k, v in VALID_PAYLOAD.items() if k != "title"}
        with pytest.raises(ValidationError):
            ScrapedProduct(**payload)
