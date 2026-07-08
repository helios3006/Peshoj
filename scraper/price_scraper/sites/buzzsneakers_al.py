"""
Scraper for buzzsneakers.al — same custom platform as sportreality.al.
"""
from __future__ import annotations

from typing import Any

import httpx

from .sportreality_al import SportrealityAlScraper


class BuzzsneakersAlScraper(SportrealityAlScraper):
    domain = "buzzsneakers.al"

    _BASE = "https://www.buzzsneakers.al"

    def __init__(
        self,
        client: httpx.AsyncClient,
        category: str,
        config: dict[str, Any] | None = None,
    ) -> None:
        super().__init__(client, category, config)
