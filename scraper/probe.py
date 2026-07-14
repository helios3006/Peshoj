"""Detect platform and find working API/scrape approach for a store."""
import asyncio, httpx, sys, json
from bs4 import BeautifulSoup

HEADERS = {"User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"}

async def probe(domain):
    base = f"https://{domain}"
    async with httpx.AsyncClient(follow_redirects=True, timeout=15, headers=HEADERS) as c:
        # 1. WooCommerce Store API
        r = await c.get(f"{base}/wp-json/wc/store/v1/products", params={"per_page": 3})
        print(f"WC Store API:  {r.status_code}  ({len(r.content)}b)")
        if r.status_code == 200:
            items = r.json()
            if isinstance(items, list) and items:
                print(f"  -> {len(items)} products, e.g.: {items[0].get('name','?')[:60]}")
            return

        # 2. Shopify products.json
        r = await c.get(f"{base}/products.json", params={"limit": 3})
        print(f"Shopify:       {r.status_code}  ({len(r.content)}b)")
        if r.status_code == 200:
            items = r.json().get("products", [])
            if items:
                print(f"  -> {len(items)} products, e.g.: {items[0].get('title','?')[:60]}")
            return

        # 3. HTML product page
        for path in ["/products", "/shop", "/store", "/category/smartphones", "/smartphone"]:
            r = await c.get(f"{base}{path}")
            if r.status_code == 200:
                soup = BeautifulSoup(r.text, "html.parser")
                for sel in ["div.product-item","div.product-card","li.product",
                            "article.product",".product-grid-item",".item.product"]:
                    items = soup.select(sel)
                    if items:
                        print(f"HTML {path} '{sel}': {len(items)} items")
                        return
                print(f"HTML {path}: 200 but no known product selector found")
                # Show body classes to understand structure
                body = soup.find("body")
                if body:
                    print(f"  body class: {body.get('class','?')}")
                return

asyncio.run(probe(sys.argv[1]))
