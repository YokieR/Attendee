<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            if (!Schema::hasColumn('rooms', 'wifi_identifier')) {
                $table->string('wifi_identifier')->nullable()->after('description');
            }
            if (!Schema::hasColumn('rooms', 'wifi_identifier_type')) {
                $table->string('wifi_identifier_type')->default('BSSID')->after('wifi_identifier');
            }
            if (!Schema::hasColumn('rooms', 'wifi_name')) {
                $table->string('wifi_name')->nullable()->after('wifi_identifier_type');
            }
            if (!Schema::hasColumn('rooms', 'wifi_enabled')) {
                $table->boolean('wifi_enabled')->default(true)->after('wifi_name');
            }
        });

        if (!Schema::hasTable('room_wifi_access_points')) {
            Schema::create('room_wifi_access_points', function (Blueprint $table) {
                $table->id();
                $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade');
                $table->string('wifi_identifier'); // Normalized BSSID / UUID
                $table->string('wifi_identifier_type')->default('BSSID'); // BSSID, UUID
                $table->string('wifi_name')->nullable(); // SSID (e.g. DeKUT-WiFi)
                $table->string('status')->default('active'); // active, inactive
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('room_wifi_access_points');
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['wifi_identifier', 'wifi_identifier_type', 'wifi_name', 'wifi_enabled']);
        });
    }
};
