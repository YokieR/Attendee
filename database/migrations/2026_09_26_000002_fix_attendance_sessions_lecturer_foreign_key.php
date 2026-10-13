<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table) {
            try {
                $table->dropForeign('attendance_sessions_lecturer_id_foreign');
            } catch (\Exception $e) {
                // Ignore if foreign key name is different
            }
        });

        Schema::table('attendance_sessions', function (Blueprint $table) {
            if (Schema::hasTable('lecturers')) {
                $table->foreign('lecturer_id')
                      ->references('id')
                      ->on('lecturers')
                      ->onDelete('cascade');
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table) {
            try {
                $table->dropForeign(['lecturer_id']);
            } catch (\Exception $e) {}

            $table->foreign('lecturer_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('cascade');
        });
    }
};
