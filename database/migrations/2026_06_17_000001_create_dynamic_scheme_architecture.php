<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('timezone')->default('Europe/Sarajevo');
            $table->timestamps();

            $table->unique(['organization_id', 'slug']);
        });

        Schema::create('scheme_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['venue_id', 'slug']);
        });

        Schema::create('scheme_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('copied_from_version_id')->nullable()->constrained('scheme_versions')->nullOnDelete();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('name');
            $table->string('status')->default('draft');
            $table->unsignedInteger('canvas_width')->default(1200);
            $table->unsignedInteger('canvas_height')->default(800);
            $table->string('renderer_type')->default('svg');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['scheme_template_id', 'version_number']);
        });

        Schema::create('scheme_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_version_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('color')->default('#3155d4');
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['scheme_version_id', 'name']);
        });

        Schema::create('scheme_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_version_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scheme_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('legacy_table_id')->nullable()->constrained('tables')->nullOnDelete();
            $table->string('stable_key');
            $table->string('label');
            $table->string('type')->default('table');
            $table->unsignedInteger('capacity')->default(4);
            $table->boolean('is_reservable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->json('geometry');
            $table->json('style')->nullable();
            $table->timestamps();

            $table->unique(['scheme_version_id', 'stable_key']);
        });

        Schema::create('scheme_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_version_id')->constrained()->cascadeOnDelete();
            $table->string('stable_key');
            $table->string('type');
            $table->string('label')->nullable();
            $table->json('geometry');
            $table->json('style')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['scheme_version_id', 'stable_key']);
        });

        Schema::create('venue_scheme_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scheme_version_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedTinyInteger('start_month');
            $table->unsignedTinyInteger('start_day');
            $table->unsignedTinyInteger('end_month');
            $table->unsignedTinyInteger('end_day');
            $table->unsignedInteger('priority')->default(0);
            $table->timestamps();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('venue_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('scheme_version_id')->nullable()->after('venue_id')->constrained()->nullOnDelete();
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('scheme_item_id')->nullable()->after('table_id')->constrained()->nullOnDelete();
            $table->unique(['event_id', 'scheme_item_id'], 'event_scheme_item_unique');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropUnique('event_scheme_item_unique');
            $table->dropConstrainedForeignId('scheme_item_id');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('scheme_version_id');
            $table->dropConstrainedForeignId('venue_id');
        });

        Schema::dropIfExists('venue_scheme_rules');
        Schema::dropIfExists('scheme_elements');
        Schema::dropIfExists('scheme_items');
        Schema::dropIfExists('scheme_zones');
        Schema::dropIfExists('scheme_versions');
        Schema::dropIfExists('scheme_templates');
        Schema::dropIfExists('venues');
        Schema::dropIfExists('organizations');
    }
};
