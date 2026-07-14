<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One-time data cleanup: deactivate products that ended up in the "kompjutera"
 * subcategory due to overly broad store-category mappings in sites.yaml.
 *
 * american-pc.com: their WooCommerce "pcs" category contains cameras, projectors,
 * streaming devices, etc. Matched products are deactivated via keyword exclusion.
 *
 * lv4tech.com: mapped to "electronics" (far too broad). All 9 products scraped
 * from that mapping are unrelated to computers and are deactivated in full.
 *
 * Both stores' sites.yaml entries have been corrected to prevent recurrence.
 */
return new class extends Migration
{
    private const AMERICAN_PC_EXCLUDE_KEYWORDS = [
        'camera', 'webcam', 'dashcam', 'instax',
        'projector',
        'fire tv', 'android tv', 'tv box', 'tv stick',
        'roku', 'chromecast', 'streaming',
        'mirroring',
    ];

    public function up(): void
    {
        $kompjuteraId = DB::table('categories')->where('slug', 'kompjutera')->value('id');
        if (! $kompjuteraId) {
            return;
        }

        // 1. Deactivate ALL lv4tech.com products in kompjutera.
        //    Their "electronics" slug was too broad — every product scraped is wrong.
        $lv4techIds = DB::table('products as p')
            ->join('product_prices as pp', 'p.id', '=', 'pp.product_id')
            ->join('stores as s', 'pp.store_id', '=', 's.id')
            ->where('p.category_id', $kompjuteraId)
            ->where('s.slug', 'lv4tech-com')
            ->pluck('p.id')
            ->unique();

        if ($lv4techIds->isNotEmpty()) {
            DB::table('products')
                ->whereIn('id', $lv4techIds)
                ->update(['is_active' => false]);
        }

        // 2. Deactivate american-pc.com products in kompjutera whose names match
        //    any of the exclusion keywords (same list as sites.yaml).
        $americanPcIds = DB::table('products as p')
            ->join('product_prices as pp', 'p.id', '=', 'pp.product_id')
            ->join('stores as s', 'pp.store_id', '=', 's.id')
            ->where('p.category_id', $kompjuteraId)
            ->where('s.slug', 'american-pc-com')
            ->pluck('p.id', 'p.name')
            ->filter(function ($id, $name) {
                $lower = mb_strtolower($name);
                foreach (self::AMERICAN_PC_EXCLUDE_KEYWORDS as $kw) {
                    if (str_contains($lower, $kw)) {
                        return true;
                    }
                }
                return false;
            });

        if ($americanPcIds->isNotEmpty()) {
            DB::table('products')
                ->whereIn('id', $americanPcIds->values())
                ->update(['is_active' => false]);
        }
    }

    public function down(): void
    {
        // Intentionally empty — restoring these products requires a re-scrape.
    }
};
