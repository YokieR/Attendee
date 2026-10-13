<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Drop legacy foreign key constraint referencing users(id)
        try {
            DB::statement("ALTER TABLE attendances DROP CONSTRAINT IF EXISTS attendances_user_id_foreign");
            DB::statement("ALTER TABLE attendances DROP CONSTRAINT IF EXISTS attendances_student_id_foreign");
        } catch (\Exception $e) {
            // Ignore constraint drop failure if not present
        }

        // Add correct foreign key constraint referencing students(id)
        Schema::table('attendances', function (Blueprint $table) {
            if (Schema::hasTable('students')) {
                $table->foreign('student_id')
                      ->references('id')
                      ->on('students')
                      ->onDelete('cascade');
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            try {
                $table->dropForeign(['student_id']);
            } catch (\Exception $e) {}
        });
    }
};
