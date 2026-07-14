"""
Pydantic data models for normalized scraped product data.

Every scraper in the framework must produce `ScrapedProduct` instances.
The model validates and coerces raw input so that downstream DB injection
always receives clean, typed data.
"""
from __future__ import annotations

import re
from typing import Any, Optional

from pydantic import BaseModel, field_validator, model_validator


class ScrapedProduct(BaseModel):
    """
    Canonical representation of a single scraped product.

    Designed to map directly to the `products`, `product_prices`, and
    `product_images` tables in the Laravel backend database.

    Fields
    ------
    id              Composite key: "{source_domain}:{external_id}".
                    Used to detect duplicates across scrape runs.
    title           Product display name (stripped of HTML/whitespace).
    price           Current selling price in ALL (Albanian Lek).
    original_price  Pre-sale price; None when not on sale, or when the
                    scraped value is <= price (sanity check).
    category        Category name matching the project taxonomy
                    (e.g. "elektronike", "elektroshtepiake").
    source_domain   Bare domain without scheme (e.g. "neptun.al").
    product_url     Absolute URL to the product detail page.
    image_url       Primary product image URL (optional).
    in_stock        True for instock / onbackorder; False otherwise.
    brand           Brand / manufacturer name (optional).
    description     Short plain-text description (HTML stripped).
    sku             Store-level SKU (optional).
    specifications  Free-form key/value attributes (optional).
    """

    # ── Required ─────────────────────────────────────────────────────────
    id: str
    title: str
    price: float
    category: str
    source_domain: str
    product_url: str

    # ── Optional ─────────────────────────────────────────────────────────
    original_price: Optional[float] = None
    image_url: Optional[str] = None
    in_stock: bool = True
    brand: Optional[str] = None
    description: Optional[str] = None
    sku: Optional[str] = None
    specifications: Optional[dict[str, Any]] = None

    # ── Validators ───────────────────────────────────────────────────────

    @field_validator("title")
    @classmethod
    def title_not_empty(cls, v: str) -> str:
        if not v.strip():
            raise ValueError("title must not be empty")
        return v.strip()

    @field_validator("price", mode="before")
    @classmethod
    def coerce_price(cls, v: object) -> float:
        result = _parse_price(v)
        if result is None or result < 0:
            raise ValueError(f"Invalid price: {v!r}")
        return result

    @field_validator("original_price", mode="before")
    @classmethod
    def coerce_original_price(cls, v: object) -> Optional[float]:
        if v is None or (isinstance(v, str) and not v.strip()):
            return None
        result = _parse_price(v)
        if result is not None and result < 0:
            raise ValueError(f"Invalid original_price: {v!r}")
        return result

    @field_validator("description", mode="before")
    @classmethod
    def strip_html_description(cls, v: object) -> Optional[str]:
        if v is None:
            return None
        text = re.sub(r"<[^>]+>", "", str(v)).strip()
        return text or None

    @field_validator("sku", mode="before")
    @classmethod
    def empty_sku_to_none(cls, v: object) -> Optional[str]:
        if not v or not str(v).strip():
            return None
        return str(v).strip()

    @model_validator(mode="after")
    def original_price_must_exceed_price(self) -> "ScrapedProduct":
        """Nullify original_price if it is not actually higher than price."""
        if self.original_price is not None and self.original_price <= self.price:
            self.original_price = None
        return self


# ── Internal helpers ───────────────────────────────────────────────────────


def _parse_price(raw: object) -> Optional[float]:
    """
    Extract a float from a price value of any type.

    Handles:
    - Plain int/float:              12999         → 12999.00
    - US format string:             "12,999.00"   → 12999.00
    - European format string:       "12.999,00"   → 12999.00
    - String with currency suffix:  "12 999 Lekë" → 12999.00
    - WooCommerce minor-unit int:   Already divided by caller before passing.
    """
    if raw is None:
        return None
    if isinstance(raw, float):
        return round(raw, 2)
    if isinstance(raw, int):
        return round(float(raw), 2)
    if not isinstance(raw, str):
        raise ValueError(f"Cannot parse price from type {type(raw).__name__}")

    text = raw.strip()
    if not text:
        return None

    # Strip everything except digits, commas, and dots
    cleaned = re.sub(r"[^\d.,]", "", text)
    if not cleaned:
        raise ValueError(f"No numeric content in price string: {raw!r}")

    # Disambiguate thousand-separator vs decimal-separator
    if "," in cleaned and "." in cleaned:
        if cleaned.rindex(".") < cleaned.rindex(","):
            # European: "1.299,00" → "1299.00"
            cleaned = cleaned.replace(".", "").replace(",", ".")
        else:
            # US: "1,299.00" → "1299.00"
            cleaned = cleaned.replace(",", "")
    elif "," in cleaned:
        after_comma = cleaned.split(",", 1)[1]
        if len(after_comma) <= 2:
            # Decimal comma: "12,99" → "12.99"
            cleaned = cleaned.replace(",", ".")
        else:
            # Thousands comma: "12,999" → "12999"
            cleaned = cleaned.replace(",", "")
    elif "." in cleaned:
        after_dot = cleaned.split(".", 1)[1]
        if len(after_dot) == 3:
            # European thousands-dot only: "29.990" → "29990"
            cleaned = cleaned.replace(".", "")
        # else: decimal dot "29.99" — leave as-is

    return round(float(cleaned), 2)
