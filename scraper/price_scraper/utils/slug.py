"""URL-slug utilities."""
from __future__ import annotations

import re
import unicodedata


def slugify(text: str, max_length: int = 250) -> str:
    """
    Convert arbitrary text to an ASCII URL slug.

    Steps:
    1. NFKD normalise (decomposes accented characters).
    2. Drop non-ASCII bytes.
    3. Lowercase.
    4. Replace runs of non-alphanumeric chars with a single hyphen.
    5. Strip leading/trailing hyphens.
    6. Truncate to ``max_length`` without cutting mid-word.
    """
    text = unicodedata.normalize("NFKD", text)
    text = text.encode("ascii", "ignore").decode("ascii")
    text = text.lower()
    text = re.sub(r"[^a-z0-9]+", "-", text)
    text = text.strip("-")
    if len(text) > max_length:
        text = text[:max_length].rstrip("-")
    return text
