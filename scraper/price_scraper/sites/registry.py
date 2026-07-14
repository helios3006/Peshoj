"""
Scraper registry — maps domain names to scraper classes.

How it works
------------
1. Domain-specific subclasses (e.g. NeptunAlScraper) are registered by
   their ``domain`` class attribute automatically.
2. For sites not in this explicit map, the registry falls back to a
   generic platform scraper determined by the ``platform`` key in
   ``sites.yaml`` (e.g. "woocommerce" → WooCommerceScraper).

Adding a new site
-----------------
Option A (custom logic): Create ``price_scraper/sites/mysite_al.py``,
subclass the appropriate base, set ``domain = "mysite.al"``, and import
it here.

Option B (standard platform): Add an entry to ``config/sites.yaml`` with
the correct ``platform`` value.  No Python code needed.
"""
from __future__ import annotations

import logging
from typing import TYPE_CHECKING, Type

import httpx

from ..base import BaseScraper
from .bioherbal_al import BioherbalAlScraper
from .buzzsneakers_al import BuzzsneakersAlScraper
from .globe_al import GlobeAlScraper
from .gosport_al import GosportAlScraper
from .kosport_al import KosportAlScraper
from .neptun_al import NeptunAlScraper
from .opencart import OpenCartScraper
from .ozone_al import OzoneAlScraper
from .megateksa_com import MegateksaComScraper
from .pcstore_al import PcStoreAlScraper
from .planetcomputers_al import PlanetComputersAlScraper
from .prestashop import PrestaShopScraper
from .shopify import ShopifyScraper
from .shopmania_al import ShopmaniaAlScraper
from .sportvision_al import SportvisionAlScraper
from .sportreality_al import SportrealityAlScraper
from .woocommerce import WooCommerceScraper

if TYPE_CHECKING:
    pass

logger = logging.getLogger(__name__)

# ── Explicit domain → class map ────────────────────────────────────────────
# Domains listed here use their dedicated subclass.
# All other domains fall back to the platform-generic class.

_DOMAIN_MAP: dict[str, Type[BaseScraper]] = {
    "neptun.al": NeptunAlScraper,
    "bioherbal.al": BioherbalAlScraper,
    "buzzsneakers.al": BuzzsneakersAlScraper,
    "globe.al": GlobeAlScraper,
    "gosport.al": GosportAlScraper,
    "kosport.al": KosportAlScraper,
    "ozone.al": OzoneAlScraper,
    "shopmania.al": ShopmaniaAlScraper,
    "sportvision.al": SportvisionAlScraper,
    "sportreality.al": SportrealityAlScraper,
    "planetcomputers.al": PlanetComputersAlScraper,
    "pcstore.al": PcStoreAlScraper,
    "megateksa.com": MegateksaComScraper,
}

# ── Platform → generic class map ─────────────────────────────────────────
_PLATFORM_MAP: dict[str, Type[BaseScraper]] = {
    "woocommerce": WooCommerceScraper,
    "shopify": ShopifyScraper,
    "html": GlobeAlScraper,       # uses configurable CSS selectors
    "opencart": OpenCartScraper,
    "prestashop": PrestaShopScraper,
}


def get_scraper_class(domain: str, platform: str = "html") -> Type[BaseScraper]:
    """
    Return the scraper class for the given domain.

    Precedence: explicit domain map > platform map > fallback to HTML.
    """
    if domain in _DOMAIN_MAP:
        return _DOMAIN_MAP[domain]
    cls = _PLATFORM_MAP.get(platform)
    if cls is None:
        logger.warning(
            "Unknown platform %r for %s; defaulting to HTML scraper.", platform, domain
        )
        cls = GlobeAlScraper
    return cls


def build_scraper(
    domain: str,
    category: str,
    client: httpx.AsyncClient,
    site_config: dict | None = None,
) -> BaseScraper:
    """
    Instantiate the correct scraper for ``domain``.

    Parameters
    ----------
    domain      : e.g. "neptun.al"
    category    : category name string passed to the scraper
    client      : shared httpx.AsyncClient
    site_config : dict loaded from sites.yaml for this domain
    """
    cfg = site_config or {}
    platform = cfg.get("platform", "html")
    cls = get_scraper_class(domain, platform)

    # For generic platform scrapers used on a non-native domain,
    # we need to dynamically set the domain attribute.
    if getattr(cls, "domain", None) != domain and cls in (WooCommerceScraper, ShopifyScraper, GlobeAlScraper, PrestaShopScraper, OpenCartScraper):
        cls = type(
            f"DynamicScraper_{domain.replace('.', '_')}",
            (cls,),
            {"domain": domain},
        )

    return cls(client=client, category=category, config=cfg)
