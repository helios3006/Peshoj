"""
Stock checker for stores that don't expose stock status on listing pages.

Reads product URLs from the database, fetches each detail page concurrently,
parses availability, and updates is_available / stock_status in product_prices.

Run after each scrape cycle (called by entrypoint.sh).
"""
from __future__ import annotations

import asyncio
import json
import logging
import os
import re
from datetime import datetime, timezone

import httpx
from bs4 import BeautifulSoup
from dotenv import load_dotenv
from sqlalchemy import create_engine, text

load_dotenv()
logging.basicConfig(
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
    datefmt="%H:%M:%S",
    level=logging.INFO,
)
logger = logging.getLogger(__name__)

# Maps store slug (as stored in DB) to parser key
STORES_TO_CHECK: dict[str, str] = {
    "megateksa-com": "megateksa",
    "sportreality-al": "sportreality",
    "azaelectronics-com": "azaelectronics",
}

_JSONLD_RE = re.compile(
    r'<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>',
    re.DOTALL,
)


# ── Store-specific parsers ─────────────────────────────────────────────────────

def _parse_megateksa(html: str) -> bool:
    soup = BeautifulSoup(html, "lxml")
    el = soup.select_one(".stock")
    if el is None:
        return True
    return "unavailable" not in (el.get("class") or [])


def _parse_sportreality(html: str) -> bool:
    for block in _JSONLD_RE.finditer(html):
        try:
            data = json.loads(block.group(1))
            if data.get("@type") == "Product":
                availability = data.get("offers", {}).get("availability", "")
                return "OutOfStock" not in availability
        except (json.JSONDecodeError, AttributeError):
            continue
    return True


def _parse_azaelectronics(html: str) -> bool:
    soup = BeautifulSoup(html, "lxml")
    stok_span = soup.find(string=lambda t: t and "Stoku" in t)
    if stok_span is None:
        return True
    parent_div = stok_span.parent.parent if stok_span.parent else None
    if parent_div is None:
        return True
    div_text = parent_div.get_text(separator=" ", strip=True).lower()
    return "gjendje" in div_text and "pa gjendje" not in div_text


PARSERS: dict[str, object] = {
    "megateksa": _parse_megateksa,
    "sportreality": _parse_sportreality,
    "azaelectronics": _parse_azaelectronics,
}


# ── Database helpers ───────────────────────────────────────────────────────────

def _get_engine():
    host = os.getenv("DB_HOST", "mysql")
    port = os.getenv("DB_PORT", "3306")
    name = os.getenv("DB_DATABASE", "price_comparison")
    user = os.getenv("DB_USERNAME", "user")
    pwd = os.getenv("DB_PASSWORD", "password")
    dsn = f"mysql+pymysql://{user}:{pwd}@{host}:{port}/{name}?charset=utf8mb4"
    return create_engine(dsn, pool_pre_ping=True)


def _load_products(engine, store_slugs: list[str]) -> list[dict]:
    """Return list of {price_id, product_url, store_slug} for all target stores."""
    placeholders = ", ".join(f":slug{i}" for i in range(len(store_slugs)))
    params = {f"slug{i}": slug for i, slug in enumerate(store_slugs)}
    sql = f"""
        SELECT pp.id, pp.product_url, s.slug
        FROM product_prices pp
        JOIN stores s ON s.id = pp.store_id
        WHERE s.slug IN ({placeholders})
          AND pp.product_url IS NOT NULL
          AND pp.product_url != ''
    """
    with engine.connect() as conn:
        rows = conn.execute(text(sql), params).fetchall()
    return [{"price_id": r[0], "product_url": r[1], "store_slug": r[2]} for r in rows]


def _bulk_update(engine, updates: list[dict]) -> int:
    """Update is_available and stock_status for a list of {price_id, in_stock}."""
    if not updates:
        return 0
    now = datetime.now(timezone.utc).replace(tzinfo=None)
    with engine.begin() as conn:
        for batch_start in range(0, len(updates), 500):
            batch = updates[batch_start: batch_start + 500]
            for u in batch:
                conn.execute(
                    text("""
                        UPDATE product_prices
                        SET is_available = :avail,
                            stock_status = :status,
                            updated_at   = :now
                        WHERE id = :pid
                    """),
                    {
                        "avail": u["in_stock"],
                        "status": "in_stock" if u["in_stock"] else "out_of_stock",
                        "now": now,
                        "pid": u["price_id"],
                    },
                )
    return len(updates)


# ── Async fetcher ──────────────────────────────────────────────────────────────

async def _fetch_one(
    client: httpx.AsyncClient,
    semaphore: asyncio.Semaphore,
    item: dict,
    parser_key: str,
) -> dict | None:
    parser = PARSERS[parser_key]
    async with semaphore:
        try:
            resp = await client.get(item["product_url"], timeout=15, follow_redirects=True)
            resp.raise_for_status()
            in_stock = parser(resp.text)
            return {"price_id": item["price_id"], "in_stock": in_stock}
        except Exception as exc:
            logger.debug("Failed to check %s: %s", item["product_url"], exc)
            return None


async def _run_checks(products_by_parser: dict[str, list[dict]]) -> list[dict]:
    """Fetch all product pages concurrently and return stock status results."""
    semaphore = asyncio.Semaphore(10)
    headers = {"User-Agent": "Mozilla/5.0 (compatible; PriceBot/1.0)"}

    async with httpx.AsyncClient(headers=headers) as client:
        tasks = []
        for parser_key, items in products_by_parser.items():
            for item in items:
                tasks.append(_fetch_one(client, semaphore, item, parser_key))

        results = await asyncio.gather(*tasks)

    return [r for r in results if r is not None]


# ── Main ───────────────────────────────────────────────────────────────────────

def main() -> None:
    engine = _get_engine()
    store_slugs = list(STORES_TO_CHECK.keys())

    logger.info("Loading products for stock check: %s", store_slugs)
    products = _load_products(engine, store_slugs)

    if not products:
        logger.info("No products found for stock check — skipping.")
        return

    logger.info("Checking stock for %d products across %d stores...", len(products), len(store_slugs))

    # Group by parser key
    products_by_parser: dict[str, list[dict]] = {}
    for p in products:
        parser_key = STORES_TO_CHECK[p["store_slug"]]
        products_by_parser.setdefault(parser_key, []).append(p)

    for key, items in products_by_parser.items():
        logger.info("  %s: %d products", key, len(items))

    results = asyncio.run(_run_checks(products_by_parser))

    updated = _bulk_update(engine, results)
    oos_count = sum(1 for r in results if not r["in_stock"])
    logger.info(
        "Stock check done — %d updated, %d in_stock, %d out_of_stock",
        updated,
        updated - oos_count,
        oos_count,
    )


if __name__ == "__main__":
    main()
