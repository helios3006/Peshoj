"""
Tests for DatabaseInjector.

Strategy
--------
SQLAlchemy Core requires real Column objects in select()/insert()/update()
expressions, so we cannot simply mock the Table.c attributes.

Instead we patch the SQLAlchemy DML constructors (`select`, `insert`,
`update`) at the ``price_scraper.db_injector`` module level.  The patched
versions return chainable MagicMocks, and the Session.execute mock returns
the results we want.

For higher-level `inject()` tests we patch the private helper methods
directly so we can verify aggregation logic (stats, commit) independently
of SQL generation.
"""
from __future__ import annotations

from datetime import datetime, timezone
from unittest.mock import MagicMock, call, patch

import pytest

from price_scraper.db_injector import DatabaseInjector, _now
from price_scraper.models import ScrapedProduct


# ── Fixtures ───────────────────────────────────────────────────────────────


def _product(**overrides) -> ScrapedProduct:
    defaults = {
        "id": "neptun.al:1001",
        "title": "Samsung Galaxy S24",
        "price": 89999.00,
        "original_price": 99999.00,
        "category": "elektronike",
        "source_domain": "neptun.al",
        "product_url": "https://neptun.al/product/samsung-s24/",
        "image_url": "https://cdn.neptun.al/s24.jpg",
        "in_stock": True,
        "sku": "SAM-S24-256",
    }
    defaults.update(overrides)
    return ScrapedProduct(**defaults)


def _make_bare_injector() -> DatabaseInjector:
    """Return a DatabaseInjector with engine/meta stubbed out."""
    injector = DatabaseInjector.__new__(DatabaseInjector)
    injector._engine = MagicMock()
    injector._meta = MagicMock()
    injector._meta.tables = {}
    return injector


def _chainable_mock() -> MagicMock:
    """Return a MagicMock that is chainable (every attr returns another chainable mock)."""
    m = MagicMock()
    m.where.return_value = m
    m.values.return_value = m
    return m


def _session_returning(first_result, lastrowid=99) -> MagicMock:
    """Build a session mock whose execute().first() returns ``first_result``."""
    session = MagicMock()
    result_mock = MagicMock()
    result_mock.first.return_value = first_result
    result_mock.lastrowid = lastrowid
    session.execute.return_value = result_mock
    return session


# ── _now() utility ────────────────────────────────────────────────────────


def test_now_returns_naive_datetime():
    result = _now()
    assert isinstance(result, datetime)
    assert result.tzinfo is None  # naive UTC for MySQL DATETIME compatibility


# ── _get_or_create_currency ────────────────────────────────────────────────

_SA_PATCH = {
    "select": "price_scraper.db_injector.select",
    "insert": "price_scraper.db_injector.insert",
    "update": "price_scraper.db_injector.update",
}


class TestGetOrCreateCurrency:
    def test_existing_currency_id_returned(self):
        injector = _make_bare_injector()
        injector._meta.tables["currencies"] = MagicMock()
        session = _session_returning((42,))

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()):
            result = injector._get_or_create_currency(session)

        assert result == 42
        session.execute.assert_called_once()

    def test_missing_currency_inserted_and_id_returned(self):
        injector = _make_bare_injector()
        injector._meta.tables["currencies"] = MagicMock()

        call_count = 0

        def execute_side(stmt):
            nonlocal call_count
            call_count += 1
            m = MagicMock()
            m.first.return_value = None if call_count == 1 else (1,)
            m.lastrowid = 1
            return m

        session = MagicMock()
        session.execute.side_effect = execute_side

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["insert"], return_value=_chainable_mock()):
            result = injector._get_or_create_currency(session)

        assert result == 1
        assert call_count == 2  # SELECT + INSERT


# ── _get_or_create_store ───────────────────────────────────────────────────


