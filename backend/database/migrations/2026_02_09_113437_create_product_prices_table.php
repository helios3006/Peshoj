<?php

use App\Enums\ProductCondition;
use App\Enums\StockStatus;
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
        Schema::create('product_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->onDelete('cascade');
            $table->foreignId('store_id')->constrained()->onDelete('cascade');
            $table->foreignId('currency_id')->constrained();
            $table->decimal('price', 10, 2);
            $table->decimal('original_price', 10, 2)->nullable(); // If on sale
            $table->string('product_url'); // URL to product on store
            $table->enum('stock_status', array_column(StockStatus::cases(), 'value'))->default(StockStatus::UNKNOWN->value);
            $table->enum('condition', array_column(ProductCondition::cases(), 'value'))->default(ProductCondition::NEW->value);
            $table->boolean('is_available')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            // Unique constraint: one price per variant per store
            $table->unique(['product_variant_id', 'store_id']);
            $table->index(['product_variant_id', 'price']);
            $table->index('store_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_prices');
    }
};
