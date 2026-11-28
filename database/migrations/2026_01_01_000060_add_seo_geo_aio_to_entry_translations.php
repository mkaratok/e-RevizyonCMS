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
        Schema::table('entry_translations', function (Blueprint $table) {
            // SEO Advanced
            $table->string('canonical_url', 500)->nullable()->after('seo_keywords');
            $table->string('og_image', 500)->nullable()->after('canonical_url');
            $table->string('schema_type', 50)->default('WebPage')->after('og_image'); // WebPage, Article, LocalBusiness, FAQPage
            $table->string('robots', 50)->default('index, follow')->after('schema_type');

            // GEO Targeting & Local SEO
            $table->string('geo_region', 50)->nullable()->after('robots'); // e.g. TR-34, US-CA
            $table->string('geo_placename', 100)->nullable()->after('geo_region'); // e.g. İstanbul, San Francisco
            $table->string('geo_latitude', 30)->nullable()->after('geo_placename'); // e.g. 41.078440
            $table->string('geo_longitude', 30)->nullable()->after('geo_latitude'); // e.g. 29.012520

            // AIO (AI Engine Optimization / SGE / SearchGPT)
            $table->text('ai_summary')->nullable()->after('geo_longitude'); // Concise, factual direct answer for LLMs
            $table->json('faq_items')->nullable()->after('ai_summary'); // FAQ Q&A list for FAQPage schema
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entry_translations', function (Blueprint $table) {
            $table->dropColumn([
                'canonical_url',
                'og_image',
                'schema_type',
                'robots',
                'geo_region',
                'geo_placename',
                'geo_latitude',
                'geo_longitude',
                'ai_summary',
                'faq_items',
            ]);
        });
    }
};
