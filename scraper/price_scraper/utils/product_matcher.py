"""
Fuzzy matching for products that are the same physical item scraped from
different stores under a slightly different title (e.g. "SAMSUNG S25 ULTRA"
vs "Samsung Galaxy S25 Ultra 6.9\" Dynamic AMOLED 2..." vs "CELULAR Samsung
Galaxy S25 Ultra 512GB").

Deliberately conservative: a wrongful merge (combining two actually-different
products, e.g. two different storage sizes) is worse and harder to notice
than a missed merge (leaving two rows that should've combined), so every
signal below can only *reject* a candidate, never force a match on its own.
Matching is always scoped by the caller to a single category — this module
has no notion of category itself.

Storage-size and color word lists mirror the NOISE patterns in
frontend/components/products/similar-products.tsx, kept in sync by hand
since there's no practical way to share code across the Python/PHP/TS
boundary in this project.
"""
from __future__ import annotations

import re
from dataclasses import dataclass
from typing import Sequence

from rapidfuzz import fuzz

DEFAULT_SIMILARITY_THRESHOLD = 90.0

# Negative lookahead excludes a figure explicitly tagged "RAM" (e.g. "12GB
# RAM, 200MP Camera") — never storage, even when it's the only GB/TB figure
# in the title. Without this, a RAM-only spec-dump title with no storage
# mentioned at all gets misread as declaring storage, wrongly conflicting
# with every title that states a real storage figure.
_STORAGE_PATTERN = re.compile(r"(\d+)\s*(GB|TB)\b(?!\s*RAM)", re.IGNORECASE)

# An explicit "NNGB RAM" tag is the most confident RAM signal available and
# must win even when it's the only GB/TB figure in the title.
_EXPLICIT_RAM_PATTERN = re.compile(r"(\d+)\s*(?:GB|TB)\s*RAM\b", re.IGNORECASE)

_COLOR_WORDS: tuple[str, ...] = (
    "black", "white", "blue", "red", "silver", "gold", "gray", "grey",
    "green", "purple", "pink", "yellow", "orange", "brown", "beige", "violet",
    "midnight", "starlight", "titanium", "graphite", "coral", "cream",
    "phantom", "lavender", "olive", "navy", "cobalt", "teal", "lilac", "icy",
    "sage", "rose", "deep", "blueblack", "iceblue", "burgundy", "satin",
    "desert", "sand", "sierra", "mint", "jade", "sky", "jet",
    "obsidian", "moonstone",
)
_COLOR_WORDS_SET = frozenset(_COLOR_WORDS)
_COLOR_PATTERN = re.compile(
    r"\b(" + "|".join(_COLOR_WORDS) + r")\b", re.IGNORECASE
)

# Decimal figures (e.g. `6.9"` screen size) carry no product identity and
# dilute fuzzy matching — strip before normalizing. Deliberately does NOT
# touch whole integers (e.g. "iPhone 17", "S25") since those often *are*
# part of the model name.
_DECIMAL_NUMBER = re.compile(r"\b\d+\.\d+\b")

# Words that describe the listing rather than identify the product, so they
# only add noise to fuzzy title comparison. Mirrors (a subset of) the NOISE
# patterns in frontend/components/products/similar-products.tsx.
_NOISE_WORDS: frozenset[str] = frozenset({
    # screen tech
    "oled", "amoled", "qled", "lcd", "ips", "tft", "ltpo", "dynamic",
    "retina", "4k", "8k", "2k", "fhd", "uhd", "qhd", "hd",
    # connectivity
    "5g", "4g", "3g", "lte", "wifi", "nfc", "uwb", "gps", "hdmi", "usb",
    "esim", "dual", "sim",
    # condition
    "used", "refurbished", "renewed", "reconditioned", "new",
    # generic category nouns (including non-English store titles)
    "celular", "laptop", "tablet", "telefon", "telefone", "telefono",
    # chip/CPU brand names
    "core", "intel", "amd", "snapdragon", "mediatek", "dimensity",
    "exynos", "helio", "kirin", "qualcomm", "bionic",
})

_NON_ALNUM = re.compile(r"[^a-z0-9\s]")
_WHITESPACE = re.compile(r"\s+")

# RAM/storage shorthand (e.g. "8/256" in "8/256GB", or "8/128" where no
# store ever wrote "GB" at all) — both numbers are capacity figures, never
# part of a model name, and must never leak into model-token comparison
# (e.g. the "128" in "Galaxy A35 8/128" must not be treated as identifying
# "A35" the way "s25"/"17" would). No trailing `\b`: when a unit is glued
# directly onto the second number ("12/512GB"), there's no word-boundary
# between the digit and the letter, so a trailing `\b` would fail to match
# and silently leave the shorthand — and its false model-identifying
# numbers — untouched. Captures both figures (used by `extract_ram_gb`
# below) even though `extract_model_tokens` only needs to strip the whole
# match.
_RAM_STORAGE_SHORTHAND = re.compile(r"\b(\d+)\s*/\s*(\d+)")

