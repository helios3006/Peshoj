"""
Database injection layer.

Maps ``ScrapedProduct`` instances into the Laravel backend schema:

    stores             ← upsert by domain slug
    categories         ← upsert by slug
    currencies         ← look up by code (ALL); create if absent
    products           ← upsert by slug derived from title
    product_prices     ← upsert by (product_id, store_id)
    product_images     ← upsert primary image by product_id
    price_histories    ← insert when price changes

All writes use SQLAlchemy Core (not ORM) for compatibility with the
existing Laravel-managed schema (no declarative models needed).

Typical usage
-------------
::

    injector = DatabaseInjector.from_env()
    stats = injector.inject(products)
    print(stats)   # {"inserted": 10, "updated": 3, "skipped": 0}
"""
from __future__ import annotations

import hashlib
import json
import logging
import os
from datetime import datetime, timedelta, timezone
from pathlib import Path
from typing import Any

import httpx

from sqlalchemy import (
    MetaData,
    Table,
    create_engine,
    insert,
    select,
    update,
)
from sqlalchemy.exc import IntegrityError
from sqlalchemy.orm import Session

from .models import ScrapedProduct
from .utils.product_matcher import CandidateProduct, find_matching_product
from .utils.slug import slugify

logger = logging.getLogger(__name__)

_CURRENCY_CODE = "ALL"
_COUNTRY_CODE = "AL"
_IMAGE_STORAGE_PATH = Path("/images")
_IMAGE_URL_PREFIX = "/product-images"
_IMAGE_EXTENSIONS = {"jpg", "jpeg", "png", "webp", "gif"}
_FAILED_CACHE_PATH = Path("/tmp/failed_image_urls.json")
_FAILED_CACHE_TTL = timedelta(hours=24)


