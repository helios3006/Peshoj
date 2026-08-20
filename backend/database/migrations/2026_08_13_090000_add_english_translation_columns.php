<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * English translations live in sibling columns rather than a separate
 * translations table: the site serves exactly two languages, every read path
 * needs the translation alongside the row it belongs to, and a join per
 * product listing would cost more than the column width saves. If a third
 * language is ever added, these become the migration source for a proper
 * translations table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name');
            $table->text('description_en')->nullable()->after('description');
            $table->json('ai_description_en')->nullable()->after('ai_description');
            $table->timestamp('translated_at')->nullable();

            // The scraper-pipeline pass selects untranslated rows by this
            // column on a 76k-row table, so it needs an index.
            $table->index('translated_at');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name');
            $table->text('description_en')->nullable()->after('description');
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->text('description_en')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['translated_at']);
            $table->dropColumn(['name_en', 'description_en', 'ai_description_en', 'translated_at']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['name_en', 'description_en']);
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['description_en']);
        });
    }
};
