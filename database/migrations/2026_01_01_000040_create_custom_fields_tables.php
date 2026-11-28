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
        Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->string('target_type', 50); // entry, theme, global
            $table->string('field_key', 100);
            $table->string('field_type', 50); // text, textarea, media, repeater, relation
            $table->json('validation_rules')->nullable();
            $table->boolean('is_translatable')->default(true);
            $table->timestamps();

            $table->unique(['target_type', 'field_key']);
        });

        Schema::create('custom_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custom_field_id')->constrained('custom_fields')->cascadeOnDelete();
            $table->foreignId('entry_id')->constrained('entries')->cascadeOnDelete();
            $table->string('locale', 10)->nullable();
            $table->longText('value')->nullable();
            $table->timestamps();

            $table->index(['custom_field_id', 'entry_id', 'locale']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_field_values');
        Schema::dropIfExists('custom_fields');
    }
};
