<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            if (!Schema::hasColumn('rooms', 'room_number')) {
                $table->string('room_number')->nullable()->after('name');
            }
            if (!Schema::hasColumn('rooms', 'location_name')) {
                $table->string('location_name')->nullable()->after('floor');
            }
            if (!Schema::hasColumn('rooms', 'osm_id')) {
                $table->string('osm_id')->nullable()->after('longitude');
            }
            if (!Schema::hasColumn('rooms', 'osm_type')) {
                $table->string('osm_type')->nullable()->after('osm_id');
            }
        });

        if (!Schema::hasTable('room_location_history')) {
            Schema::create('room_location_history', function (Blueprint $table) {
                $table->id();
                $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade');
                $table->decimal('old_latitude', 10, 8)->nullable();
                $table->decimal('old_longitude', 11, 8)->nullable();
                $table->decimal('new_latitude', 10, 8);
                $table->decimal('new_longitude', 11, 8);
                $table->foreignId('changed_by')->nullable()->constrained('users')->onDelete('set null');
                $table->string('reason')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('room_location_history');
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['room_number', 'location_name', 'osm_id', 'osm_type']);
        });
    }
};
