"""Price parsing utilities shared across scrapers."""
from __future__ import annotations

import re
from typing import Optional


def parse_price(raw: object) -> Optional[float]:
    """
    Parse a price value from multiple input formats.

    Handles European (1.299,00), US (1,299.00), plain numeric, and
    strings with currency symbols (e.g. "12 999 Lekë", "€ 29.99").

    Returns ``None`` when ``raw`` is None or an empty string.
    Raises ``ValueError`` for unparseable input.
    """
    if raw is None:
        return None
    if isinstance(raw, float):
        return round(raw, 2)
    if isinstance(raw, int):
        return round(float(raw), 2)
    text = str(raw).strip()
    if not text:
        return None

    cleaned = re.sub(r"[^\d.,]", "", text)
    if not cleaned:
        raise ValueError(f"No numeric content in: {raw!r}")

    if "," in cleaned and "." in cleaned:
        if cleaned.rindex(".") < cleaned.rindex(","):
            cleaned = cleaned.replace(".", "").replace(",", ".")
        else:
            cleaned = cleaned.replace(",", "")
    elif "," in cleaned:
        after = cleaned.split(",", 1)[1]
        if len(after) <= 2:
            cleaned = cleaned.replace(",", ".")
        else:
            cleaned = cleaned.replace(",", "")
    elif "." in cleaned:
        after = cleaned.split(".", 1)[1]
        if len(after) == 3:
            # European thousands-dot: "29.990" → "29990"
            cleaned = cleaned.replace(".", "")

    return round(float(cleaned), 2)


def woocommerce_price(raw_string: str, minor_unit: int) -> float:
    """
    Convert a WooCommerce price string (stored in minor units) to a float.

    WooCommerce stores prices as integer strings in the currency's smallest
    unit. For currencies with ``minor_unit=2`` (e.g. EUR), "1299" → 12.99.
    For currencies with ``minor_unit=0`` (e.g. ALL), "12999" → 12999.00.

    Parameters
    ----------
    raw_string : The price string from WooCommerce API (e.g. "1299900").
    minor_unit : ``currency_minor_unit`` from the prices block.
    """
    value = float(raw_string) if raw_string else 0.0
    divisor = 10 ** minor_unit
    return round(value / divisor, 2)
