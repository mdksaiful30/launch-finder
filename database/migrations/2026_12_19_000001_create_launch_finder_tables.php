<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // নদী বন্দর
        Schema::create('river_ports', function (Blueprint $t) {
            $t->id();
            $t->string('name_bn', 150);
            $t->string('name_en', 150)->nullable();
            $t->string('district', 100)->nullable();
            $t->string('address')->nullable();
            $t->string('phone', 60)->nullable();
            $t->timestamps();
        });

        // ঘাট / লঞ্চঘাট
        Schema::create('ghats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('river_port_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name_bn', 150)->index();
            $t->string('name_en', 150)->nullable();
            $t->string('district', 100)->nullable();
            $t->string('upazila', 100)->nullable();
            $t->string('aliases')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->string('phone', 60)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        // কেন্দ্রীয় ভাড়ার হার (সরকারি প্রজ্ঞাপন) — একটি সক্রিয় থাকবে
        Schema::create('fare_rates', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('memo_no')->nullable();
            $t->date('issued_on')->nullable();
            $t->date('effective_from')->nullable();
            $t->decimal('threshold_km', 8, 2)->default(100);
            $t->decimal('launch_rate_first', 8, 2)->default(3.17);
            $t->decimal('launch_rate_after', 8, 2)->default(2.71);
            $t->decimal('launch_min_fare', 8, 2)->default(35);
            $t->decimal('speed_step_km', 8, 2)->default(10);
            $t->decimal('speed_calm_first', 8, 2)->default(16.35);
            $t->decimal('speed_calm_second', 8, 2)->default(11.77);
            $t->decimal('speed_calm_rest', 8, 2)->default(9.42);
            $t->decimal('speed_rough_first', 8, 2)->default(18.53);
            $t->decimal('speed_rough_rest', 8, 2)->default(16.35);
            $t->string('rounding', 10)->default('round');
            $t->unsignedTinyInteger('disabled_discount_percent')->default(50);
            $t->string('document')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });

        // শ্রেণি ও গুণিতক (ডেক, ২য় ক–ঙ, ১ম ক–ঙ)
        Schema::create('fare_classes', function (Blueprint $t) {
            $t->id();
            $t->string('code', 10)->unique();
            $t->string('group_bn', 50);
            $t->string('name_bn', 120);
            $t->text('description')->nullable();
            $t->decimal('multiplier', 8, 2);
            $t->string('unit', 20)->default('per_person');
            $t->boolean('is_ac')->default(false);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // নৌরুট (Laravel-এর Route facade-এর সাথে নাম না মেলাতে water_routes)
        Schema::create('water_routes', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name_bn');
            $t->string('name_en')->nullable();
            $t->string('category')->index();
            $t->foreignId('origin_ghat_id')->nullable()->constrained('ghats')->nullOnDelete();
            $t->foreignId('destination_ghat_id')->nullable()->constrained('ghats')->nullOnDelete();
            $t->decimal('total_km', 8, 2)->default(0);
            $t->string('source_list')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('route_stops', function (Blueprint $t) {
            $t->id();
            $t->foreignId('water_route_id')->constrained()->cascadeOnDelete();
            $t->foreignId('ghat_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('seq');
            $t->decimal('km_from_origin', 8, 2)->default(0);
            $t->unsignedInteger('printed_deck_fare')->nullable();
            $t->timestamps();
            $t->unique(['water_route_id', 'seq']);
        });

        // সরকারি তালিকায় মুদ্রিত ব্যতিক্রমী ডেক ভাড়া
        Schema::create('fare_overrides', function (Blueprint $t) {
            $t->id();
            $t->foreignId('water_route_id')->constrained()->cascadeOnDelete();
            $t->foreignId('from_ghat_id')->constrained('ghats')->cascadeOnDelete();
            $t->foreignId('to_ghat_id')->constrained('ghats')->cascadeOnDelete();
            $t->foreignId('fare_rate_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('deck_fare');
            $t->string('reason')->nullable();
            $t->timestamps();
        });

        Schema::create('speedboat_routes', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->foreignId('river_port_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name_bn');
            $t->foreignId('from_ghat_id')->nullable()->constrained('ghats')->nullOnDelete();
            $t->foreignId('to_ghat_id')->nullable()->constrained('ghats')->nullOnDelete();
            $t->string('waterway', 10)->default('calm');
            $t->decimal('distance_km', 8, 2)->nullable();
            $t->unsignedInteger('official_fare');
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('operators', function (Blueprint $t) {
            $t->id();
            $t->string('name_bn');
            $t->string('name_en')->nullable();
            $t->string('address')->nullable();
            $t->string('phone', 60)->nullable();
            $t->string('email')->nullable();
            $t->string('website')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('vessels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('operator_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name_bn');
            $t->string('name_en')->nullable();
            $t->string('vessel_type', 20)->default('launch');
            $t->string('registration_no', 80)->nullable();
            $t->unsignedTinyInteger('decks')->nullable();
            $t->unsignedInteger('capacity')->nullable();
            $t->string('cover_image')->nullable();
            $t->text('description')->nullable();
            $t->string('source')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('vessel_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('caption')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('fare_class_vessel', function (Blueprint $t) {
            $t->foreignId('fare_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $t->primary(['fare_class_id', 'vessel_id']);
        });

        Schema::create('schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('water_route_id')->constrained()->cascadeOnDelete();
            $t->foreignId('from_ghat_id')->nullable()->constrained('ghats')->nullOnDelete();
            $t->foreignId('to_ghat_id')->nullable()->constrained('ghats')->nullOnDelete();
            $t->time('departure_time')->nullable();
            $t->string('time_label', 60)->nullable();
            $t->time('arrival_time')->nullable();
            $t->string('frequency', 20)->default('daily');
            $t->string('days', 100)->nullable();
            $t->string('remarks')->nullable();
            $t->string('source')->nullable();
            $t->boolean('is_verified')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('schedule_vessel', function (Blueprint $t) {
            $t->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $t->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->primary(['schedule_id', 'vessel_id']);
        });

        Schema::create('company_fares', function (Blueprint $t) {
            $t->id();
            $t->foreignId('water_route_id')->constrained()->cascadeOnDelete();
            $t->foreignId('vessel_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('operator_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('from_ghat_id')->nullable()->constrained('ghats')->nullOnDelete();
            $t->foreignId('to_ghat_id')->nullable()->constrained('ghats')->nullOnDelete();
            $t->foreignId('fare_class_id')->nullable()->constrained()->nullOnDelete();
            $t->string('label', 120);
            $t->unsignedInteger('amount');
            $t->date('collected_on')->nullable();
            $t->string('source')->nullable();
            $t->string('notes')->nullable();
            $t->boolean('is_published')->default(true);
            $t->timestamps();
        });

        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ghat_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('river_port_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('vessel_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('operator_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('label', 120)->nullable();
            $t->string('person', 120)->nullable();
            $t->string('phone', 60);
            $t->boolean('is_primary')->default(false);
            $t->timestamps();
        });

        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->string('subject');
            $t->text('message');
            $t->string('reporter_name', 120)->nullable();
            $t->string('reporter_phone', 40)->nullable();
            $t->string('page_url')->nullable();
            $t->string('status', 20)->default('new');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['reports', 'contacts', 'company_fares', 'schedule_vessel', 'schedules', 'fare_class_vessel',
            'vessel_images', 'vessels', 'operators', 'speedboat_routes', 'fare_overrides', 'route_stops',
            'water_routes', 'fare_classes', 'fare_rates', 'ghats', 'river_ports'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
