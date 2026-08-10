"""Tests for price_scraper.utils.product_matcher."""
from __future__ import annotations

from price_scraper.utils.product_matcher import (
    CandidateProduct,
    extract_colors,
    extract_model_tokens,
    extract_ram_gb,
    extract_storage_gb,
    find_matching_product,
)


# ── extract_storage_gb ───────────────────────────────────────────────────


def test_extract_storage_gb_finds_gb():
    assert extract_storage_gb("Samsung Galaxy S25 Ultra 256GB Silver") == 256


def test_extract_storage_gb_converts_tb():
    assert extract_storage_gb("MacBook Pro 1TB") == 1024


def test_extract_storage_gb_takes_largest_when_ram_also_present():
    assert extract_storage_gb("Samsung Galaxy S25 Ultra 8/256GB") == 256


def test_extract_storage_gb_returns_none_when_absent():
    assert extract_storage_gb("Nike Air Max 270") is None


# ── extract_ram_gb ───────────────────────────────────────────────────────


def test_extract_ram_gb_from_shorthand():
    assert extract_ram_gb("Galaxy A35 8/128 5G Black") == 8


def test_extract_ram_gb_from_shorthand_with_glued_unit():
    assert extract_ram_gb("Xiaomi 17T Pro 12/512GB Black") == 12


def test_extract_ram_gb_from_two_standalone_tokens():
    assert extract_ram_gb("CELULAR Samsung Galaxy A26 8GB 256GB Black") == 8


def test_extract_ram_gb_none_with_single_storage_token():
    assert extract_ram_gb("Samsung Galaxy S25 Ultra 512GB") is None


def test_extract_ram_gb_none_when_absent():
    assert extract_ram_gb("Nike Air Max 270") is None


# ── extract_colors ────────────────────────────────────────────────────────


def test_extract_colors_finds_basic_color():
    assert extract_colors("Apple iPhone 17 Pro Max 256GB Silver") == {"silver"}


def test_extract_colors_finds_compound_marketing_color():
    assert extract_colors("Apple iPhone 17 Pro 256GB Cosmic Orange") == {"orange"}
    assert extract_colors("Xiaomi 15T Pro 12/512GB Deep Blue") == {"deep", "blue"}


def test_extract_colors_finds_glued_compound_color():
    """Regression: 'Skyblue'/'Cobaltviolet' glue two color words with no
    space, so plain word-boundary matching can't see inside the token and
    silently reports no color at all."""
    assert extract_colors("Samsung Galaxy S26 Ultra 256GB Skyblue") == {"sky", "blue"}
    assert extract_colors("Samsung Galaxy S26 Ultra 256GB Cobaltviolet") == {"cobalt", "violet"}


def test_extract_colors_empty_when_absent():
    assert extract_colors("Samsung Galaxy S25 Ultra 512GB") == frozenset()


# ── extract_model_tokens ──────────────────────────────────────────────────


def test_extract_model_tokens_finds_alnum_code():
    assert extract_model_tokens("Samsung Galaxy S25 Ultra 512GB") == {"s25"}


def test_extract_model_tokens_excludes_storage():
    assert extract_model_tokens("Apple iPhone 17 Pro Max 256GB") == {"17"}


def test_extract_model_tokens_empty_when_no_digits():
    assert extract_model_tokens("Nike Air Max Sneakers") == frozenset()


# ── find_matching_product ────────────────────────────────────────────────


def test_matches_same_product_scraped_with_different_title():
    candidates = [
        CandidateProduct(
            id=1,
            title='Samsung Galaxy S25 Ultra 6.9" Dynamic AMOLED 2 512GB Titanium Gray',
            brand="Samsung",
        ),
    ]
    result = find_matching_product(
        "CELULAR Samsung Galaxy S25 Ultra 512GB", "Samsung", candidates
    )
    assert result == 1


def test_does_not_match_different_storage():
    candidates = [
        CandidateProduct(id=1, title="Samsung Galaxy S25 Ultra 512GB", brand="Samsung"),
    ]
    result = find_matching_product(
        "Samsung Galaxy S25 Ultra 256GB", "Samsung", candidates
    )
    assert result is None


def test_does_not_match_different_brand():
    candidates = [
        CandidateProduct(id=1, title="Apple iPhone 17 Pro Max 256GB", brand="Apple"),
    ]
    result = find_matching_product(
        "Samsung Galaxy S25 Ultra 256GB", "Samsung", candidates
    )
    assert result is None


