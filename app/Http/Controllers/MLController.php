<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Student;
use App\Services\ML\MLService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MLController extends Controller
{
    protected MLService $mlService;

    public function __construct(MLService $mlService)
    {
        $this->mlService = $mlService;
    }

    public function getHealth()
    {
        return response()->json($this->mlService->getHealth());
    }

    public function getAnomalies(Request $request)
    {
        $user = $request->user();
        $query = DB::table('attendance_ml_predictions')
            ->join('attendances', 'attendance_ml_predictions.attendance_id', '=', 'attendances.id')
            ->join('students', 'attendances.student_id', '=', 'students.id')
            ->join('attendance_sessions', 'attendances.session_id', '=', 'attendance_sessions.id')
            ->join('courses', 'attendance_sessions.course_id', '=', 'courses.id')
            ->select(
                'attendance_ml_predictions.*',
                'students.full_name as student_name',
                'students.registration_number',
                'courses.name as course_name',
                'courses.course_code',
                'attendances.attended_at',
                'attendances.status as attendance_status'
            );

        if ($user->role === 'lecturer') {
            $query->where('attendance_sessions.lecturer_id', $user->id);
        }

        if ($request->filled('level')) {
            $query->where('attendance_ml_predictions.anomaly_level', $request->level);
        }

        $records = $query->orderBy('attendance_ml_predictions.anomaly_score', 'desc')->paginate(15);
        return response()->json($records);
    }

    public function getAnomalyDetails($id)
    {
        $prediction = DB::table('attendance_ml_predictions')
            ->where('attendance_id', $id)
            ->first();

        $features = DB::table('attendance_ml_features')
            ->where('attendance_id', $id)
            ->first();

        $attendance = Attendance::with(['student', 'session.course', 'session.lecturer'])->find($id);

        if (!$attendance) {
            return response()->json(['message' => 'Attendance record not found'], 404);
        }

        return response()->json([
            'attendance' => $attendance,
            'prediction' => $prediction,
            'features' => $features
        ]);
    }

    public function getRiskStudents(Request $request)
    {
        $user = $request->user();
        $query = DB::table('student_attendance_risk')
            ->join('students', 'student_attendance_risk.student_id', '=', 'students.id')
            ->select(
                'student_attendance_risk.*',
                'students.full_name as student_name',
                'students.registration_number',
                'students.programme',
                'students.department'
            );

        if ($user->role === 'lecturer') {
            $courseIds = $user->courses()->pluck('courses.id');
            $query->whereIn('students.id', function($q) use ($courseIds) {
                $q->select('student_id')->from('course_student')->whereIn('course_id', $courseIds);
            });
        }

        if ($request->filled('risk_level')) {
            $query->where('student_attendance_risk.risk_level', $request->risk_level);
        }

        $records = $query->orderBy('student_attendance_risk.risk_score', 'desc')->paginate(15);
        return response()->json($records);
    }

    public function getAttendanceAnalytics(Request $request)
    {
        $user = $request->user();

        $totalPredictions = DB::table('attendance_ml_predictions')->count();
        $normalCount = DB::table('attendance_ml_predictions')->where('anomaly_level', 'NORMAL')->count();
        $lowCount = DB::table('attendance_ml_predictions')->where('anomaly_level', 'LOW')->count();
        $mediumCount = DB::table('attendance_ml_predictions')->where('anomaly_level', 'MEDIUM')->count();
        $highCount = DB::table('attendance_ml_predictions')->where('anomaly_level', 'HIGH')->count();
        $criticalCount = DB::table('attendance_ml_predictions')->where('anomaly_level', 'CRITICAL')->count();

        $lowRiskCount = DB::table('student_attendance_risk')->where('risk_level', 'LOW')->count();
        $medRiskCount = DB::table('student_attendance_risk')->where('risk_level', 'MEDIUM')->count();
        $highRiskCount = DB::table('student_attendance_risk')->where('risk_level', 'HIGH')->count();

        return response()->json([
            'anomalies_summary' => [
                'total' => $totalPredictions,
                'normal' => $normalCount,
                'low' => $lowCount,
                'medium' => $mediumCount,
                'high' => $highCount,
                'critical' => $criticalCount,
            ],
            'risk_summary' => [
                'low' => $lowRiskCount,
                'medium' => $medRiskCount,
                'high' => $highRiskCount,
            ]
        ]);
    }
}
