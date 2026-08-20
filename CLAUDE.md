# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What This Project Is

An Albanian e-commerce price comparison platform. It scrapes products from Albanian online stores, stores them in MySQL, indexes them in Meilisearch, and serves them via a Laravel API to a Next.js frontend.

## Running the Stack

Everything runs in Docker. All development commands go through containers.

```bash
# Start all services
docker-compose up -d

# Stop
docker-compose down
```

Services and their ports:
- Frontend (Next.js dev): `localhost:3000`
- Backend (Laravel/FrankenPHP): `localhost:8004` → internal `backend:8000`
- MySQL: `localhost:13306` (user/password, db: price_comparison)
- Meilisearch: `localhost:7700` (key: `masterKeymasterKey`)
- Redis: `localhost:6379`

## Backend Commands (Laravel)

All run inside the container:

```bash
docker exec price-comparison-backend php artisan migrate
docker exec price-comparison-backend php artisan test --compact
docker exec price-comparison-backend php artisan test --compact --filter=TestName
docker exec price-comparison-backend composer analyse        # PHPStan
docker exec price-comparison-backend vendor/bin/pint --dirty # format changed files
```

A pre-commit hook runs PHPStan automatically. After running Pint, PHPStan must still pass.

The admin panel (Filament) is at `/admin`.

## Frontend Commands (Next.js)

The frontend container runs `next dev` with hot reload — file edits are reflected immediately.

```bash
# Run inside the container or locally with node_modules present
cd frontend
npm run lint
npm run check-ts        # TypeScript check without building
npm run generate:api    # Regenerate src/api/generated/ from backend OpenAPI spec
                        # Requires the backend container to be running
```

**Turbopack + Windows bind mount gotcha**: Turbopack's inotify-based file watcher does not receive events from the Windows filesystem via the Docker bind mount. Two consequences:

1. **New `page.tsx` files are not detected** after the server starts. Creating a new route file on Windows won't register the route. Fix: create a throwaway file inside the container to trigger a re-scan, then delete it.
   ```bash
   docker exec price-comparison-frontend sh -c 'echo x > /app/app/_trigger.ts && rm /app/app/_trigger.ts'
   ```
2. **Component edits may not hot-reload**. If HMR isn't firing, touch the file from inside the container:
   ```bash
   docker exec price-comparison-frontend sh -c 'touch /app/components/products/product-price-comparison.tsx'
   ```

**`.next` anonymous volume persists stale routes across restarts**: `docker restart` keeps the anonymous volume, so stale compiled route manifests survive. After any structural change (new routes, deleted routes), recreate cleanly:
```bash
# Clear the build cache then restart (volume is mounted so rm -rf won't work directly)
docker stop price-comparison-frontend && docker rm price-comparison-frontend
docker-compose up -d frontend
```
Or from inside a running container before restarting:
```bash
docker exec price-comparison-frontend find /app/.next -mindepth 1 -delete 2>/dev/null; docker restart price-comparison-frontend
```

## Scraper Commands (Python)

The scraper container mounts `./scraper:/app` so file changes are live. Restart the container only when `entrypoint.sh` changes.

```bash
# Run a single domain for a category (dry-run: no DB writes)
docker exec price-comparison-scraper python3 main.py --domain neptun.al --category telefona --dry-run

# Run all configured sites for a category
docker exec price-comparison-scraper python3 main.py --all --category telefona

# Run tests
docker exec price-comparison-scraper pytest tests/

# Run a single test file
docker exec price-comparison-scraper pytest tests/test_neptun_al.py -v
```

After scraping, re-index Meilisearch (memory_limit=1G is required — 512M causes OOM with 60k+ products):
```bash
docker exec price-comparison-backend php -d memory_limit=1G artisan scout:import "App\Models\Product" --chunk=100
```

## Architecture

### Data Flow

```
scraper/ → MySQL → Laravel API → Next.js frontend
                ↓
          Meilisearch (full-text search index)
```