def test_does_not_match_different_generation_despite_high_similarity():
    """Regression test: 'S24 Ultra' vs 'S25 Ultra' differ by one character
    and would otherwise score above any reasonable fuzzy threshold."""
    candidates = [
        CandidateProduct(
            id=1, title="Samsung Galaxy S24 Ultra 512GB Titanium Gray", brand="Samsung"
        ),
    ]
    result = find_matching_product(
        "Samsung Galaxy S25 Ultra 512GB Titanium Gray", "Samsung", candidates
    )
    assert result is None


def test_does_not_match_different_color():
    candidates = [
        CandidateProduct(id=1, title="Samsung Galaxy S25 Ultra 512GB Black", brand="Samsung"),
    ]
    result = find_matching_product(
        "Samsung Galaxy S25 Ultra 512GB Silver", "Samsung", candidates
    )
    assert result is None


def test_matches_when_color_omitted_on_one_side():
    candidates = [
        CandidateProduct(
            id=1, title="Samsung Galaxy S25 Ultra 512GB Titanium Gray", brand="Samsung"
        ),
    ]
    result = find_matching_product("Samsung Galaxy S25 Ultra 512GB", "Samsung", candidates)
    assert result == 1


def test_returns_none_when_nothing_similar():
    candidates = [
        CandidateProduct(id=1, title="Apple iPhone 17 Pro Max 256GB", brand="Apple"),
    ]
    result = find_matching_product("Random Shampoo Bottle", None, candidates)
    assert result is None


def test_returns_none_for_empty_candidates():
    assert find_matching_product("Samsung Galaxy S25 Ultra", "Samsung", []) is None


def test_does_not_match_fold_and_flip():
    """Regression: connectivity words like '5G' were leaking into the
    model-token check as false shared identifiers, letting completely
    different form factors slip past the fuzzy threshold."""
    candidates = [
        CandidateProduct(id=1, title="SMARTPHONE SAMSUNG FLIP 4 5G 256GB", brand="Samsung"),
    ]
    result = find_matching_product("SMARTPHONE SAMSUNG FOLD 4 5G 256GB", "Samsung", candidates)
    assert result is None


def test_does_not_match_plus_variant():
    candidates = [
        CandidateProduct(id=1, title="Samsung S21+ 5G", brand="Samsung"),
    ]
    result = find_matching_product("Samsung S21", "Samsung", candidates)
    assert result is None


def test_does_not_match_pro_and_pro_max():
    candidates = [
        CandidateProduct(id=1, title="iPhone 16 Pro Max 512GB Natural Titanium", brand="Apple"),
    ]
    result = find_matching_product("iPhone 16 Pro 512GB Natural Titanium", "Apple", candidates)
    assert result is None


def test_does_not_match_plain_and_pro_suffix():
    candidates = [
        CandidateProduct(id=1, title="Xiaomi Redmi Note 13", brand="Xiaomi"),
    ]
    result = find_matching_product("Xiaomi Redmi Note 13 Pro", "Xiaomi", candidates)
    assert result is None


def test_does_not_match_ram_storage_shorthand_as_model_number():
    """Regression: the bare '128' in '8/128' (RAM/storage shorthand with no
    GB suffix) was leaking into the model-token check, wrongly linking
    otherwise-unrelated model numbers (A35 vs A54) that happen to share a
    storage figure."""
    candidates = [
        CandidateProduct(id=1, title="CELULAR SAMSUNG GALAXY A54 5G 8/128 BLACK", brand="Samsung"),
    ]
    result = find_matching_product(
        "CELULAR SAMSUNG GALAXY A35 8/128 5G BLACK/E", "Samsung", candidates
    )
    assert result is None


def test_does_not_match_edge_variant():
    candidates = [
        CandidateProduct(
            id=1, title="SAMSUNG GALAXY S25 EDGE 256GB TITANIUM SILVER", brand="Samsung"
        ),
    ]
    result = find_matching_product("CELULAR Samsung Galaxy S25 256GB", "Samsung", candidates)
    assert result is None


def test_does_not_match_letter_only_model_codes():
    """Regression: 'X' and 'XS' have no digit, so the digit-requiring
    model-token pattern never told them apart — different iPhones, a year
    apart, that would otherwise merge on fuzzy similarity alone."""
    candidates = [
        CandidateProduct(id=1, title="CELULAR iPHONE XS - 256GB", brand="Apple"),
    ]
    result = find_matching_product("CELULAR iPHONE X - 256GB", "Apple", candidates)
    assert result is None