# A trailing "+" (e.g. "S21+") is a meaningful variant marker distinct from
# the plain model — spell it out before punctuation stripping erases it, so
# `extract_variant_words` can see it as "plus".
_PLUS_SUFFIX = re.compile(r"(\w)\+")

# A short alphanumeric token containing a digit (e.g. "s25", "17", "a54")
# almost always identifies a specific model/generation. Two titles naming
# *different* such tokens must never merge, even if otherwise near-identical
# — e.g. "Galaxy S24 Ultra 512GB Titanium" vs "Galaxy S25 Ultra 512GB
# Titanium" differ by one character and would otherwise score above any
# reasonable fuzzy threshold.
_MODEL_TOKEN = re.compile(r"^[a-z]*\d+[a-z]*$")

# Qualifier words that distinguish sibling product lines within the same
# generation — "iPhone 17 Pro" vs "iPhone 17 Pro Max" or "Galaxy Z Fold" vs
# "Galaxy Z Flip" are different products despite near-identical titles
# otherwise. Unlike every other signal here, this one requires an exact
# *set* match (not just non-disjoint) — a title naming "Pro" alone must not
# match one naming "Pro Max", even though they share "pro".
_VARIANT_WORDS: frozenset[str] = frozenset({
    "ultra", "pro", "max", "plus", "mini", "lite", "edge", "neo", "fe",
    "se", "go", "air", "note", "fold", "flip",
})


@dataclass(frozen=True)
class CandidateProduct:
    """An existing DB product to compare against, already scoped by the
    caller to the same category as the scraped item being matched."""

    id: int
    title: str
    brand: str | None = None


def normalize_title(title: str) -> str:
    """Lowercase, strip punctuation, collapse whitespace — for fuzzy
    comparison only, never persisted."""
    lowered = title.lower()
    stripped = _NON_ALNUM.sub(" ", lowered)
    return _WHITESPACE.sub(" ", stripped).strip()


def _similarity_text(title: str) -> str:
    """
    Normalized title with listing-noise words, decimal figures (screen
    sizes), and color words removed, for fuzzy title comparison only.
    Storage/color extraction runs on the original title separately —
    those signals are gated explicitly in `find_matching_product`, not
    inferred from this stripped text.
    """
    without_decimals = _DECIMAL_NUMBER.sub(" ", title)
    normalized = normalize_title(without_decimals)
    tokens = [
        t for t in normalized.split(" ")
        if t and t not in _NOISE_WORDS and not _COLOR_PATTERN.fullmatch(t)
    ]
    return " ".join(tokens)


def extract_storage_gb(title: str) -> int | None:
    """
    Best-effort storage size in GB from a title, e.g. "256GB" -> 256,
    "1TB" -> 1024. Titles that mention both RAM and storage (e.g.
    "8/256GB") tend to have storage as the larger figure, so the largest
    GB/TB token found is taken as the storage signal.
    """
    values: list[int] = []
    for amount, unit in _STORAGE_PATTERN.findall(title):
        gb = int(amount) * (1024 if unit.upper() == "TB" else 1)
        values.append(gb)
    return max(values) if values else None


def extract_ram_gb(title: str) -> int | None:
    """
    Best-effort RAM size in GB, when determinable — distinct from
    `extract_storage_gb`. Two titles differing only in RAM (e.g. "Galaxy
    A35 8/128" vs "Galaxy A35 6/128", or "Redmi 15C 4/256GB" vs "Redmi 15C
    8/256GB") are different SKUs at different price points and must not
    merge, even though they share the same storage figure.

    Only returns a value when RAM can be told apart from storage
    unambiguously:
    - RAM/storage shorthand ("8/256", "8/128GB"): the first figure is RAM.
    - Two or more standalone GB/TB tokens with no shorthand (e.g. "8GB
      256GB"): the smallest is RAM (mirrors `extract_storage_gb` treating
      the largest as storage).
    Returns None otherwise (e.g. a single storage figure alone) rather than
    guessing — an absent RAM signal never blocks a match, only a
    genuinely conflicting one does.
    """
    shorthand = _RAM_STORAGE_SHORTHAND.search(title)
    if shorthand:
        return int(shorthand.group(1))

    explicit_ram = _EXPLICIT_RAM_PATTERN.search(title)
    if explicit_ram:
        return int(explicit_ram.group(1))

    storage_values = [
        int(amount) * (1024 if unit.upper() == "TB" else 1)
        for amount, unit in _STORAGE_PATTERN.findall(title)
    ]
    if len(storage_values) >= 2:
        return min(storage_values)

    return None


