<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend buildings and rooms tables to support the verified campus directory.
     *
     * Buildings gain: slug, category, aliases, lat/lng, boundary GeoJSON,
     * verification workflow fields, and active/inactive flag.
     *
     * Rooms gain: building_id FK (alongside the legacy string column),
     * room_type, is_verified, and is_active flag.
     */
    public function up(): void
    {
        // ── Buildings ──────────────────────────────────────────────────────────
        Schema::table('buildings', function (Blueprint $table) {
            if (!Schema::hasColumn('buildings', 'slug')) {
                $table->string('slug')->nullable()->unique()->after('name');
            }
            if (!Schema::hasColumn('buildings', 'building_code')) {
                $table->string('building_code')->nullable()->after('code');
            }
            if (!Schema::hasColumn('buildings', 'category')) {
                // library | academic_block | laboratory | administration | hostel | sports | other
                $table->string('category')->default('academic_block')->after('building_code');
            }
            if (!Schema::hasColumn('buildings', 'aliases')) {
                // JSON array of alternative names, e.g. ["Batian","BL"]
                $table->json('aliases')->nullable()->after('category');
            }
            if (!Schema::hasColumn('buildings', 'latitude')) {
                $table->decimal('latitude', 10, 8)->nullable()->after('aliases');
            }
            if (!Schema::hasColumn('buildings', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('buildings', 'boundary_geojson')) {
                // Optional building footprint stored as a GeoJSON FeatureCollection string
                $table->text('boundary_geojson')->nullable()->after('longitude');
            }
            if (!Schema::hasColumn('buildings', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('boundary_geojson');
            }
            if (!Schema::hasColumn('buildings', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('is_verified');
            }
            if (!Schema::hasColumn('buildings', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()
                    ->constrained('users')->nullOnDelete()
                    ->after('is_active');
            }
            if (!Schema::hasColumn('buildings', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('verified_by');
            }
        });

        // ── Rooms ──────────────────────────────────────────────────────────────
        Schema::table('rooms', function (Blueprint $table) {
            // Add building_id FK while preserving legacy building string column
            if (!Schema::hasColumn('rooms', 'building_id')) {
                $table->foreignId('building_id')->nullable()
                    ->constrained('buildings')->nullOnDelete()
                    ->after('id');
            }
            if (!Schema::hasColumn('rooms', 'room_type')) {
                // lecture_hall | lab | office | library | study_room | other
                $table->string('room_type')->default('lecture_hall')->after('floor');
            }
            if (!Schema::hasColumn('rooms', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('room_type');
            }
            if (!Schema::hasColumn('rooms', 'is_active')) {
                // Mirror of status='active' but boolean for cleaner queries
                $table->boolean('is_active')->default(true)->after('is_verified');
            }
        });

        // Index for common campus search queries
        Schema::table('buildings', function (Blueprint $table) {
            // GIN index not available in Blueprint; add via raw SQL for the aliases JSON column
        });
        \DB::statement('CREATE INDEX IF NOT EXISTS idx_buildings_is_active ON buildings(is_active)');
        \DB::statement('CREATE INDEX IF NOT EXISTS idx_buildings_is_verified ON buildings(is_verified)');
        \DB::statement('CREATE INDEX IF NOT EXISTS idx_rooms_building_id ON rooms(building_id)');
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            if (Schema::hasColumn('rooms', 'building_id')) {
                $table->dropForeign(['building_id']);
                $table->dropColumn(['building_id', 'room_type', 'is_verified', 'is_active']);
            }
        });

        Schema::table('buildings', function (Blueprint $table) {
            $columns = ['slug', 'building_code', 'category', 'aliases', 'latitude', 'longitude',
                        'boundary_geojson', 'is_verified', 'is_active', 'verified_by', 'verified_at'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('buildings', $col)) {
                    if ($col === 'verified_by') {
                        $table->dropForeign(['verified_by']);
                    }
                    $table->dropColumn($col);
                }
            }
        });
    }
};
