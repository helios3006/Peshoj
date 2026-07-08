"""
Shared pytest fixtures for the price-scraper test suite.

All HTTP calls are mocked — no live network requests are made.
Fixtures return the raw content of the fixture files so each test
can set up its own respx routes independently.
"""
from __future__ import annotations

import json
from pathlib import Path

import pytest

FIXTURES_DIR = Path(__file__).parent / "fixtures"


@pytest.fixture(scope="session")
def neptun_api_payload() -> list[dict]:
    """Raw JSON list returned by the WooCommerce Store API mock."""
    return json.loads((FIXTURES_DIR / "neptun_api.json").read_text(encoding="utf-8"))


@pytest.fixture(scope="session")
def globe_html() -> str:
    """Raw HTML returned by the globe.al catalogue page mock."""
    return (FIXTURES_DIR / "globe_products.html").read_text(encoding="utf-8")