The scraper writes directly to MySQL using SQLAlchemy (not through the Laravel API). After each scrape cycle, it calls `POST /api/internal/reindex` (authenticated with `X-Scraper-Secret` header) to trigger Meilisearch re-import in the background.

### Backend (Laravel 12)

- **FrankenPHP + Octane** for the server (not php-fpm)
- **Laravel Scout + Meilisearch** for product search — `Product` model uses the `Searchable` trait
- **Filament v5** admin panel at `/admin` with resources for Products, Categories, Stores, Users, Roles
- **Spatie Laravel Permission** for role-based access control
- **Scramble** auto-generates the OpenAPI spec consumed by the frontend's `generate:api` script
- **Sanctum** for SPA authentication (cookie-based CSRF, not token-based)

API is versioned under `routes/api.php`. All public product/category endpoints are unauthenticated. Watchlist and price alerts require Sanctum auth.

### Frontend (Next.js 16 / React 19)

- **`src/api/generated/`** — auto-generated TypeScript API client from the backend's OpenAPI spec. Never edit these files manually; run `npm run generate:api` to regenerate.
- **`src/api/client.ts`** — configures the generated API classes. SSR calls use `API_URL_INTERNAL` (Docker internal network), browser calls use `NEXT_PUBLIC_API_URL`.
- **`lib/hooks/`** — TanStack Query hooks wrapping the generated API clients.
- **`lib/api.ts`** — raw axios instance (used for auth flows alongside the generated client).
- App Router is used. All pages are directly under `app/` (no route groups). The root `app/layout.tsx` renders the shared Header, Footer, and providers for all pages.
- `product_url` (the scraped link to a product on a store's website) lives in the `product_prices` table, not `products`. Always join `product_prices` when you need it.

### Scraper (Python)

- **`config/sites.yaml`** — master config: one entry per store domain with `platform`, `categories`, and per-category slugs/paths.
- **`price_scraper/sites/`** — one scraper class per platform: `WooCommerceScraper`, `ShopifyScraper`, `PrestaShopScraper`, `OpenCartScraper`, `GlobeAlScraper` (generic HTML/CSS), `NeptunAlScraper` (custom CMS using `data-categorydetails` JSON attribute).
- **`price_scraper/sites/registry.py`** — maps domains to scraper classes. Generic platform scrapers create dynamic subclasses with the correct `domain` attribute.
- **`price_scraper/db_injector.py`** — upserts products by slug into MySQL. Products are deduplicated by `slugify(title)`. A `product_prices` row is upserted per `(product_id, store_id)` pair. Price history is recorded on each price change.
- **`entrypoint.sh`** — the container's loop: iterates over `CATEGORIES`, runs `main.py --all --category <slug>` for each, then triggers reindex.

#### Adding a New Store

1. Add the domain entry to `config/sites.yaml` with the correct `platform` and category slugs.
2. If the store needs a custom scraper, create `price_scraper/sites/<domain>.py` subclassing the appropriate base, set `domain = "..."`, and register it in `registry.py`.
3. Verify with `--dry-run` before writing to DB.

#### Neptune.al specifics

neptun.al does not expose a WooCommerce API. `NeptunAlScraper` fetches HTML pages, parses the `data-categorydetails` attribute (HTML-entity-encoded JSON, 20 products/page), and follows `nextPage` links from the JSON-LD structured data.

### Category / Taxonomy

Categories are seeded via migrations (not seeders). Parent categories (e.g. `elektronike`, `bukuria`) have subcategories with slugs that map directly to scraper YAML keys. The `entrypoint.sh` `CATEGORIES` variable must include every slug that has sites configured in `sites.yaml`.

### Meilisearch Re-index

Always use `php -d memory_limit=1G` and `--chunk=100` when running `scout:import`. The default memory limit causes OOM with the current product volume (60k+).

Whenever `config/scout.php`'s `searchableAttributes`/`filterableAttributes`/`sortableAttributes` change, run `php artisan scout:sync-index-settings` — Scout only applies `index-settings` from config when it *creates* a new index, not on an existing one. Without this step, a config change (e.g. adding a new searchable field) silently has no effect on the live index until someone happens to delete and recreate it.

### AI Copywriting & Clean Titles

Product descriptions and canonical clean titles (containing only product type/brand/model) are generated behind the `ProductCopywriter` contract (`app/Contracts/ProductCopywriter.php`), with the prompt/schema shared via the `BuildsCopywriterPrompt` trait so both providers ask for identical output. `COPYWRITER_DRIVER` (`anthropic` or `gemini`, default `anthropic`) picks which implementation `AppServiceProvider` binds — `ProductCopywriterService` (Claude Haiku) or `GeminiCopywriterService` (`GEMINI_MODEL`, default `gemini-flash-latest`):

```bash
# Generate AI descriptions & clean titles for a batch
docker exec price-comparison-backend php artisan products:generate-descriptions --limit=100

# Run for a specific category
docker exec price-comparison-backend php artisan products:generate-descriptions --category=telefona --limit=50

# Run for all products without an AI description
docker exec price-comparison-backend php artisan products:generate-descriptions --all

# Force re-generation
docker exec price-comparison-backend php artisan products:generate-descriptions --force --limit=100

# Split work across N concurrent instances (e.g. one per provider/key)
docker exec price-comparison-backend php artisan products:generate-descriptions --all --shard=0/4
```

`entrypoint.sh` also calls `POST /api/internal/generate-descriptions` each scrape cycle (after translation, before the reindex trigger) to generate copy for that cycle's new products; `DESCRIBE_LIMIT` caps how many per cycle (default 100). The call is backgrounded on the backend side since generation is real API cost/time per product, so a cycle's own reindex won't include what it just triggered — those products get indexed on the following cycle instead.

### Internationalization (Albanian / English)

Albanian is the canonical language; English is a translation layer on top of it. Both halves fall back to Albanian, so an untranslated row or a missing cookie degrades gracefully rather than breaking.

**Interface copy** uses `next-intl` with the locale in a cookie (`NEXT_LOCALE`) rather than a URL segment — there is no `[locale]` route segment. Strings live in `frontend/messages/{sq,en}.json`; `frontend/src/i18n/config.ts` holds the locale list and cookie name. The toggle is `components/ui/language-toggle.tsx`; it clears the React Query cache on switch, since query keys don't include the locale.

**Catalog content** (product names, category names, descriptions) lives in `_en` sibling columns on `products`, `categories` and `stores`. The frontend's API client forwards the cookie as an `X-Locale` header; `SetLocale` middleware sets the app locale, and the model accessors (`display_name`, `short_description`, `Category::display_name`) return the English column when present.

Translation is generated via the Anthropic API (`TranslationService`, Haiku, batched 40 names/call — needs credit on the account):

```bash
# Small and cheap: categories + store descriptions. Run after adding a category.
docker exec price-comparison-backend php artisan taxonomy:translate

# Products: bounded batch, or --all for the full ~76k catalog (real API spend)
docker exec price-comparison-backend php artisan products:translate --limit=500
docker exec price-comparison-backend php artisan products:translate --all
docker exec price-comparison-backend php artisan products:translate --all --descriptions
```

`entrypoint.sh` calls `POST /api/internal/translate` each scrape cycle (before the reindex, so new English names land in the same Meilisearch document) to translate that cycle's new products; `TRANSLATE_LIMIT` caps how many per cycle. Both `name` and `name_en` are indexed as searchable attributes, so a query in either language finds the same product.

## Key Conventions

- **Backend**: Use `Model::query()` not `DB::`. Avoid `env()` outside config files.
- **Backend**: Form Request classes for all validation. Eloquent Resources for all API responses.
- **Frontend**: All API calls go through the generated client in `src/api/client.ts`, not raw axios (except auth).
- **Scraper**: `ScrapedProduct.price` is always in ALL (Albanian Lek) as a float. The `_parse_price()` function in `models.py` handles European/US numeric formats.
- **Scraper**: Category slug in YAML = the DB `categories.slug` value. The `category_slug` / `collection_handle` / `category_path` sub-key is the store-specific identifier.