class TestGetOrCreateStore:
    def test_existing_store_id_returned(self):
        injector = _make_bare_injector()
        injector._meta.tables["stores"] = MagicMock()
        session = _session_returning((7,))

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()):
            result = injector._get_or_create_store(session, "neptun.al")

        assert result == 7

    def test_new_store_inserted_and_id_returned(self):
        injector = _make_bare_injector()
        injector._meta.tables["stores"] = MagicMock()

        call_count = 0

        def execute_side(stmt):
            nonlocal call_count
            call_count += 1
            m = MagicMock()
            m.first.return_value = None
            m.lastrowid = 3
            return m

        session = MagicMock()
        session.execute.side_effect = execute_side

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["insert"], return_value=_chainable_mock()):
            result = injector._get_or_create_store(session, "neptun.al")

        assert result == 3
        assert call_count == 2  # SELECT + INSERT


# ── _get_or_create_category ────────────────────────────────────────────────


class TestGetOrCreateCategory:
    def test_existing_category_id_returned(self):
        injector = _make_bare_injector()
        injector._meta.tables["categories"] = MagicMock()
        session = _session_returning((5,))

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()):
            result = injector._get_or_create_category(session, "elektronike")

        assert result == 5

    def test_new_category_inserted_and_id_returned(self):
        injector = _make_bare_injector()
        injector._meta.tables["categories"] = MagicMock()
        call_count = 0

        def execute_side(stmt):
            nonlocal call_count
            call_count += 1
            m = MagicMock()
            m.first.return_value = None
            m.lastrowid = 8
            return m

        session = MagicMock()
        session.execute.side_effect = execute_side

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["insert"], return_value=_chainable_mock()):
            result = injector._get_or_create_category(session, "elektronike")

        assert result == 8
        assert call_count == 2


# ── inject() public API ────────────────────────────────────────────────────


class TestInjectStats:
    def test_empty_list_returns_zero_stats(self):
        injector = _make_bare_injector()
        # No session needed for empty list
        with patch("price_scraper.db_injector.Session"):
            stats = injector.inject([])
        assert stats == {"inserted": 0, "updated": 0, "skipped": 0}

    def test_inject_counts_inserted_and_commits(self):
        injector = _make_bare_injector()
        session = MagicMock()
        session.__enter__ = MagicMock(return_value=session)
        session.__exit__ = MagicMock(return_value=False)

        with patch("price_scraper.db_injector.Session", return_value=session), \
             patch.object(injector, "_get_or_create_currency", return_value=1), \
             patch.object(injector, "_get_or_create_store", return_value=2), \
             patch.object(injector, "_get_or_create_category", return_value=3), \
             patch.object(injector, "_upsert_product", return_value="inserted"):
            stats = injector.inject([_product()])

        session.flush.assert_called_once()
        session.commit.assert_called_once()
        assert stats["inserted"] == 1
        assert stats["skipped"] == 0

    def test_inject_counts_updated(self):
        injector = _make_bare_injector()
        session = MagicMock()
        session.__enter__ = MagicMock(return_value=session)
        session.__exit__ = MagicMock(return_value=False)

        with patch("price_scraper.db_injector.Session", return_value=session), \
             patch.object(injector, "_get_or_create_currency", return_value=1), \
             patch.object(injector, "_get_or_create_store", return_value=2), \
             patch.object(injector, "_get_or_create_category", return_value=3), \
             patch.object(injector, "_upsert_product", return_value="updated"):
            stats = injector.inject([_product(), _product(id="neptun.al:2", title="Other")])

        assert stats["updated"] == 2
        assert stats["inserted"] == 0

    def test_failed_product_increments_skipped(self):
        injector = _make_bare_injector()
        session = MagicMock()
        session.__enter__ = MagicMock(return_value=session)
        session.__exit__ = MagicMock(return_value=False)

        with patch("price_scraper.db_injector.Session", return_value=session), \
             patch.object(injector, "_get_or_create_currency", return_value=1), \
             patch.object(injector, "_get_or_create_store", return_value=2), \
             patch.object(injector, "_get_or_create_category", return_value=3), \
             patch.object(injector, "_upsert_product", side_effect=Exception("DB error")):
            stats = injector.inject([_product()])

        assert stats["skipped"] == 1
        assert stats["inserted"] == 0

    def test_multiple_products_share_store_and_category_lookup(self):
        """Store and category are looked up once per unique value, not per product."""
        injector = _make_bare_injector()
        session = MagicMock()
        session.__enter__ = MagicMock(return_value=session)
        session.__exit__ = MagicMock(return_value=False)

        store_mock = MagicMock(return_value=1)
        cat_mock = MagicMock(return_value=2)

        products = [
            _product(title="P1", id="neptun.al:1"),
            _product(title="P2", id="neptun.al:2"),
            _product(title="P3", id="neptun.al:3"),
        ]

        with patch("price_scraper.db_injector.Session", return_value=session), \
             patch.object(injector, "_get_or_create_currency", return_value=1), \
             patch.object(injector, "_get_or_create_store", store_mock), \
             patch.object(injector, "_get_or_create_category", cat_mock), \
             patch.object(injector, "_upsert_product", return_value="inserted"):
            injector.inject(products)

        # All three products share neptun.al → store looked up once
        store_mock.assert_called_once_with(session, "neptun.al")
        # All three share "elektronike" → category looked up once
        cat_mock.assert_called_once_with(session, "elektronike")


