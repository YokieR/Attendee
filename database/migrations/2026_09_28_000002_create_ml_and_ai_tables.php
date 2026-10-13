<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. ML Predictions
        Schema::create('attendance_ml_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendances')->onDelete('cascade');
            $table->string('model_version')->default('1.0.0');
            $table->double('anomaly_score')->default(0.0);
            $table->string('anomaly_level')->default('NORMAL'); // NORMAL, LOW, MEDIUM, HIGH, CRITICAL
            $table->string('anomaly_prediction')->default('NORMAL');
            $table->double('confidence')->default(1.0);
            $table->timestamp('prediction_timestamp')->useCurrent();
            $table->timestamps();
        });

        // 2. ML Features
        Schema::create('attendance_ml_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendances')->onDelete('cascade');
            $table->double('gps_distance')->nullable();
            $table->double('gps_accuracy')->nullable();
            $table->boolean('wifi_match')->default(true);
            $table->boolean('device_match')->default(true);
            $table->integer('attendance_hour')->default(10);
            $table->integer('attendance_day_of_week')->default(1);
            $table->double('student_attendance_rate')->default(1.0);
            $table->double('student_absence_rate')->default(0.0);
            $table->double('student_late_rate')->default(0.0);
            $table->double('recent_attendance_rate')->default(1.0);
            $table->integer('recent_absence_count')->default(0);
            $table->integer('session_submission_delay')->default(0);
            $table->integer('device_change_count')->default(0);
            $table->integer('wifi_change_count')->default(0);
            $table->timestamps();
        });

        // 3. Student Attendance Risk
        Schema::create('student_attendance_risk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->unsignedBigInteger('semester_id')->nullable();
            $table->double('attendance_rate')->default(1.0);
            $table->double('absence_rate')->default(0.0);
            $table->double('late_rate')->default(0.0);
            $table->double('recent_attendance_rate')->default(1.0);
            $table->string('attendance_trend')->default('STABLE'); // STABLE, IMPROVING, DECLINING
            $table->double('risk_score')->default(0.0);
            $table->string('risk_level')->default('LOW'); // LOW, MEDIUM, HIGH, INSUFFICIENT_DATA
            $table->string('model_version')->default('1.0.0');
            $table->timestamp('prediction_timestamp')->useCurrent();
            $table->timestamps();
        });

        // 4. ML Model Versions
        Schema::create('ml_model_versions', function (Blueprint $table) {
            $table->id();
            $table->string('model_name');
            $table->string('model_type');
            $table->string('version');
            $table->string('training_dataset_version')->nullable();
            $table->string('algorithm');
            $table->string('feature_version')->default('1.0');
            $table->text('metrics_json')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status')->default('PRODUCTION'); // TRAINING, VALIDATED, PRODUCTION, RETIRED, FAILED
            $table->timestamp('trained_at')->nullable();
            $table->timestamps();
        });

        // 5. ML Prediction Logs
        Schema::create('ml_prediction_logs', function (Blueprint $table) {
            $table->id();
            $table->string('model_name');
            $table->string('model_version')->default('1.0.0');
            $table->string('entity_type')->default('attendance');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('request_id')->nullable();
            $table->text('prediction')->nullable();
            $table->double('score')->nullable();
            $table->integer('processing_time_ms')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        // 6. AI Interaction Logs
        Schema::create('ai_interaction_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_role')->default('lecturer');
            $table->text('question');
            $table->text('response_summary')->nullable();
            $table->string('data_scope')->nullable();
            $table->string('model_provider')->default('system');
            $table->string('model_name')->default('assistant-v1');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_interaction_logs');
        Schema::dropIfExists('ml_prediction_logs');
        Schema::dropIfExists('ml_model_versions');
        Schema::dropIfExists('student_attendance_risk');
        Schema::dropIfExists('attendance_ml_features');
        Schema::dropIfExists('attendance_ml_predictions');
    }
};
