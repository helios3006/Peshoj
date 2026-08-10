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
        Schema::table('stores', function (Blueprint $table) {
            $table->string('integration_type')->default('scraper')->after('scraping_priority');
            $table->string('api_base_url')->nullable()->after('integration_type');
            $table->text('api_key')->nullable()->after('api_base_url');
            $table->text('webhook_secret')->nullable()->after('api_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['integration_type', 'api_base_url', 'api_key', 'webhook_secret']);
        });
    }
};
