<?php

namespace App\Services\AI;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIAssistantService
{
    protected string $mlServiceUrl;
    protected string $apiKey;

    public function __construct()
    {
        $this->mlServiceUrl = env('ML_SERVICE_URL', 'http://127.0.0.1:8080');
        $this->apiKey = env('ML_SERVICE_API_KEY', 'change-me-secret-key');
    }

    public function askQuestion($user, string $question): array
    {
        $role = strtolower($user->role ?? 'lecturer');
        $contextData = $this->collectContextData($user, $role);

        // Call ML Engine Assistant API endpoint
        $answer = "I'm your AI Attendance Assistant. ";
        try {
            $response = Http::timeout(5)
                ->withToken($this->apiKey)
                ->post("{$this->mlServiceUrl}/api/v1/assistant/query", [
                    'user_id' => $user->id,
                    'user_role' => $role,
                    'question' => $question,
                    'context_data' => $contextData
                ]);

            if ($response->successful()) {
                $resData = $response->json();
                $answer = $resData['answer'] ?? $answer;
            } else {
                $answer .= $this->generateFallbackAnswer($role, $question, $contextData);
            }
        } catch (\Exception $e) {
            Log::warning("AI Assistant endpoint offline, using local fallback: " . $e->getMessage());
            $answer .= $this->generateFallbackAnswer($role, $question, $contextData);
        }

        // Log interaction to ai_interaction_logs
        try {
            DB::table('ai_interaction_logs')->insert([
                'user_id' => $user->id,
                'user_role' => $role,
                'question' => $question,
                'response_summary' => substr($answer, 0, 500),
                'data_scope' => "{$role}_scoped",
                'model_provider' => env('AI_PROVIDER', 'system'),
                'model_name' => env('AI_MODEL', 'assistant-v1'),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning("Failed to log AI interaction: " . $e->getMessage());
        }

        return [
            'question' => $question,
            'answer' => $answer,
            'role' => $role,
            'timestamp' => now()->toIso8601String()
        ];
    }

    protected function collectContextData($user, string $role): array
    {
        if ($role === 'admin') {
            $totalStudents = Student::count();
            $totalSessions = AttendanceSession::count();
            $totalAttendances = Attendance::count();
            $flaggedRecords = DB::table('attendance_ml_predictions')->where('anomaly_level', '!=', 'NORMAL')->count();
            $highRisk = DB::table('student_attendance_risk')->where('risk_level', 'HIGH')->count();

            return [
                'total_students' => $totalStudents,
                'total_sessions' => $totalSessions,
                'total_attendance' => $totalAttendances,
                'flagged_records' => $flaggedRecords,
                'high_risk_students' => $highRisk,
                'attendance_percentage' => $totalSessions > 0 ? round(($totalAttendances / ($totalStudents * max(1, $totalSessions))) * 100, 1) : 100.0,
            ];
        } else {
            // Lecturer Scoped Data
            $courseIds = $user->courses()->pluck('courses.id');
            $totalStudents = DB::table('course_student')->whereIn('course_id', $courseIds)->count();
            $todayAttendances = Attendance::whereHas('session', function($q) use ($user) {
                $q->where('lecturer_id', $user->id);
            })->whereDate('attended_at', now()->toDateString())->count();

            $flaggedRecords = Attendance::whereHas('session', function($q) use ($user) {
                $q->where('lecturer_id', $user->id);
            })->where('status', 'flagged')->count();

            return [
                'assigned_courses' => $courseIds->count(),
                'total_students' => $totalStudents,
                'today_attendance' => $todayAttendances,
                'flagged_records' => $flaggedRecords,
                'attendance_percentage' => $totalStudents > 0 ? round(($todayAttendances / max(1, $totalStudents)) * 100, 1) : 0,
            ];
        }
    }

    protected function generateFallbackAnswer(string $role, string $question, array $data): string
    {
        $q = strtolower($question);
        if (str_contains($q, 'attend') || str_contains($q, 'today') || str_contains($q, 'present')) {
            $total = $data['today_attendance'] ?? $data['total_attendance'] ?? 0;
            $pct = $data['attendance_percentage'] ?? 0;
            return "Based on your {$role} scope, total attendance is {$total} with an average attendance rate of {$pct}%.";
        } elseif (str_contains($q, 'flag') || str_contains($q, 'anomal') || str_contains($q, 'suspicious')) {
            $flagged = $data['flagged_records'] ?? 0;
            return "There are currently {$flagged} attendance records flagged for review due to location or Wi-Fi anomalies.";
        } else {
            return "Your {$role} dashboard summary: Total students: " . ($data['total_students'] ?? 0) . ", Flagged submissions: " . ($data['flagged_records'] ?? 0) . ". All checks are up to date.";
        }
    }
}
