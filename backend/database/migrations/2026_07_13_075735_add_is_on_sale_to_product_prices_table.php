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
            $table->boolean('is_on_sale')
                ->storedAs('original_price is not null and price < original_price')
                ->after('original_price');
        });

        Schema::table('product_prices', function (Blueprint $table) {
            $table->index(['is_on_sale', 'last_checked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_prices', function (Blueprint $table) {
            $table->dropIndex(['is_on_sale', 'last_checked_at']);
            $table->dropColumn('is_on_sale');
        });
    }
};
