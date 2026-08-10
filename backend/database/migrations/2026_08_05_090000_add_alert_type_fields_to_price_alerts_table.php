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
        Schema::table('price_alerts', function (Blueprint $table) {
            // 'target_price': one-time, deactivates once the target is hit (existing behavior).
            // 'price_drop': repeating — notifies every time the price drops by at
            // least min_price_reduction since the last notification.
            $table->string('alert_type')->default('target_price')->after('condition');
            $table->decimal('min_price_reduction', 10, 2)->nullable()->after('target_price');
            // Price at the moment the alert was created — display-only, never
            // recalculated, so the user can see how much the price has moved
            // since they set the alert up.
            $table->decimal('starting_price', 10, 2)->nullable()->after('min_price_reduction');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('price_alerts', function (Blueprint $table) {
            $table->dropColumn(['alert_type', 'min_price_reduction', 'starting_price']);
        });
    }
};