class DatabaseInjector:
    """
    Injects scraped products into the price-comparison MySQL database.

    Thread-safety: each call to ``inject()`` opens a new Session and
    commits atomically.  Do not share instances across async tasks without
    separate engine pools.
    """

    def __init__(self, dsn: str) -> None:
        self._engine = create_engine(
            dsn,
            pool_pre_ping=True,
            pool_recycle=3_600,
        )
        self._meta = MetaData()
        self._meta.reflect(bind=self._engine)
        # Cached (cookies, user_agent) per domain obtained via FlareSolverr
        self._cf_sessions: dict[str, tuple[dict[str, str], str]] = {}
        # URLs that failed to download recently — skip for 24 h before retrying
        self._failed_url_cache: dict[str, datetime] = self._load_failed_cache()

    # ── Factory ───────────────────────────────────────────────────────────

    @classmethod
    def from_env(cls) -> "DatabaseInjector":
        host = os.getenv("DB_HOST", "localhost")
        port = os.getenv("DB_PORT", "3306")
        name = os.getenv("DB_DATABASE", "price_comparison")
        user = os.getenv("DB_USERNAME", "user")
        pwd = os.getenv("DB_PASSWORD", "password")
        dsn = f"mysql+pymysql://{user}:{pwd}@{host}:{port}/{name}?charset=utf8mb4"
        return cls(dsn)

    # ── Table accessors ───────────────────────────────────────────────────

    @property
    def _stores(self) -> Table:
        return self._meta.tables["stores"]

    @property
    def _categories(self) -> Table:
        return self._meta.tables["categories"]

    @property
    def _currencies(self) -> Table:
        return self._meta.tables["currencies"]

    @property
    def _products(self) -> Table:
        return self._meta.tables["products"]

    @property
    def _product_prices(self) -> Table:
        return self._meta.tables["product_prices"]

    @property
    def _product_images(self) -> Table:
        return self._meta.tables["product_images"]

    @property
    def _price_histories(self) -> Table | None:
        return self._meta.tables.get("price_histories")

    # ── Public API ────────────────────────────────────────────────────────

    def inject(self, products: list[ScrapedProduct]) -> dict[str, int]:
        """
        Upsert a batch of products into the database.

        Returns a summary dict:
            {"inserted": N, "updated": N, "skipped": N}
        """
        stats: dict[str, int] = {"inserted": 0, "updated": 0, "skipped": 0}
        if not products:
            return stats

        domains = {p.source_domain for p in products}
        categories = {p.category for p in products}

        # Phase 1: commit stores/categories/currency so they survive per-product rollbacks
        with Session(self._engine) as session:
            currency_id = self._get_or_create_currency(session)
            store_map = {d: self._get_or_create_store(session, d) for d in domains}
            category_map = {
                c: self._get_or_create_category(session, c) for c in categories
            }
            session.commit()

        # Phase 2: upsert products; isolate each failure with a savepoint
        with Session(self._engine) as session:
            for scraped in products:
                store_id = store_map[scraped.source_domain]
                category_id = category_map[scraped.category]
                sp = session.begin_nested()
                try:
                    action = self._upsert_product(
                        session, scraped, store_id, category_id, currency_id
                    )
                    sp.commit()
                    stats[action] += 1
                except Exception as exc:
                    logger.warning(
                        "Failed to inject product %s: %s", scraped.id, exc
                    )
                    sp.rollback()
                    stats["skipped"] += 1

            session.commit()

        return stats

    def mark_missing_as_unavailable(
        self, store_domain: str, category_slug: str, since: datetime
    ) -> int:
        """
        After a scrape run, mark products from this store+category that were
        NOT seen (last_checked_at < since) as out_of_stock.

        Only called when the scraper returned at least one product — an empty
        result most likely means a network failure, not a cleared catalogue.
        """
        store_slug = slugify(store_domain.replace(".", "-"))
        with Session(self._engine) as session:
            store_row = session.execute(
                select(self._stores.c.id).where(self._stores.c.slug == store_slug)
            ).first()
            if not store_row:
                return 0
            store_id = int(store_row[0])

            category_row = session.execute(
                select(self._categories.c.id).where(
                    self._categories.c.slug == category_slug
                )
            ).first()
            if not category_row:
                return 0
            category_id = int(category_row[0])

            stale = session.execute(
                select(self._product_prices.c.id)
                .join(
                    self._products,
                    self._product_prices.c.product_id == self._products.c.id,
                )
                .where(self._product_prices.c.store_id == store_id)
                .where(self._products.c.category_id == category_id)
                .where(self._product_prices.c.last_checked_at < since)
                .where(self._product_prices.c.is_available == True)  # noqa: E712
            ).fetchall()

            if not stale:
                return 0

            stale_ids = [int(row[0]) for row in stale]
            session.execute(
                update(self._product_prices)
                .where(self._product_prices.c.id.in_(stale_ids))
                .values(
                    is_available=False,
                    stock_status="out_of_stock",
                    updated_at=_now(),
                )
            )
            session.commit()
            logger.info(
                "Marked %d products from %s/%s as out_of_stock (not seen since %s)",
                len(stale_ids),
                store_domain,
                category_slug,
                since.isoformat(),
            )
            return len(stale_ids)

    # ── Internal: look-up / upsert helpers ───────────────────────────────

    def _get_or_create_currency(self, session: Session) -> int:
        row = session.execute(
            select(self._currencies.c.id).where(
                self._currencies.c.code == _CURRENCY_CODE
            )
        ).first()
        if row:
            return int(row[0])

        now = _now()
        result = session.execute(
            insert(self._currencies).values(
                code=_CURRENCY_CODE,
                name="Albanian Lek",
                symbol="Lekë",
                exchange_rate_to_usd=0.010200,
                is_active=True,
                created_at=now,
                updated_at=now,
            )
        )
        return int(result.lastrowid)

    def _get_or_create_store(self, session: Session, domain: str) -> int:
        slug = slugify(domain.replace(".", "-"))
        row = session.execute(
            select(self._stores.c.id).where(self._stores.c.slug == slug)
        ).first()
        if row:
            return int(row[0])

        now = _now()
        result = session.execute(
            insert(self._stores).values(
                name=domain,
                slug=slug,
                website_url=f"https://{domain}",
                country=_COUNTRY_CODE,
                is_active=True,
                scraping_priority=5,
                created_at=now,
                updated_at=now,
            )
        )
        return int(result.lastrowid)

    def _get_or_create_category(self, session: Session, name: str) -> int:
        slug = slugify(name)
        row = session.execute(
            select(self._categories.c.id).where(self._categories.c.slug == slug)
        ).first()
        if row:
            return int(row[0])

        now = _now()
        result = session.execute(
            insert(self._categories).values(
                name=name,
                slug=slug,
                is_active=True,
                order=0,
                created_at=now,
                updated_at=now,
            )
        )
        return int(result.lastrowid)

    def _upsert_product(
        self,
        session: Session,
        scraped: ScrapedProduct,
        store_id: int,
        category_id: int,
        currency_id: int,
    ) -> str:
        slug = slugify(scraped.title[:200])
        now = _now()

        row = session.execute(
            select(self._products.c.id).where(self._products.c.slug == slug)
        ).first()

        fuzzy_match_id = (
            self._find_fuzzy_match(session, scraped, category_id)
            if row is None
            else None
        )

        if row is None and fuzzy_match_id is not None:
            product_id = fuzzy_match_id
            update_values = {"category_id": category_id, "updated_at": now}
            if scraped.brand:
                update_values["brand"] = scraped.brand
            session.execute(
                update(self._products)
                .where(self._products.c.id == product_id)
                .values(**update_values)
            )
            action = "updated"
        elif row is None:
            sp = session.begin_nested()
            try:
                result = session.execute(
                    insert(self._products).values(
                        name=scraped.title,
                        slug=slug,
                        description=scraped.description,
                        category_id=category_id,
                        brand=scraped.brand,
                        sku=scraped.sku,
                        specifications=scraped.specifications,
                        is_active=True,
                        view_count=0,
                        created_at=now,
                        updated_at=now,
                    )
                )
                sp.commit()
                product_id = int(result.lastrowid)
                action = "inserted"
            except IntegrityError:
                # Could be slug collision (concurrent insert) or another unique constraint (e.g. sku).
                # Try slug first, then SKU; if still nothing, re-raise so the outer handler skips.
                sp.rollback()
                row = session.execute(
                    select(self._products.c.id).where(
                        self._products.c.slug == slug
                    )
                ).first()
                if row is None and scraped.sku:
                    row = session.execute(
                        select(self._products.c.id).where(
                            self._products.c.sku == scraped.sku
                        )
                    ).first()
                if row is None:
                    raise
                product_id = int(row[0])
                update_values: dict[str, Any] = {
                    "category_id": category_id,
                    "updated_at": now,
                }
                if scraped.brand:
                    update_values["brand"] = scraped.brand
                session.execute(
                    update(self._products)
                    .where(self._products.c.id == product_id)
                    .values(**update_values)
                )
                action = "updated"
        else:
            product_id = int(row[0])
            update_values = {"category_id": category_id, "updated_at": now}
            if scraped.brand:
                update_values["brand"] = scraped.brand
            session.execute(
                update(self._products)
                .where(self._products.c.id == product_id)
                .values(**update_values)
            )
            action = "updated"

        price_id = self._upsert_price(
            session, scraped, product_id, store_id, currency_id, now
        )

        if scraped.image_url:
            local_url = self._download_image(scraped.image_url)
            image_url_to_store = local_url or scraped.image_url
            if len(image_url_to_store) <= 255:
                img_sp = session.begin_nested()
                try:
                    self._upsert_image(session, product_id, image_url_to_store, now)
                    img_sp.commit()
                except Exception as img_exc:
                    img_sp.rollback()
                    logger.debug("Skipped image for %s: %s", scraped.id, img_exc)

        return action

    def _find_fuzzy_match(
        self, session: Session, scraped: ScrapedProduct, category_id: int
    ) -> int | None:
        """
        Fall back to fuzzy matching (see utils/product_matcher.py) when no
        product exists with this exact slug — different stores often scrape
        slightly different titles for the same physical product. Only
        attempted when a brand is known: it both scopes the DB query (so a
        large category isn't scanned in full on every miss) and is the
        strongest guard against wrongly merging two different products, so
        skipping it for brand-less items is a deliberate trade-off, not an
        oversight.
        """
        if not scraped.brand:
            return None

        candidate_rows = session.execute(
            select(
                self._products.c.id,
                self._products.c.name,
                self._products.c.brand,
            ).where(
                self._products.c.category_id == category_id,
                self._products.c.brand == scraped.brand,
            )
        ).all()
        candidates = [
            CandidateProduct(id=r.id, title=r.name, brand=r.brand)
            for r in candidate_rows
        ]
        return find_matching_product(scraped.title, scraped.brand, candidates)

    def _upsert_price(
        self,
        session: Session,
        scraped: ScrapedProduct,
        product_id: int,
        store_id: int,
        currency_id: int,
        now: datetime,
    ) -> int:
        stock_status = "in_stock" if scraped.in_stock else "out_of_stock"

        existing = session.execute(
            select(
                self._product_prices.c.id,
                self._product_prices.c.price,
            )
            .where(self._product_prices.c.product_id == product_id)
            .where(self._product_prices.c.store_id == store_id)
        ).first()

        if existing is None:
            result = session.execute(
                insert(self._product_prices).values(
                    product_id=product_id,
                    store_id=store_id,
                    currency_id=currency_id,
                    price=scraped.price,
                    original_price=scraped.original_price,
                    product_url=scraped.product_url,
                    description=scraped.description,
                    stock_status=stock_status,
                    condition="new",
                    is_available=scraped.in_stock,
                    last_checked_at=now,
                    created_at=now,
                    updated_at=now,
                )
            )
            return int(result.lastrowid)

        price_record_id, old_price = int(existing[0]), float(existing[1])
        session.execute(
            update(self._product_prices)
            .where(self._product_prices.c.id == price_record_id)
            .values(
                price=scraped.price,
                original_price=scraped.original_price,
                product_url=scraped.product_url,
                description=scraped.description,
                stock_status=stock_status,
                is_available=scraped.in_stock,
                last_checked_at=now,
                updated_at=now,
            )
        )

        if old_price != scraped.price:
            self._insert_price_history(
                session, price_record_id, old_price, scraped, now
            )

        return price_record_id

    def _get_cf_session(self, domain: str) -> tuple[dict[str, str], str] | None:
        """Obtain Cloudflare bypass cookies for a domain via FlareSolverr (cached)."""
        if domain in self._cf_sessions:
            return self._cf_sessions[domain]

        flaresolverr_url = os.getenv("FLARESOLVERR_URL", "")
        if not flaresolverr_url:
            return None

        try:
            resp = httpx.post(
                flaresolverr_url,
                json={"cmd": "request.get", "url": f"https://{domain}/", "maxTimeout": 60000},
                timeout=70,
            )
            if resp.status_code == 200:
                data = resp.json()
                if data.get("status") == "ok":
                    solution = data.get("solution", {})
                    cookies = {c["name"]: c["value"] for c in solution.get("cookies", [])}
                    user_agent = solution.get("userAgent", "")
                    session: tuple[dict[str, str], str] = (cookies, user_agent)
                    self._cf_sessions[domain] = session
                    return session
        except Exception as exc:
            logger.debug("FlareSolverr failed for %s: %s", domain, exc)
        return None

    def _load_failed_cache(self) -> dict[str, datetime]:
        try:
            if _FAILED_CACHE_PATH.exists():
                cutoff = datetime.now(timezone.utc) - _FAILED_CACHE_TTL
                data = json.loads(_FAILED_CACHE_PATH.read_text())
                return {
                    url: datetime.fromisoformat(ts)
                    for url, ts in data.items()
                    if datetime.fromisoformat(ts) > cutoff
                }
        except Exception:
            pass
        return {}

    def _is_failed_cached(self, url: str) -> bool:
        ts = self._failed_url_cache.get(url)
        if ts is None:
            return False
        if datetime.now(timezone.utc) - ts >= _FAILED_CACHE_TTL:
            del self._failed_url_cache[url]
            return False
        return True

    def _mark_failed(self, url: str) -> None:
        self._failed_url_cache[url] = datetime.now(timezone.utc)
        try:
            data = {u: dt.isoformat() for u, dt in self._failed_url_cache.items()}
            _FAILED_CACHE_PATH.write_text(json.dumps(data))
        except Exception as exc:
            logger.debug("Could not save failed image cache: %s", exc)

    def _download_image(self, image_url: str) -> str | None:
        """Download image to shared volume. Returns local URL path or None on failure.

        Already-downloaded images are served from the local cache (md5-named file).
        URLs that failed all download tiers are skipped for 24 h before retrying.
        """
        try:
            _IMAGE_STORAGE_PATH.mkdir(parents=True, exist_ok=True)
            ext = image_url.rsplit(".", 1)[-1].split("?")[0][:4].lower()
            if ext not in _IMAGE_EXTENSIONS:
                ext = "jpg"
            filename = hashlib.md5(image_url.encode()).hexdigest() + "." + ext
            local_path = _IMAGE_STORAGE_PATH / filename
            if local_path.exists():
                return f"{_IMAGE_URL_PREFIX}/{filename}"
        except Exception as exc:
            logger.debug("Failed to resolve image path for %s: %s", image_url, exc)
            return None

        if self._is_failed_cached(image_url):
            return None

        result = self._fetch_image(image_url, local_path, filename)
        if result is None:
            self._mark_failed(image_url)
        return result

    def _fetch_image(self, image_url: str, local_path: Path, filename: str) -> str | None:
        """Three-tier download attempt. Returns local URL path or None.

          1. Plain httpx  — fast, works for most sites
          2. curl-cffi    — bypasses TLS-fingerprint checks (e.g. basic Cloudflare)
          3. FlareSolverr — solves JS challenges; cookies are reused for the domain
        """
        try:
            # Tier 1: plain httpx
            response = httpx.get(
                image_url,
                timeout=10,
                headers={"User-Agent": "Mozilla/5.0 (compatible; PriceBot/1.0)"},
                follow_redirects=True,
            )
            if response.status_code == 200:
                local_path.write_bytes(response.content)
                return f"{_IMAGE_URL_PREFIX}/{filename}"

            if response.status_code != 403:
                return None

            # Tier 2: curl-cffi (Chrome TLS fingerprint — bypasses basic WAF checks)
            from curl_cffi import requests as cffi_requests

            cf_response = cffi_requests.get(image_url, impersonate="chrome131", timeout=10)
            if cf_response.status_code == 200:
                local_path.write_bytes(cf_response.content)
                return f"{_IMAGE_URL_PREFIX}/{filename}"

            if cf_response.status_code != 403:
                return None

            # Tier 3: FlareSolverr (full JS challenge — Cloudflare Managed Challenge)
            from urllib.parse import urlparse

            domain = urlparse(image_url).netloc
            cf_session = self._get_cf_session(domain)
            if cf_session:
                cookies, user_agent = cf_session
                retry = httpx.get(
                    image_url,
                    timeout=10,
                    headers={"User-Agent": user_agent},
                    cookies=cookies,
                    follow_redirects=True,
                )
                if retry.status_code == 200:
                    local_path.write_bytes(retry.content)
                    return f"{_IMAGE_URL_PREFIX}/{filename}"
        except Exception as exc:
            logger.debug("Failed to download image %s: %s", image_url, exc)
        return None

    def _upsert_image(
        self, session: Session, product_id: int, image_url: str, now: datetime
    ) -> None:
        existing = session.execute(
            select(self._product_images.c.id, self._product_images.c.url)
            .where(self._product_images.c.product_id == product_id)
            .where(self._product_images.c.is_primary == True)  # noqa: E712
        ).first()

        if existing is None:
            session.execute(
                insert(self._product_images).values(
                    product_id=product_id,
                    url=image_url,
                    sort_order=0,
                    is_primary=True,
                    created_at=now,
                    updated_at=now,
                )
            )
        else:
            existing_id, existing_url = existing
            # Never overwrite a locally-downloaded image with a remote URL from
            # a different store's scrape — the local copy is the verified winner.
            if existing_url.startswith(_IMAGE_URL_PREFIX):
                return
            session.execute(
                update(self._product_images)
                .where(self._product_images.c.id == existing_id)
                .values(url=image_url, updated_at=now)
            )

    def _insert_price_history(
        self,
        session: Session,
        product_price_id: int,
        old_price: float,
        scraped: ScrapedProduct,
        now: datetime,
    ) -> None:
        if self._price_histories is None:
            return
        stock_status = "in_stock" if scraped.in_stock else "out_of_stock"
        try:
            session.execute(
                insert(self._price_histories).values(
                    product_price_id=product_price_id,
                    price=scraped.price,
                    original_price=scraped.original_price,
                    stock_status=stock_status,
                    recorded_at=now,
                )
            )
            logger.debug(
                "Price change recorded for product_price %d: %.2f → %.2f",
                product_price_id,
                old_price,
                scraped.price,
            )
        except Exception as exc:
            logger.debug("Could not insert price history: %s", exc)


def _now() -> datetime:
    return datetime.now(timezone.utc).replace(tzinfo=None)
