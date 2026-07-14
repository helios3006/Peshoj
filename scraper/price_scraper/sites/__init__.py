from .registry import build_scraper, get_scraper_class
from .neptun_al import NeptunAlScraper
from .globe_al import GlobeAlScraper
from .woocommerce import WooCommerceScraper
from .shopify import ShopifyScraper

__all__ = [
    "build_scraper",
    "get_scraper_class",
    "NeptunAlScraper",
    "GlobeAlScraper",
    "WooCommerceScraper",
    "ShopifyScraper",
]
