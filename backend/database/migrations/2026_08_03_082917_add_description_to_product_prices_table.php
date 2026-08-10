<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('product_prices', function (Blueprint $table) {
            // This store's own scraped description text for this specific
            // listing — distinct from products.description, which is set
            // once from whichever store's listing created the product row
            // and never updated afterward. Having each store's text lets
            // ProductCopywriterService synthesize an AI description from
            // multiple sources instead of just the first one scraped.
            $table->text('description')->nullable()->after('product_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_prices', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
