<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\PriceAlert;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductPrice;
use App\Models\ProductReview;
use App\Models\UserWatchlist;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Merges products that are the same physical item scraped from different
 * stores under a slightly different title (e.g. "SAMSUNG S25 ULTRA" vs
 * "Samsung Galaxy S25 Ultra 6.9\" Dynamic AMOLED 2..." vs "CELULAR Samsung
 * Galaxy S25 Ultra 512GB") into one canonical product with multiple store
 * prices attached — matching what scraper/price_scraper/db_injector.py now
 * does for newly-scraped products going forward. This command fixes the
 * ones that were already split before that fix existed.
 *
 * Deliberately conservative: a wrongful merge (combining two actually
 * different products, e.g. two different storage sizes or generations) is
 * worse and harder to notice than a missed merge, so every signal below can
 * only *reject* a candidate pair, never force a match on its own. Mirrors
 * the matching algorithm in scraper/price_scraper/utils/product_matcher.py
 * — kept in sync by hand, since there's no practical way to share code
 * across the Python/PHP boundary in this project.
 */
class MergeDuplicateProducts extends Command
{
    protected $signature = 'products:merge-duplicates
        {--category= : Only scan this category slug}
        {--force : Actually write the merges (default is a dry run)}';

    protected $description = 'Find products that are the same physical item scraped from different stores under different titles, and merge duplicates into one canonical product with multiple store prices.';

    private const float SIMILARITY_THRESHOLD = 90.0;

    private const array COLOR_WORDS = [
        'black', 'white', 'blue', 'red', 'silver', 'gold', 'gray', 'grey',
        'green', 'purple', 'pink', 'yellow', 'orange', 'brown', 'beige', 'violet',
        'midnight', 'starlight', 'titanium', 'graphite', 'coral', 'cream',
        'phantom', 'lavender', 'olive', 'navy', 'cobalt', 'teal', 'lilac', 'icy',
        'sage', 'rose', 'deep', 'blueblack', 'iceblue', 'burgundy', 'satin',
        'desert', 'sand', 'sierra', 'mint', 'jade', 'sky', 'jet',
        'obsidian', 'moonstone',
    ];

    private const array NOISE_WORDS = [
        'oled', 'amoled', 'qled', 'lcd', 'ips', 'tft', 'ltpo', 'dynamic',
        'retina', '4k', '8k', '2k', 'fhd', 'uhd', 'qhd', 'hd',
        '5g', '4g', '3g', 'lte', 'wifi', 'nfc', 'uwb', 'gps', 'hdmi', 'usb',
        'esim', 'dual', 'sim',
        'used', 'refurbished', 'renewed', 'reconditioned', 'new',
        'celular', 'laptop', 'tablet', 'telefon', 'telefone', 'telefono',
        'core', 'intel', 'amd', 'snapdragon', 'mediatek', 'dimensity',
        'exynos', 'helio', 'kirin', 'qualcomm', 'bionic',
    ];

    /**
     * Qualifier words that distinguish sibling product lines within the
     * same generation — "iPhone 17 Pro" vs "iPhone 17 Pro Max" or "Galaxy Z
     * Fold" vs "Galaxy Z Flip" are different products despite near-identical
     * titles otherwise. Gated as an exact *set* match, not just overlap —
     * see `isSameProduct()`.
     */
    private const array VARIANT_WORDS = [
        'ultra', 'pro', 'max', 'plus', 'mini', 'lite', 'edge', 'neo', 'fe',
        'se', 'go', 'air', 'note', 'fold', 'flip',
    ];

    /**
     * A handful of Apple model codes are letters only, with no digit at all
     * — the digit-requiring model-token pattern never catches these, so
     * "iPhone X" and "iPhone XS" (different phones, a year apart) would
     * otherwise be told apart only by fuzzy similarity, which isn't
     * reliable for a one/two-character difference.
     */
    private const array LETTER_ONLY_MODEL_CODES = ['x', 'xs', 'xr'];

    /**
     * Curated brand names for title-based fallback, mirroring
     * scraper/price_scraper/utils/brand.py — kept in sync by hand. Used to
     * group products whose stored `brand` column is blank or wrong: a
     * meaningful fraction of existing rows predate that scraper-side
     * fallback and were never re-scraped since, so their stored brand is
     * stale (blank) or, in a few observed cases, outright incorrect (e.g.
     * a Samsung phone stored with brand "Apple"). Deliberately not written
     * back to the `brand` column here — only used to decide which products
     * are even compared against each other during this merge pass.
     */
    private const array KNOWN_BRANDS = [
        'Apple', 'Samsung', 'Xiaomi', 'Redmi', 'Poco', 'Huawei', 'Honor',
        'OnePlus', 'Oppo', 'Vivo', 'Nokia', 'Motorola', 'Sony', 'Google',
        'Realme', 'Nothing', 'Infinix', 'Tecno', 'ZTE', 'Alcatel', 'Meizu',
        'Blackview', 'Ulefone', 'Doogee', 'Garmin',
        'Asus', 'Lenovo', 'HP', 'Dell', 'Acer', 'MSI', 'Toshiba', 'Microsoft',
        'Razer', 'Logitech', 'SteelSeries', 'Corsair', 'HyperX', 'Nintendo',
        'JBL', 'Bose', 'Beats', 'Anker', 'Marshall', 'Sennheiser',
        'LG', 'TCL', 'Vivax', 'Panasonic', 'Hitachi', 'JVC', 'Finlux',
        'Grundig', 'Elektra', 'Superior', 'Amlogic', 'Hisense', 'Sharp',
        'Philips', 'Beko', 'Bosch', 'Ariston', 'Electrolux', 'Gorenje',
        'Whirlpool', 'Indesit', 'Candy', 'Daewoo', 'Midea', 'Simfer',
        'Severin', 'Zelmer', 'Tefal', 'Rowenta', 'Ufesa', 'Russell Hobbs',
        'Imetec', 'Duracell', 'Varta', 'Brennenstuhl', 'Maxell',
        'Nike', 'Adidas', 'Puma', 'Reebok', 'New Balance', 'Under Armour',
        'Fila', 'Converse', 'Vans', 'Skechers', 'Lacoste', 'Tommy Hilfiger',
        'Calvin Klein', 'The North Face', 'Champion', 'Kappa', 'Umbro',
        'Diadora', 'Lotto', 'Asics', 'Jordan', "Levi's", 'Guess', 'Ellesse',
    ];

    /** Product-line names that imply a brand but don't literally contain it. */
    private const array BRAND_ALIASES = [
        'iPhone' => 'Apple',
        'iPad' => 'Apple',
        'MacBook' => 'Apple',
        'iMac' => 'Apple',
        'AirPods' => 'Apple',
        'Apple Watch' => 'Apple',
        'Galaxy' => 'Samsung',
        'Pixel' => 'Google',
        'ThinkPad' => 'Lenovo',
        'IdeaPad' => 'Lenovo',
        'PlayStation' => 'Sony',
        'Xbox' => 'Microsoft',
    ];

    /**
     * Best-effort brand guess from a title against the curated list above,
     * longest term first so a multi-word brand ("New Balance") is tried
     * before a shorter one that could otherwise win as a partial match
     * ("New"). Returns the canonical brand name, or null if nothing matched.
     */
    private function deriveBrandFromTitle(string $title): ?string
    {
        static $terms = null;
        if ($terms === null) {
            $terms = [];
            foreach (self::KNOWN_BRANDS as $brand) {
                $terms[$brand] = $brand;
            }
            foreach (self::BRAND_ALIASES as $term => $brand) {
                $terms[$term] = $brand;
            }
            uksort($terms, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));
        }

        foreach ($terms as $term => $brand) {
            if (preg_match('/\b'.preg_quote($term, '/').'\b/i', $title) === 1) {
                return $brand;
            }
        }

        return null;
    }

    /**
     * The brand used for grouping products into comparison buckets: the
     * title-derived brand when confidently detected, falling back to the
     * stored `brand` column otherwise. Title-derived wins over the stored
     * value on conflict — the stored column is what's actually stale/wrong
     * in the cases motivating this fallback (see KNOWN_BRANDS docblock).
     */
    private function effectiveBrand(Product $product): ?string
    {
        return $this->deriveBrandFromTitle($product->name) ?: ($product->brand ?: null);
    }

    public function handle(): int
    {
        $dryRun = ! $this->option('force');

        if ($dryRun) {
            $this->warn('DRY RUN — no changes will be written. Pass --force to actually merge.');
        }

        $query = Product::query()
            ->select(['id', 'name', 'brand', 'category_id'])
            ->orderBy('id');

        if ($categorySlug = $this->option('category')) {
            $category = Category::where('slug', $categorySlug)->first();
            if (! $category) {
                $this->error("Category '{$categorySlug}' not found.");

                return self::FAILURE;
            }
            $query->where('category_id', $category->id);
        }

        // A product with no detectable brand at all (neither stored nor
        // title-derived) has no strong gate against wrongful merges and
        // would mean scanning huge no-brand buckets (some categories have
        // tens of thousands of such products) — skip those entirely.
        $groups = $query->get()
            ->filter(fn (Product $p) => $this->effectiveBrand($p) !== null)
            ->groupBy(fn (Product $p) => $p->category_id.'|'.mb_strtolower((string) $this->effectiveBrand($p)));

        $mergedCount = 0;
        $groupsChecked = 0;

        foreach ($groups as $group) {
            if ($group->count() < 2) {
                continue;
            }
            $groupsChecked++;

            // Plain array (not a typed Collection) so a merged-away entry
            // can be nulled out and skipped in later comparisons within
            // this group without re-indexing.
            /** @var array<int, Product|null> $remaining */
            $remaining = $group->values()->all();

            for ($i = 0; $i < count($remaining); $i++) {
                $canonical = $remaining[$i];
                if ($canonical === null) {
                    continue;
                }

                // Collect every candidate that individually matches the
                // canonical, then only keep the ones that are ALSO mutually
                // consistent with EVERY OTHER matching candidate — not just
                // the ones processed so far, which would make the outcome
                // depend on arbitrary iteration order. Two (or more)
                // candidates can each independently look like the same
                // phone as an underspecified canonical (e.g. bare "SAMSUNG
                // S26 ULTRA", no storage/color, or a spec-dump title with no
                // color at all) while conflicting with EACH OTHER (256GB
                // Black vs 512GB Cobalt Violet; Jade vs Moonstone vs
                // Obsidian) — in that case the canonical's title is too
                // ambiguous to trust any single one of them, so none is
                // merged this run rather than arbitrarily picking whichever
                // was encountered first. Never widen a match based on
                // transitive/pairwise-only logic.
                /** @var array<int, Product> $matching */
                $matching = [];

                for ($j = $i + 1; $j < count($remaining); $j++) {
                    $candidate = $remaining[$j];
                    if ($candidate !== null && $this->isSameProduct($canonical, $candidate)) {
                        $matching[$j] = $candidate;
                    }
                }

                $safe = [];

                foreach ($matching as $j => $candidate) {
                    $conflictsWithAnother = false;
                    foreach ($matching as $otherJ => $other) {
                        if ($otherJ !== $j && $this->hasConflictingAttributes($candidate, $other)) {
                            $conflictsWithAnother = true;
                            break;
                        }
                    }

                    if ($conflictsWithAnother) {
                        $this->warn("Skipped ambiguous match: [{$canonical->id}] {$canonical->name}  <=>  [{$candidate->id}] {$candidate->name} (conflicts with another equally-valid match)");

                        continue;
                    }

                    $safe[$j] = $candidate;
                }

                foreach ($safe as $j => $candidate) {
                    $this->line("Match: [{$canonical->id}] {$canonical->name}  <=>  [{$candidate->id}] {$candidate->name}");

                    if (! $dryRun) {
                        $this->mergeInto($canonical, $candidate);
                    }

                    $mergedCount++;
                    $remaining[$j] = null;
                }
            }
        }

        $suffix = $dryRun ? ' (dry run — nothing written).' : '.';
        $this->info("Checked {$groupsChecked} (category, brand) group(s), found {$mergedCount} duplicate pair(s){$suffix}");

        return self::SUCCESS;
    }

    private function isSameProduct(Product $a, Product $b): bool
    {
        if ($this->hasConflictingAttributes($a, $b)) {
            return false;
        }

        return $this->tokenSetRatio($a->name, $b->name) >= self::SIMILARITY_THRESHOLD;
    }

    /**
     * True when two titles show a genuine, positive disagreement on
     * storage/RAM/color/model/variant — as opposed to merely lacking
     * enough shared vocabulary to confirm a fuzzy match. This distinction
     * matters for cross-checking multiple candidates that already each
     * individually matched the same canonical (see the mutual-consistency
     * pass in handle()): two such candidates can easily fail the *fuzzy*
     * threshold against each other just because their titles are worded
     * very differently (e.g. one store's terse listing vs another's full
     * spec-dump) without that meaning anything about whether they're
     * actually different products — only an explicit attribute conflict
     * does. Using the fuzzy-inclusive isSameProduct() for that check would
     * wrongly treat "not proven similar" the same as "proven different"
     * and reject candidates that should have been allowed to merge together.
     */
    private function hasConflictingAttributes(Product $a, Product $b): bool
    {
        $storageA = $this->extractStorageGb($a->name);
        $storageB = $this->extractStorageGb($b->name);
        if ($storageA !== null && $storageB !== null && $storageA !== $storageB) {
            return true;
        }

        $ramA = $this->extractRamGb($a->name);
        $ramB = $this->extractRamGb($b->name);
        if ($ramA !== null && $ramB !== null && $ramA !== $ramB) {
            return true;
        }

        // Exact set equality, not just overlap — "Deep Blue" ({deep, blue})
        // must not match "Deep Violet" ({deep, violet}).
        $colorsA = $this->extractColors($a->name);
        $colorsB = $this->extractColors($b->name);
        if ($colorsA !== [] && $colorsB !== [] && $colorsA !== $colorsB) {
            return true;
        }

        // Neither side's model tokens may name something the other side
        // doesn't — i.e. one set must be a subset of the other. A plain
        // non-empty-intersection check (the previous rule here) is too
        // permissive: two Dell Latitude listings that both happen to say
        // "i5" and "DDR4" register as "overlapping" even when their actual
        // model numbers and generations ("5420"/"Gen11" vs "5530"/"Gen12")
        // both differ — the shared generic spec tokens mask the genuine
        // disagreement. Subset comparison still allows a terse title
        // ("SAMSUNG S25 ULTRA") to match a spec-dump title that names
        // everything the terse one does plus more ("...S25 Ultra, 2X,
        // 120Hz..."), since {s25} ⊆ {s25, 2x, 120hz} — but rejects two
        // titles that each name something specific the other doesn't
        // (neither is a subset of the other), which is what a genuine
        // model/generation/screen-size disagreement looks like.
        $modelTokensA = $this->extractModelTokens($a->name);
        $modelTokensB = $this->extractModelTokens($b->name);
        if ($modelTokensA !== [] && $modelTokensB !== []) {
            $aIsSubsetOfB = array_diff($modelTokensA, $modelTokensB) === [];
            $bIsSubsetOfA = array_diff($modelTokensB, $modelTokensA) === [];
            if (! $aIsSubsetOfB && ! $bIsSubsetOfA) {
                return true;
            }
        }

        // Exact set equality, not just overlap — "Pro" must not match "Pro Max".
        return $this->extractVariantWords($a->name) !== $this->extractVariantWords($b->name);
    }

    /**
     * Token-set-ratio fuzzy similarity, mirroring rapidfuzz's
     * `fuzz.token_set_ratio` used on the Python side (see
     * scraper/price_scraper/utils/product_matcher.py). A plain
     * `similar_text()` comparison of the two full titles badly
     * underscores genuine matches when one store's title is a terse
     * "SAMSUNG S25 ULTRA (USED)" and another's is a spec-dump ("...
     * Snapdragon 8 Elite, 12GB RAM, 200MP Quad Camera, 5000mAh...") — the
     * extra tokens in the longer title dilute the character-overlap ratio
     * even though every token in the shorter title is genuinely present.
     * Token-set-ratio fixes this by comparing the shared-token core against
     * each side's *leftover* tokens instead of the raw title lengths.
     */
    private function tokenSetRatio(string $a, string $b): float
    {
        $tokensA = array_unique(explode(' ', $this->similarityText($a)));
        $tokensB = array_unique(explode(' ', $this->similarityText($b)));

        $intersection = array_values(array_intersect($tokensA, $tokensB));
        $onlyA = array_values(array_diff($tokensA, $intersection));
        $onlyB = array_values(array_diff($tokensB, $intersection));

        sort($intersection);
        sort($onlyA);
        sort($onlyB);

        $shared = implode(' ', $intersection);
        $sharedPlusA = trim($shared.' '.implode(' ', $onlyA));
        $sharedPlusB = trim($shared.' '.implode(' ', $onlyB));

        return max(
            $this->charSimilarity($shared, $sharedPlusA),
            $this->charSimilarity($shared, $sharedPlusB),
            $this->charSimilarity($sharedPlusA, $sharedPlusB),
        );
    }

    private function charSimilarity(string $a, string $b): float
    {
        similar_text($a, $b, $percent);

        return $percent;
    }

    private function extractStorageGb(string $title): ?int
    {
        // A figure explicitly tagged "RAM" (e.g. "12GB RAM, 200MP Camera")
        // is never storage, even when it's the only GB/TB figure in the
        // title — without this exclusion a RAM-only spec-dump title with
        // no storage mentioned at all gets misread as declaring storage,
        // which then wrongly conflicts with every real storage figure.
        preg_match_all('/(\d+)\s*(GB|TB)\b(?!\s*RAM)/i', $title, $matches, PREG_SET_ORDER);
        if ($matches === []) {
            return null;
        }

        $values = array_map(
            fn (array $m) => strtoupper($m[2]) === 'TB' ? ((int) $m[1]) * 1024 : (int) $m[1],
            $matches
        );

        return max($values);
    }

    /**
     * Best-effort RAM size in GB, when determinable — distinct from
     * extractStorageGb. Two titles differing only in RAM (e.g. "Galaxy A35
     * 8/128" vs "Galaxy A35 6/128", or "Redmi 15C 4/256GB" vs "Redmi 15C
     * 8/256GB") are different SKUs at different price points and must not
     * merge, even though they share the same storage figure.
     *
     * Only returns a value when RAM can be told apart from storage
     * unambiguously:
     * - RAM/storage shorthand ("8/256", "8/128GB"): the first figure is RAM.
     * - Two or more standalone GB/TB tokens with no shorthand (e.g. "8GB
     *   256GB"): the smallest is RAM (mirrors extractStorageGb treating the
     *   largest as storage).
     * Returns null otherwise (e.g. a single storage figure alone) rather
     * than guessing — an absent RAM signal never blocks a match, only a
     * genuinely conflicting one does.
     */
    private function extractRamGb(string $title): ?int
    {
        if (preg_match('/\b(\d+)\s*\/\s*\d+/', $title, $m) === 1) {
            return (int) $m[1];
        }

        // An explicit "NNGB RAM" tag is the most confident RAM signal
        // available and must win even when it's the only GB/TB figure in
        // the title (see the matching exclusion in extractStorageGb).
        if (preg_match('/(\d+)\s*(?:GB|TB)\s*RAM\b/i', $title, $m) === 1) {
            return (int) $m[1];
        }

        preg_match_all('/(\d+)\s*(GB|TB)\b(?!\s*RAM)/i', $title, $matches, PREG_SET_ORDER);
        if (count($matches) < 2) {
            return null;
        }

        $values = array_map(
            fn (array $m) => strtoupper($m[2]) === 'TB' ? ((int) $m[1]) * 1024 : (int) $m[1],
            $matches
        );

        return min($values);
    }

    /**
     * All recognized color words in a title, lowercased and sorted. Some
     * marketing color names are two of these words together (e.g. "Deep
     * Blue", "Icy Blue") — returning the full set rather than just the
     * first match is what tells "Deep Blue" apart from "Deep Violet" (both
     * would otherwise report just "deep" as *the* color and appear to match).
     *
     * @return array<int, string>
     */
    private function extractColors(string $title): array
    {
        $pattern = '/\b('.implode('|', self::COLOR_WORDS).')\b/i';
        preg_match_all($pattern, $title, $matches);

        $colors = array_map(fn (string $m) => mb_strtolower($m), $matches[1]);

        // Some marketing names glue two color words together with no space
        // ("Skyblue", "Cobaltviolet") — word-boundary matching above can't
        // see inside a glued token, which would otherwise silently read as
        // "no color" and let it ambiguously bond with any single-colored
        // listing. Try splitting each normalized token into two known
        // color words as a fallback.
        $normalized = $this->normalizeTitle($title);
        foreach (explode(' ', $normalized) as $token) {
            $length = mb_strlen($token);
            for ($split = 3; $split <= $length - 3; $split++) {
                $left = mb_substr($token, 0, $split);
                $right = mb_substr($token, $split);
                if (in_array($left, self::COLOR_WORDS, true) && in_array($right, self::COLOR_WORDS, true)) {
                    $colors[] = $left;
                    $colors[] = $right;
                    break;
                }
            }
        }

        $colors = array_values(array_unique($colors));
        sort($colors);

        return $colors;
    }

    private function normalizeTitle(string $title): string
    {
        $lower = mb_strtolower($title);
        $stripped = preg_replace('/[^a-z0-9\s]/', ' ', $lower) ?? '';

        return trim(preg_replace('/\s+/', ' ', $stripped) ?? '');
    }

    /**
     * Alphanumeric tokens containing a digit (e.g. "s25", "17", "a54") that
     * likely identify a specific model/generation — excludes storage/RAM
     * figures (e.g. "512gb", the "8"/"128" in "8/128", or a spaced-out
     * "8 GB") and listing-noise words that happen to contain a digit (e.g.
     * "5g"), neither of which identify a specific product. Two titles
     * naming different such tokens must never merge, even if otherwise
     * near-identical — e.g. "Galaxy S24 Ultra" vs "Galaxy S25 Ultra" differ
     * by one character.
     *
     * Includes bare single-digit tokens ("Buds 6" vs "Buds 5", "AirPods
     * Pro 3" vs "...Pro 2") — a generation number is exactly as
     * identifying as a longer alphanumeric code, and excluding it just
     * because it's one character let a large class of different-generation
     * products (earbuds, watches, consoles) merge as if they were the same.
     *
     * @return array<int, string>
     */
    private function extractModelTokens(string $title): array
    {
        // Consume a trailing unit as part of the shorthand match itself
        // ("4/128GB" -> stripped whole) rather than leaving a dangling
        // "GB" behind — an orphaned unit fragment is exactly what the
        // capacity strip below would otherwise wrongly re-attach to
        // whatever unrelated digit happens to precede it across the gap
        // (e.g. the "12" in "Note 12  4/128GB" reading as if it were
        // "12 GB"). No trailing \b after the optional unit — a unit glued
        // directly onto the second number ("12/512GB") has no
        // word-boundary between the digit and letter, so a trailing \b
        // fails to match and silently leaves false model-identifying
        // numbers untouched.
        $withoutShorthand = preg_replace('/\b\d+\s*\/\s*\d+\s*(?:GB|TB|MB)?/i', ' ', $title) ?? $title;
        $withoutDecimals = preg_replace('/\b\d+\.\d+\b/', ' ', $withoutShorthand) ?? $withoutShorthand;
        // Strip remaining capacity figures before tokenizing (not just a
        // token-by-token suffix check) so a spaced-out "8 GB" doesn't
        // leave a bare "8" behind that would otherwise sneak through as a
        // fake model token now that bare single digits are captured below.
        $withoutCapacity = preg_replace('/\b\d+\s*(?:GB|TB|MB)\b/i', ' ', $withoutDecimals) ?? $withoutDecimals;
        $normalized = $this->normalizeTitle($withoutCapacity);

        $tokens = [];
        foreach (explode(' ', $normalized) as $token) {
            if ($token === '' || in_array($token, self::NOISE_WORDS, true)) {
                continue;
            }

            $isLetterOnlyCode = in_array($token, self::LETTER_ONLY_MODEL_CODES, true);
            if ($isLetterOnlyCode || preg_match('/^[a-z]*\d+[a-z]*$/', $token) === 1) {
                $tokens[] = $token;
            }
        }

        return $tokens;
    }

    /**
     * Qualifier words present in a title that distinguish sibling product
     * lines (Pro/Pro Max, Fold/Flip, S21/S21+, ...). See VARIANT_WORDS.
     *
     * @return array<int, string>
     */
    private function extractVariantWords(string $title): array
    {
        // A trailing "+" (e.g. "S21+") is a meaningful variant marker
        // distinct from the plain model — spell it out before punctuation
        // stripping erases it.
        $withPlusSpelledOut = preg_replace('/(\w)\+/', '$1 plus', $title) ?? $title;
        $normalized = $this->normalizeTitle($withPlusSpelledOut);

        $tokens = array_values(array_filter(
            explode(' ', $normalized),
            fn (string $t) => in_array($t, self::VARIANT_WORDS, true)
        ));
        sort($tokens);

        return $tokens;
    }

    /**
     * Normalized title with listing-noise words, decimal figures (screen
     * sizes), and color words removed, tokens sorted alphabetically so word
     * reordering between store titles doesn't affect the comparison —
     * `similar_text()` is not token-order-independent the way a fuzzy
     * token-set comparison would be, so sorting is what gives it that
     * property here.
     */
    private function similarityText(string $title): string
    {
        $withoutDecimals = preg_replace('/\b\d+\.\d+\b/', ' ', $title) ?? $title;
        $normalized = $this->normalizeTitle($withoutDecimals);
        $colorPattern = '/^('.implode('|', self::COLOR_WORDS).')$/i';

        $tokens = array_filter(
            explode(' ', $normalized),
            fn (string $t) => $t !== ''
                && ! in_array($t, self::NOISE_WORDS, true)
                && preg_match($colorPattern, $t) !== 1
        );
        sort($tokens);

        return implode(' ', $tokens);
    }

    private function mergeInto(Product $canonical, Product $duplicate): void
    {
        DB::transaction(function () use ($canonical, $duplicate) {
            // product_prices: unique (product_id, store_id) — on collision
            // keep whichever row was checked more recently.
            ProductPrice::where('product_id', $duplicate->id)->get()
                ->each(function (ProductPrice $price) use ($canonical) {
                    $existing = ProductPrice::where('product_id', $canonical->id)
                        ->where('store_id', $price->store_id)
                        ->first();

                    if ($existing) {
                        $priceIsNewer = $price->last_checked_at
                            && (! $existing->last_checked_at || $price->last_checked_at->gt($existing->last_checked_at));
                        if ($priceIsNewer) {
                            $existing->delete();
                            $price->update(['product_id' => $canonical->id]);
                        } else {
                            $price->delete();
                        }

                        return;
                    }

                    $price->update(['product_id' => $canonical->id]);
                });

            // product_reviews: unique (user_id, product_id) — on collision
            // (same user reviewed both) keep the more recent review.
            ProductReview::where('product_id', $duplicate->id)->get()
                ->each(function (ProductReview $review) use ($canonical) {
                    $existing = ProductReview::where('product_id', $canonical->id)
                        ->where('user_id', $review->user_id)
                        ->first();

                    if ($existing) {
                        $reviewIsNewer = $review->created_at
                            && (! $existing->created_at || $review->created_at->gt($existing->created_at));
                        if ($reviewIsNewer) {
                            $existing->delete();
                            $review->update(['product_id' => $canonical->id]);
                        } else {
                            $review->delete();
                        }

                        return;
                    }

                    $review->update(['product_id' => $canonical->id]);
                });

            // user_watchlists: unique (user_id, product_id) — on collision
            // the user already has this product watchlisted either way.
            UserWatchlist::where('product_id', $duplicate->id)->get()
                ->each(function (UserWatchlist $entry) use ($canonical) {
                    $alreadyWatchlisted = UserWatchlist::where('product_id', $canonical->id)
                        ->where('user_id', $entry->user_id)
                        ->exists();

                    if ($alreadyWatchlisted) {
                        $entry->delete();

                        return;
                    }

                    $entry->update(['product_id' => $canonical->id]);
                });

            // price_alerts: no unique constraint — safe to bulk reassign.
            PriceAlert::where('product_id', $duplicate->id)->update(['product_id' => $canonical->id]);

            // product_images: reassign, then make sure only one row stays primary.
            ProductImage::where('product_id', $duplicate->id)->update(['product_id' => $canonical->id]);
            /** @var Collection<int, ProductImage> $primaryImages */
            $primaryImages = ProductImage::where('product_id', $canonical->id)
                ->where('is_primary', true)
                ->get();
            if ($primaryImages->count() > 1) {
                $primaryImages->slice(1)->each(
                    fn (ProductImage $image) => $image->update(['is_primary' => false])
                );
            }

            // Eloquent delete (not raw SQL) so the Searchable trait removes
            // it from Meilisearch and Product::booted()'s `deleted` hook fires.
            $duplicate->delete();

            // That hook only busts the *deleted* product's cache key — the
            // canonical product's prices just changed too.
            Cache::forget("product.detail.{$canonical->slug}");
            // $canonical was loaded via a partial-column select() in
            // handle() — refresh before reindexing so toSearchableArray()
            // sees every column it reads (created_at, description, etc.).
            $canonical->refresh();

            // Self-heal a stale/wrong stored brand now that we know the
            // title-derived one was confident enough to group these two
            // products together in the first place (see effectiveBrand()).
            $derivedBrand = $this->deriveBrandFromTitle($canonical->name);
            if ($derivedBrand !== null && $canonical->brand !== $derivedBrand) {
                $canonical->update(['brand' => $derivedBrand]);
            }

            $canonical->searchable();
        });
    }
}