def test_does_not_match_different_models_sharing_memory_unit():
    """Regression: 'MB' (old feature-phone memory) leaked into the
    model-token check the same way 'GB'/'TB' did before being excluded,
    falsely linking two different Nokia models that happen to share '4MB'."""
    candidates = [
        CandidateProduct(id=1, title="CELULAR NOKIA 125 - 4MB", brand="Nokia"),
    ]
    result = find_matching_product("CELULAR NOKIA 150 - 4MB", "Nokia", candidates)
    assert result is None


def test_does_not_match_different_generation_with_glued_storage_unit():
    """Regression: '12/512GB' (no space before the unit) wasn't recognized
    as RAM/storage shorthand because the trailing \\b in the old pattern
    can't match between a digit and an immediately-following letter, so
    '12' leaked through as a false shared model token."""
    candidates = [
        CandidateProduct(id=1, title="Xiaomi 17T Pro 12/512GB Black", brand="Xiaomi"),
    ]
    result = find_matching_product("Xiaomi 15T Pro 12/512GB Black", "Xiaomi", candidates)
    assert result is None


def test_does_not_match_different_compound_colors():
    """Regression: extracting only the first color word meant 'Deep Blue'
    and 'Deep Violet' both reported just 'deep' and appeared to match."""
    candidates = [
        CandidateProduct(id=1, title="Xiaomi 17T Pro 12/512GB Deep Violet", brand="Xiaomi"),
    ]
    result = find_matching_product("Xiaomi 17T Pro 12/512GB Deep Blue", "Xiaomi", candidates)
    assert result is None


def test_matches_same_compound_color():
    candidates = [
        CandidateProduct(id=1, title="Xiaomi 17T Pro 12/512GB Deep Blue", brand="Xiaomi"),
    ]
    result = find_matching_product(
        "CELULAR Xiaomi 17T Pro 12/512GB Deep Blue", "Xiaomi", candidates
    )
    assert result == 1


def test_does_not_match_different_ram_via_shorthand():
    """Regression: 'Galaxy A35 8/128' vs 'Galaxy A35 6/128' share model and
    storage tokens but are different RAM configurations — different SKUs at
    different price points — and were merging because RAM was never
    gated, only storage."""
    candidates = [
        CandidateProduct(id=1, title="CELULAR SAMSUNG GALAXY A35 6/128 5G BLACK", brand="Samsung"),
    ]
    result = find_matching_product(
        "CELULAR SAMSUNG GALAXY A35 8/128 5G BLACK/E", "Samsung", candidates
    )
    assert result is None


def test_does_not_match_different_ram_with_glued_storage_unit():
    candidates = [
        CandidateProduct(id=1, title="CELULAR IPHONE 12 PRO MAX - 6/128GB", brand="Apple"),
    ]
    result = find_matching_product(
        "CELULAR IPHONE 12 PRO MAX - 8/128GB", "Apple", candidates
    )
    assert result is None


def test_does_not_match_different_ram_via_standalone_tokens():
    candidates = [
        CandidateProduct(id=1, title="Xiaomi Redmi 15C 8/256GB Midnight Black", brand="Xiaomi"),
    ]
    result = find_matching_product(
        "Xiaomi Redmi 15C 4/256GB Midnight Black", "Xiaomi", candidates
    )
    assert result is None


def test_matches_same_ram_via_shorthand():
    candidates = [
        CandidateProduct(id=1, title="XIAOMI - CELULAR REDMI NOTE 11S - 6/128GB", brand="Xiaomi"),
    ]
    result = find_matching_product(
        "CELULAR XIAOMI REDMI NOTE 11S 6/128GB GRAPHITE GRAY", "Xiaomi", candidates
    )
    assert result == 1


def test_matches_when_ram_only_determinable_on_one_side():
    """RAM specified via shorthand on one side and not mentioned at all on
    the other must not block the match — an absent signal is not a
    conflicting one."""
    candidates = [
        CandidateProduct(id=1, title="Iphone 12 Pro Max 128GB Used", brand="Apple"),
    ]
    result = find_matching_product(
        "CELULAR IPHONE 12 PRO MAX - 6/128GB", "Apple", candidates
    )
    assert result == 1


def test_picks_best_scoring_candidate_among_several():
    candidates = [
        CandidateProduct(id=1, title="Samsung Galaxy S25 Ultra 512GB Black", brand="Samsung"),
        CandidateProduct(id=2, title="Samsung Galaxy S25 Ultra 512GB Silver", brand="Samsung"),
    ]
    result = find_matching_product(
        "CELULAR Samsung Galaxy S25 Ultra 512GB Silver", "Samsung", candidates
    )
    assert result == 2
