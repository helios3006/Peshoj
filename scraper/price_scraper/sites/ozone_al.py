"""
Scraper for ozone.al — PrestaShop JSON API.

Inherits all logic from PrestaShopScraper; only sets the domain.
See prestashop.py for implementation details.
"""
from __future__ import annotations

from .prestashop import PrestaShopScraper


class OzoneAlScraper(PrestaShopScraper):
    """Concrete PrestaShop scraper for ozone.al."""

    domain = "ozone.al"