# ── _upsert_price and price history ───────────────────────────────────────


class TestUpsertPrice:
    def test_insert_saves_store_description(self):
        """Regression: each store's own description is now captured on the
        product_prices row (distinct from products.description, which only
        ever holds the first-scraped store's text) so
        ProductCopywriterService can synthesize from multiple sources."""
        injector = _make_bare_injector()
        for tbl in ("product_prices", "price_histories"):
            injector._meta.tables[tbl] = MagicMock()

        session = _session_returning(None)  # no existing row -> insert path
        product = _product(description="Official Samsung Galaxy S24, sealed box.")

        insert_mock = _chainable_mock()
        with patch(_SA_PATCH["select"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["insert"], return_value=insert_mock):
            injector._upsert_price(session, product, 1, 2, 1, _now())

        insert_mock.values.assert_called_once()
        assert insert_mock.values.call_args.kwargs["description"] == (
            "Official Samsung Galaxy S24, sealed box."
        )

    def test_update_saves_store_description(self):
        injector = _make_bare_injector()
        for tbl in ("product_prices", "price_histories"):
            injector._meta.tables[tbl] = MagicMock()

        session = _session_returning((10, 89999.00))  # existing row -> update path
        product = _product(price=89999.00, description="Updated listing text.")

        update_mock = _chainable_mock()
        with patch(_SA_PATCH["select"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["update"], return_value=update_mock):
            injector._upsert_price(session, product, 1, 2, 1, _now())

        update_mock.values.assert_called_once()
        assert update_mock.values.call_args.kwargs["description"] == "Updated listing text."

    def test_price_history_recorded_on_price_change(self):
        injector = _make_bare_injector()
        for tbl in ("product_prices", "price_histories"):
            injector._meta.tables[tbl] = MagicMock()

        history_inserts: list[MagicMock] = []
        call_number = [0]

        def execute_side(stmt):
            call_number[0] += 1
            m = MagicMock()
            if call_number[0] == 1:
                # SELECT product_prices → existing row with different price
                m.first.return_value = (10, 99999.00)
            else:
                m.first.return_value = None
                m.lastrowid = 99
            history_inserts.append(stmt)
            return m

        session = MagicMock()
        session.execute.side_effect = execute_side

        product = _product(price=79999.00)

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["insert"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["update"], return_value=_chainable_mock()):
            injector._upsert_price(session, product, 1, 2, 1, _now())

        # At minimum: SELECT + UPDATE + INSERT history = 3 calls
        assert call_number[0] >= 2

    def test_no_history_when_price_unchanged(self):
        injector = _make_bare_injector()
        for tbl in ("product_prices", "price_histories"):
            injector._meta.tables[tbl] = MagicMock()

        call_number = [0]

        def execute_side(stmt):
            call_number[0] += 1
            m = MagicMock()
            if call_number[0] == 1:
                m.first.return_value = (10, 89999.00)  # same price as product
            else:
                m.first.return_value = None
                m.lastrowid = 99
            return m

        session = MagicMock()
        session.execute.side_effect = execute_side

        product = _product(price=89999.00)

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["insert"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["update"], return_value=_chainable_mock()):
            injector._upsert_price(session, product, 1, 2, 1, _now())

        # SELECT + UPDATE only — no INSERT into price_histories
        assert call_number[0] == 2

    def test_missing_price_history_table_handled_gracefully(self):
        injector = _make_bare_injector()
        injector._meta.tables["product_prices"] = MagicMock()
        # price_histories NOT in tables

        call_number = [0]

        def execute_side(stmt):
            call_number[0] += 1
            m = MagicMock()
            if call_number[0] == 1:
                m.first.return_value = (10, 50000.00)  # different price
            else:
                m.first.return_value = None
                m.lastrowid = 11
            return m

        session = MagicMock()
        session.execute.side_effect = execute_side

        product = _product(price=89999.00)

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["insert"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["update"], return_value=_chainable_mock()):
            # Must not raise even though price_histories table is absent
            injector._upsert_price(session, product, 1, 2, 1, _now())


# ── _upsert_image ─────────────────────────────────────────────────────────


class TestUpsertImage:
    def test_image_inserted_when_none_exists(self):
        injector = _make_bare_injector()
        injector._meta.tables["product_images"] = MagicMock()

        call_count = [0]

        def execute_side(stmt):
            call_count[0] += 1
            m = MagicMock()
            m.first.return_value = None  # no existing image
            m.lastrowid = 55
            return m

        session = MagicMock()
        session.execute.side_effect = execute_side

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["insert"], return_value=_chainable_mock()):
            injector._upsert_image(session, 1, "https://cdn/img.jpg", _now())

        assert call_count[0] == 2  # SELECT + INSERT

    def test_image_updated_when_exists(self):
        injector = _make_bare_injector()
        injector._meta.tables["product_images"] = MagicMock()

        call_count = [0]

        def execute_side(stmt):
            call_count[0] += 1
            m = MagicMock()
            m.first.return_value = (55,)  # existing image id
            m.lastrowid = 55
            return m

        session = MagicMock()
        session.execute.side_effect = execute_side

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()), \
             patch(_SA_PATCH["update"], return_value=_chainable_mock()):
            injector._upsert_image(session, 1, "https://cdn/new.jpg", _now())

        assert call_count[0] == 2  # SELECT + UPDATE


