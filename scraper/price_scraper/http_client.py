"""
Async HTTP client factory with User-Agent rotation and proxy support.

Usage
-----
    async with build_async_client(proxies=proxy_manager.active) as client:
        response = await client.get("https://example.al/products")
"""
from __future__ import annotations

import logging
import random
from typing import Sequence

import httpx

logger = logging.getLogger(__name__)

# Lazy-initialised so that import doesn't fail when fake-useragent is missing
_ua_instance = None


def _get_user_agent() -> str:
    global _ua_instance
    try:
        if _ua_instance is None:
            from fake_useragent import UserAgent
            _ua_instance = UserAgent(browsers=["chrome", "firefox", "safari"])
        return _ua_instance.random
    except Exception:
        # Fallback to a hard-coded modern Chrome UA
        return (
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) "
            "AppleWebKit/537.36 (KHTML, like Gecko) "
            "Chrome/124.0.0.0 Safari/537.36"
        )


def build_async_client(
    proxies: Sequence[str] | None = None,
    timeout: float = 30.0,
    extra_headers: dict[str, str] | None = None,
) -> httpx.AsyncClient:
    """
    Build a ready-to-use ``httpx.AsyncClient``.

    Parameters
    ----------
    proxies       : List of proxy URLs.  One is chosen at random for all
                    requests on this client instance.  Pass ``None`` for a
                    direct connection.
    timeout       : Total request timeout in seconds.
    extra_headers : Merged on top of the default headers (e.g. to add an
                    ``X-API-Key`` for authenticated endpoints).

    Returns
    -------
    httpx.AsyncClient — **must** be used as an async context manager or
    closed explicitly after use.
    """
    headers: dict[str, str] = {
        "User-Agent": _get_user_agent(),
        "Accept": "application/json, text/html;q=0.9, */*;q=0.8",
        "Accept-Language": "sq-AL,sq;q=0.9,en-US;q=0.8,en;q=0.7",
        "Accept-Encoding": "gzip, deflate",
        "DNT": "1",
        "Connection": "keep-alive",
        "Cache-Control": "no-cache",
        "Pragma": "no-cache",
    }
    if extra_headers:
        headers.update(extra_headers)

    mounts: dict[str, httpx.AsyncHTTPTransport] = {}
    if proxies:
        proxy_url = random.choice(list(proxies))
        logger.debug("Using proxy: %s", proxy_url)
        mounts["http://"] = httpx.AsyncHTTPTransport(proxy=proxy_url)
        mounts["https://"] = httpx.AsyncHTTPTransport(proxy=proxy_url)

    return httpx.AsyncClient(
        headers=headers,
        timeout=httpx.Timeout(timeout),
        follow_redirects=True,
        mounts=mounts or None,
        http2=True,
    )
