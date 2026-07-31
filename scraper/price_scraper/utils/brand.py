"""
Fallback brand extraction from free-text product titles.

Used only when a scraper's own structured extraction (e.g. a WooCommerce
brand taxonomy attribute) comes back empty. Several stores never tag brand
in any structured field at all, leaving it embedded unpredictably inside
the title text (e.g. "Jeshile Ulliri Pambuk,Per meshkuj,Nike,Oversize").
"""
from __future__ import annotations

import re

# Curated brand names, grouped by domain for maintainability. Matching is
# case-insensitive and whole-word, so casing here is just the canonical
# form returned when a match is found.
KNOWN_BRANDS: tuple[str, ...] = (
    # Phones / tablets / wearables
    "Apple", "Samsung", "Xiaomi", "Redmi", "Poco", "Huawei", "Honor",
    "OnePlus", "Oppo", "Vivo", "Nokia", "Motorola", "Sony", "Google",
    "Realme", "Nothing", "Infinix", "Tecno", "ZTE", "Alcatel", "Meizu",
    "Blackview", "Ulefone", "Doogee", "Garmin",
    # Computers / laptops / gaming peripherals
    "Asus", "Lenovo", "HP", "Dell", "Acer", "MSI", "Toshiba", "Microsoft",
    "Razer", "Logitech", "SteelSeries", "Corsair", "HyperX", "Nintendo",
    # Audio
    "JBL", "Bose", "Beats", "Anker", "Marshall", "Sennheiser",
    # TVs / electronics / appliances
    "LG", "TCL", "Vivax", "Panasonic", "Hitachi", "JVC", "Finlux",
    "Grundig", "Elektra", "Superior", "Amlogic", "Hisense", "Sharp",
    "Philips", "Beko", "Bosch", "Ariston", "Electrolux", "Gorenje",
    "Whirlpool", "Indesit", "Candy", "Daewoo", "Midea", "Simfer",
    "Severin", "Zelmer", "Tefal", "Rowenta", "Ufesa", "Russell Hobbs",
    "Imetec", "Duracell", "Varta", "Brennenstuhl", "Maxell",
    # Sportswear / clothing
    "Nike", "Adidas", "Puma", "Reebok", "New Balance", "Under Armour",
    "Fila", "Converse", "Vans", "Skechers", "Lacoste", "Tommy Hilfiger",
    "Calvin Klein", "The North Face", "Champion", "Kappa", "Umbro",
    "Diadora", "Lotto", "Asics", "Jordan", "Levi's", "Guess", "Ellesse",
)

# Product-line names that imply a brand but don't literally contain it
# (e.g. a listing titled "iPHONE 17 (SIM)" never spells out "Apple").
BRAND_ALIASES: dict[str, str] = {
    "iPhone": "Apple",
    "iPad": "Apple",
    "MacBook": "Apple",
    "iMac": "Apple",
    "AirPods": "Apple",
    "Apple Watch": "Apple",
    "Galaxy": "Samsung",
    "Pixel": "Google",
    "ThinkPad": "Lenovo",
    "IdeaPad": "Lenovo",
    "PlayStation": "Sony",
    "Xbox": "Microsoft",
}

# Longest-first: a multi-word brand (e.g. "New Balance") must be tried
# before a shorter one that could otherwise win as a partial match
# (e.g. "New"). Aliases are merged in alongside the canonical names so a
# product-line term like "iPhone" is matched with the same priority as
# any other token of its length.
_MATCH_TERMS: dict[str, str] = {brand: brand for brand in KNOWN_BRANDS}
_MATCH_TERMS.update(BRAND_ALIASES)

_PATTERNS: tuple[tuple[str, re.Pattern[str]], ...] = tuple(
    (canonical, re.compile(r"\b" + re.escape(term) + r"\b", re.IGNORECASE))
    for term, canonical in sorted(
        _MATCH_TERMS.items(), key=lambda kv: len(kv[0]), reverse=True
    )
)


def extract_brand_from_title(title: str) -> str | None:
    """
    Best-effort brand guess from a product title against a curated
    known-brand list. Returns the canonical brand name, not the casing
    found in the title, or None if nothing matched.
    """
    if not title:
        return None
    for brand, pattern in _PATTERNS:
        if pattern.search(title):
            return brand
    return None