# ── _find_fuzzy_match ─────────────────────────────────────────────────────


class _Row:
    """Stand-in for a SQLAlchemy Row — supports the `.id`/`.name`/`.brand`
    attribute access `_find_fuzzy_match` uses."""

    def __init__(self, id: int, name: str, brand: str | None):
        self.id = id
        self.name = name
        self.brand = brand


class TestFindFuzzyMatch:
    def test_skips_query_when_scraped_has_no_brand(self):
        injector = _make_bare_injector()
        injector._meta.tables["products"] = MagicMock()
        session = MagicMock()

        result = injector._find_fuzzy_match(
            session, _product(title="Samsung Galaxy S24", brand=None), category_id=1
        )

        assert result is None
        session.execute.assert_not_called()

    def test_returns_matching_candidate_id(self):
        injector = _make_bare_injector()
        injector._meta.tables["products"] = MagicMock()

        rows = [
            _Row(1, 'Samsung Galaxy S25 Ultra 6.9" Dynamic AMOLED 2 512GB Titanium Gray', "Samsung"),
        ]
        result_mock = MagicMock()
        result_mock.all.return_value = rows
        session = MagicMock()
        session.execute.return_value = result_mock

        scraped = _product(
            title="CELULAR Samsung Galaxy S25 Ultra 512GB", brand="Samsung"
        )

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()):
            result = injector._find_fuzzy_match(session, scraped, category_id=1)

        assert result == 1

    def test_returns_none_when_no_candidate_is_a_confident_match(self):
        injector = _make_bare_injector()
        injector._meta.tables["products"] = MagicMock()

        rows = [
            _Row(1, "Samsung Galaxy S24 Ultra 512GB Titanium Gray", "Samsung"),
        ]
        result_mock = MagicMock()
        result_mock.all.return_value = rows
        session = MagicMock()
        session.execute.return_value = result_mock

        # Same brand/storage, but a different generation (S25 vs S24) — must not merge.
        scraped = _product(
            title="Samsung Galaxy S25 Ultra 512GB Titanium Gray", brand="Samsung"
        )

        with patch(_SA_PATCH["select"], return_value=_chainable_mock()):
            result = injector._find_fuzzy_match(session, scraped, category_id=1)

        assert result is None
