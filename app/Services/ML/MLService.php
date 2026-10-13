<?php

namespace App\Services\ML;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MLService
{
    protected string $baseUrl;
    protected string $apiKey;

    public function __construct()
    {
        $this->baseUrl = env('ML_SERVICE_URL', 'http://127.0.0.1:8080');
        $this->apiKey = env('ML_SERVICE_API_KEY', 'change-me-secret-key');
    }

    public function getHealth(): array
    {
        try {
            $response = Http::timeout(3)->get("{$this->baseUrl}/health");
            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::warning("ML Service Health Check Failed: " . $e->getMessage());
        }
        return ['status' => 'offline', 'service' => 'attendance-ml', 'models' => []];
    }

    public function predictAnomaly(int $attendanceId, array $features): ?array
    {
        try {
            $response = Http::timeout(5)
                ->withToken($this->apiKey)
                ->post("{$this->baseUrl}/api/v1/anomaly/predict", [
                    'attendance_id' => $attendanceId,
                    'features' => $features
                ]);

            if ($response->successful()) {
                return $response->json();
            }
            Log::error("ML Anomaly Prediction Error: " . $response->body());
        } catch (\Exception $e) {
            Log::error("ML Service Exception (predictAnomaly): " . $e->getMessage());
        }
        return null;
    }

    public function predictRisk(int $studentId, ?int $semesterId, array $features): ?array
    {
        try {
            $response = Http::timeout(5)
                ->withToken($this->apiKey)
                ->post("{$this->baseUrl}/api/v1/risk/predict", [
                    'student_id' => $studentId,
                    'semester_id' => $semesterId,
                    'features' => $features
                ]);

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::error("ML Service Exception (predictRisk): " . $e->getMessage());
        }
        return null;
    }

    public function predictBatchRisk(array $studentsList): ?array
    {
        try {
            $response = Http::timeout(10)
                ->withToken($this->apiKey)
                ->post("{$this->baseUrl}/api/v1/risk/predict-batch", [
                    'students' => $studentsList
                ]);

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::error("ML Service Exception (predictBatchRisk): " . $e->getMessage());
        }
        return null;
    }
}