def extract_colors(title: str) -> frozenset[str]:
    """
    All recognized color words in a title, lowercased. Some marketing color
    names are two of these words together (e.g. "Deep Blue", "Icy Blue",
    "Cobalt Violet") — returning the full set rather than just the first
    match, gated by exact equality, is what tells "Deep Blue" apart from
    "Deep Violet" (both would otherwise report just "deep" as *the* color
    and appear to match).

    Some marketing names glue the two words together with no space at all
    ("Skyblue", "Cobaltviolet") — word-boundary matching above can't see
    inside a glued token, which would otherwise silently read as "no
    color" and let it ambiguously bond with any single-colored listing. As
    a fallback, try splitting each normalized token into two known color
    words.
    """
    colors = {m.lower() for m in _COLOR_PATTERN.findall(title)}

    for token in normalize_title(title).split(" "):
        for split in range(3, len(token) - 2):
            left, right = token[:split], token[split:]
            if left in _COLOR_WORDS_SET and right in _COLOR_WORDS_SET:
                colors.add(left)
                colors.add(right)
                break

    return frozenset(colors)


# Memory/storage unit suffixes to exclude from model-token consideration.
# "mb" matters here too, not just gb/tb — old feature-phone listings like
# "Nokia 150 - 4MB" vs "Nokia 125 - 4MB" would otherwise share "4mb" as a
# false model identifier.
_MEMORY_UNIT_SUFFIXES = ("gb", "tb", "mb")

# A handful of Apple model codes are letters only, with no digit at all —
# the digit-requiring `_MODEL_TOKEN` pattern above never catches these, so
# "iPhone X" and "iPhone XS" (different phones, a year apart) would
# otherwise be told apart only by fuzzy similarity, which isn't reliable
# for a one/two-character difference.
_LETTER_ONLY_MODEL_CODES = frozenset({"x", "xs", "xr"})


def extract_model_tokens(title: str) -> frozenset[str]:
    """
    Tokens that likely identify a specific model/generation (e.g. "s25",
    "17", "a54", or a letter-only Apple code like "xs") — excludes
    storage/RAM figures (e.g. "512gb", or the "8"/"128" in "8/128") and
    listing-noise words that happen to contain a digit (e.g. "5g"), neither
    of which identify a specific product.
    """
    without_shorthand = _RAM_STORAGE_SHORTHAND.sub(" ", title)
    without_decimals = _DECIMAL_NUMBER.sub(" ", without_shorthand)
    normalized = normalize_title(without_decimals)
    return frozenset(
        t for t in normalized.split(" ")
        if t and t not in _NOISE_WORDS
        and not t.endswith(_MEMORY_UNIT_SUFFIXES)
        and (
            t in _LETTER_ONLY_MODEL_CODES
            or (len(t) >= 2 and _MODEL_TOKEN.match(t))
        )
    )


def extract_variant_words(title: str) -> frozenset[str]:
    """
    Qualifier words present in a title that distinguish sibling product
    lines (Pro/Pro Max, Fold/Flip, S21/S21+, ...). See `_VARIANT_WORDS`.
    """
    with_plus_spelled_out = _PLUS_SUFFIX.sub(r"\1 plus", title)
    normalized = normalize_title(with_plus_spelled_out)
    return frozenset(
        t for t in normalized.split(" ") if t in _VARIANT_WORDS
    )


def find_matching_product(
    title: str,
    brand: str | None,
    candidates: Sequence[CandidateProduct],
    *,
    similarity_threshold: float = DEFAULT_SIMILARITY_THRESHOLD,
) -> int | None:
    """
    Return the id of the candidate that represents the same physical
    product as (title, brand), or None if no candidate is a confident
    enough match. `candidates` must already be scoped to the same category
    — this function does not filter by category itself.
    """
    similarity_text = _similarity_text(title)
    storage = extract_storage_gb(title)
    ram = extract_ram_gb(title)
    colors = extract_colors(title)
    model_tokens = extract_model_tokens(title)
    variant_words = extract_variant_words(title)

    best_id: int | None = None
    best_score = similarity_threshold

    for candidate in candidates:
        if brand and candidate.brand and brand.lower() != candidate.brand.lower():
            continue

        candidate_storage = extract_storage_gb(candidate.title)
        if storage is not None and candidate_storage is not None and storage != candidate_storage:
            continue

        candidate_ram = extract_ram_gb(candidate.title)
        if ram is not None and candidate_ram is not None and ram != candidate_ram:
            continue

        # Exact set equality, not just overlap — "Deep Blue" ({deep, blue})
        # must not match "Deep Violet" ({deep, violet}).
        candidate_colors = extract_colors(candidate.title)
        if colors and candidate_colors and colors != candidate_colors:
            continue

        candidate_model_tokens = extract_model_tokens(candidate.title)
        if model_tokens and candidate_model_tokens and model_tokens.isdisjoint(candidate_model_tokens):
            continue

        # Exact set equality, not just overlap — "Pro" must not match "Pro Max".
        if variant_words != extract_variant_words(candidate.title):
            continue

        score = fuzz.token_set_ratio(similarity_text, _similarity_text(candidate.title))
        if score >= best_score:
            best_score = score
            best_id = candidate.id

    return best_id
