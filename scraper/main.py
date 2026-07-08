"""
CLI entry point for the price-comparison scraper.

Usage examples
--------------
Scrape a single domain:
    python main.py --domain neptun.al --category elektronike

Scrape all configured sites for a category:
    python main.py --category elektroshtepiake --all

Dry run (validate pipeline, skip DB write):
    python main.py --domain globe.al --category elektronike --dry-run

Limit pages (useful for smoke-testing a new scraper):
    python main.py --domain neptun.al --category elektronike --max-pages 2
"""
from __future__ import annotations

import asyncio
import logging
import sys
from datetime import datetime, timezone
from pathlib import Path

import click
import yaml
from dotenv import load_dotenv
from rich.console import Console
from rich.table import Table

load_dotenv(Path(__file__).parent / ".env")

from price_scraper.db_injector import DatabaseInjector
from price_scraper.http_client import build_async_client
from price_scraper.proxy_manager import ProxyManager
from price_scraper.sites.registry import build_scraper

console = Console()
logging.basicConfig(
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
    datefmt="%H:%M:%S",
    level=logging.INFO,
)


def _apply_category_guard(
    products: list,
    cat_cfg: dict,
    *,
    domain: str,
    category: str,
) -> list:
    """
    Filter scraped products using optional keyword lists defined in sites.yaml.

    ``exclude_keywords`` — drop any product whose title contains one of these
    strings (case-insensitive substring match).

    ``include_keywords`` — when present, *only* keep products whose title
    contains at least one of these strings (case-insensitive).

    Both lists are optional and independent; a product must pass both checks.
    """
    exclude = [kw.lower() for kw in cat_cfg.get("exclude_keywords", [])]
    include = [kw.lower() for kw in cat_cfg.get("include_keywords", [])]
    if not exclude and not include:
        return products

    kept: list = []
    dropped = 0
    for p in products:
        title = p.title.lower()
        if exclude and any(kw in title for kw in exclude):
            dropped += 1
            continue
        if include and not any(kw in title for kw in include):
            dropped += 1
            continue
        kept.append(p)

    if dropped:
        logging.getLogger(__name__).info(
            "Category guard: dropped %d/%d products from %s/%s",
            dropped, len(products), domain, category,
        )
    return kept


def _load_config(config_path: str) -> dict:
    path = Path(config_path)
    if not path.exists():
        console.print(f"[red]Config file not found: {config_path}[/red]")
        sys.exit(1)
    with path.open(encoding="utf-8") as f:
        return yaml.safe_load(f)


@click.command()
@click.option(
    "--domain",
    "domains",
    multiple=True,
    help="Domain to scrape (repeatable). Omit with --all to scrape every site.",
)
@click.option(
    "--all",
    "scrape_all",
    is_flag=True,
    default=False,
    help="Scrape all domains listed in the config file.",
)
@click.option(
    "--category",
    required=True,
    help="Category slug to scrape (e.g. elektronike, elektroshtepiake).",
)
@click.option(
    "--config",
    "config_path",
    default=str(Path(__file__).parent / "config" / "sites.yaml"),
    show_default=True,
    help="Path to sites.yaml",
)
@click.option(
    "--max-pages",
    default=50,
    show_default=True,
    help="Maximum catalogue pages to fetch per domain.",
)
@click.option(
    "--dry-run",
    is_flag=True,
    default=False,
    help="Validate and print products without writing to the database.",
)
@click.option(
    "--concurrency",
    default=3,
    show_default=True,
    help="Number of domains to scrape concurrently.",
)
def cli(
    domains: tuple[str, ...],
    scrape_all: bool,
    category: str,
    config_path: str,
    max_pages: int,
    dry_run: bool,
    concurrency: int,
) -> None:
    """Albanian e-commerce price scraper."""
    asyncio.run(
        _run(domains, scrape_all, category, config_path, max_pages, dry_run, concurrency)
    )


async def _run(
    domains: tuple[str, ...],
    scrape_all: bool,
    category: str,
    config_path: str,
    max_pages: int,
    dry_run: bool,
    concurrency: int,
) -> None:
    sites_config = _load_config(config_path)

    if scrape_all:
        target_domains = list(sites_config.keys())
    elif domains:
        target_domains = list(domains)
    else:
        console.print("[red]Specify --domain <domain> or --all[/red]")
        sys.exit(1)

    # Filter to domains that have the requested category configured
    valid_domains = [
        d for d in target_domains
        if d in sites_config and category in (sites_config[d].get("categories") or {})
    ]
    if not valid_domains:
        console.print(
            f"[yellow]No sites configured for category '{category}'.[/yellow]"
        )
        sys.exit(0)

    console.print(
        f"Scraping [bold]{len(valid_domains)}[/bold] domain(s) "
        f"for category [bold]{category}[/bold]"
        + (" [yellow](DRY RUN)[/yellow]" if dry_run else "")
    )

    proxy_manager = ProxyManager.from_env()
    injector = None if dry_run else DatabaseInjector.from_env()

    semaphore = asyncio.Semaphore(concurrency)
    total_stats: dict[str, int] = {"inserted": 0, "updated": 0, "skipped": 0}
    all_products = []

    async def scrape_domain(domain: str) -> None:
        async with semaphore:
            site_cfg = sites_config[domain].copy()
            cat_cfg = site_cfg.get("categories", {}).get(category, {})
            merged_cfg = {**site_cfg, **cat_cfg}

            scrape_start = datetime.now(timezone.utc).replace(tzinfo=None)

            proxies = proxy_manager.active or None
            async with build_async_client(proxies=proxies) as client:
                scraper = build_scraper(domain, category, client, merged_cfg)
                products = await scraper.scrape(max_pages=max_pages)

            products = _apply_category_guard(
                products, cat_cfg, domain=domain, category=category
            )

            all_products.extend(products)
            console.print(
                f"  [green]OK[/green] {domain}: {len(products)} products collected"
            )

            if not dry_run and injector and products:
                stats = injector.inject(products)
                for k, v in stats.items():
                    total_stats[k] += v
                marked = injector.mark_missing_as_unavailable(domain, category, scrape_start)
                if marked:
                    console.print(
                        f"  [yellow]OOS[/yellow] {domain}: {marked} products marked out_of_stock"
                    )

    tasks = [scrape_domain(d) for d in valid_domains]
    await asyncio.gather(*tasks, return_exceptions=True)

    if dry_run:
        _print_sample(all_products)
    else:
        _print_stats(total_stats)


def _print_sample(products: list) -> None:
    if not products:
        console.print("[yellow]No products scraped.[/yellow]")
        return
    table = Table(title=f"Sample (first 10 of {len(products)})")
    table.add_column("ID", style="dim")
    table.add_column("Title")
    table.add_column("Price", justify="right")
    table.add_column("Stock")
    for p in products[:10]:
        table.add_row(
            p.id,
            p.title[:50],
            f"{p.price:,.2f} ALL",
            "[green]yes[/green]" if p.in_stock else "[red]no[/red]",
        )
    console.print(table)


def _print_stats(stats: dict) -> None:
    console.print(
        f"\nDB write complete — "
        f"inserted: [green]{stats['inserted']}[/green]  "
        f"updated: [cyan]{stats['updated']}[/cyan]  "
        f"skipped: [yellow]{stats['skipped']}[/yellow]"
    )


if __name__ == "__main__":
    cli()
