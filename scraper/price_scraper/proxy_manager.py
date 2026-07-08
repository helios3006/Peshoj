"""
Proxy rotation manager with automatic blacklisting of unreliable proxies.

Usage
-----
    manager = ProxyManager.from_env()       # reads PROXY_LIST from .env
    proxy   = manager.next()               # round-robin next proxy
    try:
        ...
        manager.report_success(proxy)
    except AntiBlockError:
        manager.report_failure(proxy)
"""
from __future__ import annotations

import itertools
import logging
import os
from collections import defaultdict
from dataclasses import dataclass, field
from typing import Iterator

logger = logging.getLogger(__name__)


@dataclass
class _ProxyStats:
    failures: int = 0
    successes: int = 0

    @property
    def total(self) -> int:
        return self.failures + self.successes

    @property
    def failure_rate(self) -> float:
        return self.failures / self.total if self.total else 0.0


class ProxyManager:
    """
    Round-robin proxy pool with health tracking.

    A proxy is blacklisted when it has at least ``MIN_SAMPLES`` requests
    recorded and its failure rate exceeds ``MAX_FAILURE_RATE``.
    """

    MIN_SAMPLES: int = 5
    MAX_FAILURE_RATE: float = 0.5

    def __init__(self, proxies: list[str]) -> None:
        self._all: list[str] = list(proxies)
        self._active: list[str] = list(proxies)
        self._blacklisted: set[str] = set()
        self._stats: dict[str, _ProxyStats] = defaultdict(_ProxyStats)
        self._iter: Iterator[str] = itertools.cycle(self._active)

    # ── Factory ───────────────────────────────────────────────────────────

    @classmethod
    def from_env(cls) -> "ProxyManager":
        """Load proxy list from the ``PROXY_LIST`` environment variable."""
        raw = os.getenv("PROXY_LIST", "")
        proxies = [p.strip() for p in raw.split(",") if p.strip()]
        if not proxies:
            logger.info("No proxies configured — using direct connection.")
        return cls(proxies)

    # ── Public interface ──────────────────────────────────────────────────

    def next(self) -> str | None:
        """Return the next active proxy URL, or ``None`` if the pool is empty."""
        if not self._active:
            logger.warning("All proxies blacklisted; proceeding without proxy.")
            return None
        return next(self._iter)

    def report_success(self, proxy: str) -> None:
        self._stats[proxy].successes += 1

    def report_failure(self, proxy: str) -> None:
        stats = self._stats[proxy]
        stats.failures += 1
        if (
            proxy not in self._blacklisted
            and stats.total >= self.MIN_SAMPLES
            and stats.failure_rate >= self.MAX_FAILURE_RATE
        ):
            self._blacklist(proxy)

    @property
    def active_count(self) -> int:
        return len(self._active)

    @property
    def active(self) -> list[str]:
        return list(self._active)

    # ── Internals ─────────────────────────────────────────────────────────

    def _blacklist(self, proxy: str) -> None:
        logger.warning(
            "Blacklisting proxy %s (%.0f%% failure rate over %d requests)",
            proxy,
            self._stats[proxy].failure_rate * 100,
            self._stats[proxy].total,
        )
        self._blacklisted.add(proxy)
        self._active = [p for p in self._active if p not in self._blacklisted]
        self._iter = (
            itertools.cycle(self._active) if self._active else iter([])
        )
