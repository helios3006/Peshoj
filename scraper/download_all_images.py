"""
One-time script: download all product images that still have external URLs
and update the database with local paths.

Usage:
    docker exec price-comparison-scraper python3 download_all_images.py
"""
import asyncio
import hashlib
import logging
import os
from pathlib import Path

import httpx
from sqlalchemy import MetaData, create_engine, select, update

logging.basicConfig(level=logging.INFO, format="%(asctime)s %(message)s")
logger = logging.getLogger(__name__)

IMAGE_STORAGE_PATH = Path("/images")
IMAGE_URL_PREFIX = "/product-images"
IMAGE_EXTENSIONS = {"jpg", "jpeg", "png", "webp", "gif"}
CONCURRENCY = 20
BATCH_SIZE = 200


async def download_image(client: httpx.AsyncClient, img_id: int, img_url: str) -> tuple[int, str | None]:
    try:
        ext = img_url.rsplit(".", 1)[-1].split("?")[0][:4].lower()
        if ext not in IMAGE_EXTENSIONS:
            ext = "jpg"
        filename = hashlib.md5(img_url.encode()).hexdigest() + "." + ext
        local_path = IMAGE_STORAGE_PATH / filename
        if local_path.exists():
            return img_id, f"{IMAGE_URL_PREFIX}/{filename}"
        response = await client.get(
            img_url,
            headers={"User-Agent": "Mozilla/5.0 (compatible; PriceBot/1.0)"},
            follow_redirects=True,
        )
        if response.status_code == 200:
            local_path.write_bytes(response.content)
            return img_id, f"{IMAGE_URL_PREFIX}/{filename}"
    except Exception:
        pass
    return img_id, None


async def main() -> None:
    IMAGE_STORAGE_PATH.mkdir(parents=True, exist_ok=True)

    host = os.getenv("DB_HOST", "localhost")
    port = os.getenv("DB_PORT", "3306")
    name = os.getenv("DB_DATABASE", "price_comparison")
    user = os.getenv("DB_USERNAME", "user")
    pwd = os.getenv("DB_PASSWORD", "password")
    dsn = f"mysql+pymysql://{user}:{pwd}@{host}:{port}/{name}?charset=utf8mb4"
    engine = create_engine(dsn, pool_pre_ping=True)
    meta = MetaData()
    meta.reflect(bind=engine)
    images_table = meta.tables["product_images"]

    with engine.connect() as conn:
        rows = conn.execute(
            select(images_table.c.id, images_table.c.url).where(
                images_table.c.url.like("http%")
            )
        ).fetchall()

    total = len(rows)
    logger.info("Found %d images with external URLs", total)

    done = 0
    failed = 0
    sem = asyncio.Semaphore(CONCURRENCY)

    async def bounded(client, img_id, img_url):
        async with sem:
            return await download_image(client, img_id, img_url)

    async with httpx.AsyncClient(timeout=15) as client:
        for batch_start in range(0, total, BATCH_SIZE):
            batch = rows[batch_start:batch_start + BATCH_SIZE]
            tasks = [bounded(client, img_id, img_url) for img_id, img_url in batch]
            results = await asyncio.gather(*tasks)

            updates = [(img_id, local_url) for img_id, local_url in results if local_url]
            fails = sum(1 for _, local_url in results if local_url is None)

            if updates:
                with engine.begin() as conn:
                    for img_id, local_url in updates:
                        conn.execute(
                            update(images_table)
                            .where(images_table.c.id == img_id)
                            .values(url=local_url)
                        )

            done += len(updates)
            failed += fails
            logger.info(
                "Progress %d/%d — downloaded: %d, failed: %d",
                min(batch_start + BATCH_SIZE, total), total, done, failed,
            )

    logger.info("Done. Downloaded: %d, Failed: %d", done, failed)


if __name__ == "__main__":
    asyncio.run(main())
