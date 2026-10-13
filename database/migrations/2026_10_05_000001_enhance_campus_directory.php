<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buildings', function (Blueprint $table) {
            if (!Schema::hasColumn('buildings', 'slug')) {
                $table->string('slug')->nullable()->index();
            }
            if (!Schema::hasColumn('buildings', 'category')) {
                $table->string('category')->default('academic_block'); // library, academic_block, laboratory, administration, office
            }
            if (!Schema::hasColumn('buildings', 'aliases')) {
                $table->text('aliases')->nullable(); // JSON or comma-separated string of alternative search names
            }
            if (!Schema::hasColumn('buildings', 'latitude')) {
                $table->decimal('latitude', 10, 8)->nullable();
            }
            if (!Schema::hasColumn('buildings', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable();
            }
            if (!Schema::hasColumn('buildings', 'boundary_geojson')) {
                $table->text('boundary_geojson')->nullable();
            }
            if (!Schema::hasColumn('buildings', 'is_verified')) {
                $table->boolean('is_verified')->default(false);
            }
            if (!Schema::hasColumn('buildings', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (!Schema::hasColumn('buildings', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');
            }
            if (!Schema::hasColumn('buildings', 'verified_at')) {
                $table->timestamp('verified_at')->nullable();
            }
        });

        Schema::table('rooms', function (Blueprint $table) {
            if (!Schema::hasColumn('rooms', 'building_id')) {
                $table->foreignId('building_id')->nullable()->constrained('buildings')->onDelete('set null');
            }
            if (!Schema::hasColumn('rooms', 'room_code')) {
                $table->string('room_code')->nullable();
            }
            if (!Schema::hasColumn('rooms', 'room_type')) {
                $table->string('room_type')->default('lecture_hall'); // lecture_hall, laboratory, office, library_hall
            }
            if (!Schema::hasColumn('rooms', 'is_verified')) {
                $table->boolean('is_verified')->default(false);
            }
            if (!Schema::hasColumn('rooms', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');
            }
            if (!Schema::hasColumn('rooms', 'verified_at')) {
                $table->timestamp('verified_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['building_id', 'room_code', 'room_type', 'is_verified', 'verified_by', 'verified_at']);
        });

        Schema::table('buildings', function (Blueprint $table) {
            $table->dropColumn(['slug', 'category', 'aliases', 'latitude', 'longitude', 'boundary_geojson', 'is_verified', 'is_active', 'verified_by', 'verified_at']);
        });
    }
};
