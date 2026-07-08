"""
One-shot script: fetch images for sportvision.al products that currently have none.

For each product URL, tries in order:
  1. JSON-LD Product 'image' field (existing scraper logic)
  2. og:image meta tag
  3. First <img> inside .product-image or .product-main-image or similar selectors

Then updates product_images table in MySQL directly.
"""
from __future__ import annotations

import asyncio
import json
import re
import os
import sys
import logging

import httpx
from sqlalchemy import create_engine, text

logging.basicConfig(level=logging.INFO, format="%(levelname)s %(message)s")
log = logging.getLogger(__name__)

_BASE = "https://www.sportvision.al"

# Products missing images — relative paths from sportvision.al
MISSING_URLS = [
    "/shapka/261853-crocs-baya-navy",
    "/shapka/259519-colmar-slipper-logo",
    "/sandale/236274-zaxy-go-papete",
    "/cante/185621-sv-bag-sv",
    "/valixhe/217969-j2c-3-in-1-hard-suitcase-20-inch",
    "/valixhe/217569-j2c-3-in-1-hard-suitcase-24-inch",
    "/valixhe/217564-j2c-3-in-1",
    "/corape/223455-nike-jumpman-quarter",
    "/corape/185961-nike-jumpman-crew",
    "/corape/135409-slazenger-trainer",
    "/veshje-te-brendshme/36227-lonsdale-2pk",
    "/veshje-te-brendshme/15717-lonsdale-2pk-brief-sn4",
    "/veshje-te-brendshme/60967-kronos-men-slip",
    "/veshje-te-brendshme/197158-lonsdale-3pk-brief",
    "/veshje-te-brendshme/143073-lonsdale-bokse-lonsdale-2pk-trunk-jn00",
    "/corape/192347-umbro-sneaker",
    "/corape/192357-champion-sneaker",
    "/corape/173353-adidas-3-stripes",
    "/corape/173303-adidas-3-stripes-cushioned",
    "/corape/167520-adidas-thin-and-light",
    "/corape/162484-nike-one-force",
    "/corape/143469-nike-everyday-essential",
    "/corape/101418-umbro-supersneaker",
]

_JSONLD_RE = re.compile(
    r'<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>',
    re.DOTALL,
)
_OG_IMAGE_RE = re.compile(
    r'<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']',
    re.IGNORECASE,
)
_OG_IMAGE_RE2 = re.compile(
    r'<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']',
    re.IGNORECASE,
)
# Sportvision uses class="js-image-zoom" or data-image on main product image
_PRODUCT_IMG_RE = re.compile(
    r'<img[^>]+(?:class=["\'][^"\']*(?:product-image|js-image-zoom|main-image)[^"\']*["\']|'
    r'data-zoom-image=["\'][^"\']+["\'])[^>]+src=["\']([^"\']+)["\']',
    re.IGNORECASE,
)
_PRODUCT_IMG_RE2 = re.compile(
    r'<img[^>]+src=["\']([^"\']+)["\'][^>]+(?:class=["\'][^"\']*(?:product-image|js-image-zoom|main-image)[^"\']*["\']|'
    r'data-zoom-image=["\'][^"\']+["\'])',
    re.IGNORECASE,
)
# data-zoom-image standalone
_DATA_ZOOM_RE = re.compile(r'data-zoom-image=["\']([^"\']+)["\']', re.IGNORECASE)
_DECODER = json.JSONDecoder(strict=False)


def _extract_image(html: str) -> str | None:
    # 1. JSON-LD
    for block in _JSONLD_RE.finditer(html):
        try:
            data = _DECODER.decode(block.group(1))
        except (json.JSONDecodeError, ValueError):
            continue
        if data and data.get("@type") == "Product":
            images = data.get("image", [])
            if isinstance(images, list) and images:
                return images[0]
            if isinstance(images, str) and images:
                return images

    # 2. og:image
    m = _OG_IMAGE_RE.search(html) or _OG_IMAGE_RE2.search(html)
    if m:
        url = m.group(1).strip()
        if url and "sportvision" in url:
            return url

    # 3. data-zoom-image attribute
    m = _DATA_ZOOM_RE.search(html)
    if m:
        url = m.group(1).strip()
        if url and url.startswith("http"):
            return url

    # 4. product img tag patterns
    m = _PRODUCT_IMG_RE.search(html) or _PRODUCT_IMG_RE2.search(html)
    if m:
        url = m.group(1).strip()
        if url and url.startswith("http"):
            return url

    return None


async def fetch_image(client: httpx.AsyncClient, path: str) -> tuple[str, str | None]:
    url = f"{_BASE}{path}"
    try:
        resp = await client.get(url, timeout=15.0)
        resp.raise_for_status()
        image = _extract_image(resp.text)
        return path, image
    except Exception as exc:
        log.warning("Failed %s: %s", url, exc)
        return path, None


async def main() -> None:
    db_url = os.environ.get(
        "DATABASE_URL",
        "mysql+pymysql://user:password@mysql:3306/price_comparison",
    )
    engine = create_engine(db_url)

    async with httpx.AsyncClient(
        headers={"User-Agent": "Mozilla/5.0 (compatible; PriceBot/1.0)"},
        follow_redirects=True,
    ) as client:
        tasks = [fetch_image(client, p) for p in MISSING_URLS]
        results = await asyncio.gather(*tasks)

    found = 0
    with engine.connect() as conn:
        for path, image_url in results:
            if not image_url:
                log.warning("No image found for %s", path)
                continue

            full_url = f"{_BASE}{path}"
            row = conn.execute(
                text(
                    "SELECT pp.product_id FROM product_prices pp "
                    "WHERE pp.product_url = :u LIMIT 1"
                ),
                {"u": full_url},
            ).fetchone()
            if not row:
                log.warning("Product not found in DB for %s", full_url)
                continue

            product_id = row[0]
            existing = conn.execute(
                text(
                    "SELECT id FROM product_images WHERE product_id = :pid AND is_primary = 1 LIMIT 1"
                ),
                {"pid": product_id},
            ).fetchone()

            if existing:
                conn.execute(
                    text(
                        "UPDATE product_images SET url = :url, updated_at = NOW() WHERE id = :id"
                    ),
                    {"url": image_url, "id": existing[0]},
                )
                log.info("Updated image for %s → %s", path, image_url)
            else:
                conn.execute(
                    text(
                        "INSERT INTO product_images (product_id, url, is_primary, created_at, updated_at) "
                        "VALUES (:pid, :url, 1, NOW(), NOW())"
                    ),
                    {"pid": product_id, "url": image_url},
                )
                log.info("Inserted image for %s → %s", path, image_url)

            found += 1

        conn.commit()

    log.info("Done — fixed %d / %d products", found, len(MISSING_URLS))


if __name__ == "__main__":
    asyncio.run(main())
