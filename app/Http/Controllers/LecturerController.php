<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LecturerController extends Controller
{
    /**
     * GET /api/lecturer/dashboard
     * Answers: "What is happening with my classes and attendance?"
     */
    public function getDashboardStats(Request $request)
    {
        try {
            $lecturer = $request->user();
            $lecturerId = $lecturer->id;

            // Summary
            $courseIds = $lecturer->courses()->pluck('courses.id');
            $totalStudents = DB::table('course_student')->whereIn('course_id', $courseIds)->count();
            if ($totalStudents === 0) {
                $totalStudents = Student::count();
            }

            $activeSession = AttendanceSession::where('lecturer_id', $lecturerId)
                ->where('is_active', true)
                ->where('expires_at', '>', now())
                ->with('course')
                ->first();

            $activeSessionsCount = $activeSession ? 1 : 0;

            $totalAttendancesToday = Attendance::whereHas('session', function($q) use ($lecturerId) {
                    $q->where('lecturer_id', $lecturerId);
                })
                ->whereDate('attended_at', now()->toDateString())
                ->count();

            $totalExpectedToday = DB::table('course_student')
                ->whereIn('course_id', AttendanceSession::where('lecturer_id', $lecturerId)
                    ->whereDate('start_time', now()->toDateString())
                    ->pluck('course_id'))
                ->count();

            $percentageToday = $totalExpectedToday > 0 ? ($totalAttendancesToday / $totalExpectedToday) * 100 : 0;

            $flaggedCount = Attendance::whereHas('session', function($q) use ($lecturerId) {
                    $q->where('lecturer_id', $lecturerId);
                })
                ->where('attendances.status', 'flagged')
                ->count();

            // Today's Breakdown
            $todayPresent = Attendance::whereHas('session', function($q) use ($lecturerId) {
                    $q->where('lecturer_id', $lecturerId);
                })
                ->whereDate('attended_at', now()->toDateString())
                ->whereIn('attendances.status', ['present', 'verified'])
                ->count();

            $todayLate = Attendance::whereHas('session', function($q) use ($lecturerId) {
                    $q->where('lecturer_id', $lecturerId);
                })
                ->whereDate('attended_at', now()->toDateString())
                ->where('attendances.status', 'late')
                ->count();

            $todayFlagged = Attendance::whereHas('session', function($q) use ($lecturerId) {
                    $q->where('lecturer_id', $lecturerId);
                })
                ->whereDate('attended_at', now()->toDateString())
                ->where('attendances.status', 'flagged')
                ->count();

            $todayAbsent = max(0, $totalExpectedToday - ($todayPresent + $todayLate));

            return response()->json([
                'lecturer' => [
                    'name' => $lecturer->name
                ],
                'summary' => [
                    'assigned_courses' => $courseIds->count(),
                    'total_students' => $totalStudents,
                    'active_sessions' => $activeSessionsCount,
                    'today_attendance' => $totalAttendancesToday,
                    'today_attendance_percentage' => round($percentageToday, 1),
                    'flagged_records' => $flaggedCount,
                ],
                'today' => [
                    'present' => $todayPresent,
                    'late' => $todayLate,
                    'absent' => $todayAbsent,
                    'flagged' => $todayFlagged,
                ],
                'active_session' => $activeSession ? [
                    'id' => $activeSession->id,
                    'course_name' => $activeSession->course->name,
                    'course_code' => $activeSession->course->course_code,
                    'venue' => $activeSession->room_name,
                    'start_time' => $activeSession->start_time->format('H:i'),
                    'end_time' => $activeSession->end_time->format('H:i'),
                    'present' => $activeSession->attendances()->whereIn('status', ['present', 'verified'])->count(),
                    'pending' => $activeSession->attendances()->where('status', 'pending')->count(),
                    'flagged' => $activeSession->attendances()->where('status', 'flagged')->count(),
                ] : null,
                'recent_activity' => [] // Optional audit log integration
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Server Error', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/lecturer/attendance-sessions
     */
    public function getSessions(Request $request)
    {
        $sessions = AttendanceSession::where('lecturer_id', $request->user()->id)
            ->with('course')
            ->orderBy('start_time', 'desc')
            ->paginate(15);

        return response()->json($sessions);
    }

    /**
     * POST /api/lecturer/attendance-sessions
     */
    public function createSession(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'room_id' => 'nullable|exists:rooms,id',
            'room_name' => 'nullable|string',
            'duration_minutes' => 'nullable|integer',
            'geofence_radius_meters' => 'nullable|integer',
            'radius' => 'nullable|integer',
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date',
            'wifi_bssid' => 'nullable|string',
            'programme' => 'nullable|string',
            'year_of_study' => 'nullable|string',
        ]);

        $lecturer = $request->user();

        if (!$lecturer->courses()->where('courses.id', $request->course_id)->exists()) {
            $lecturer->courses()->attach($request->course_id);
        }

        $room = null;
        if ($request->filled('room_id')) {
            $room = \App\Models\Room::find($request->room_id);
        }

        $roomName = $request->input('room_name') ?? $room?->name ?? 'Main Lecture Room';
        $radius = $request->input('geofence_radius_meters') ?? $request->input('radius') ?? 100;
        $duration = $request->input('duration_minutes', 60);

        $startTime = $request->filled('start_time') ? \Carbon\Carbon::parse($request->start_time) : now();
        $endTime = $request->filled('end_time') ? \Carbon\Carbon::parse($request->end_time) : (clone $startTime)->addMinutes($duration);

        AttendanceSession::where('lecturer_id', $lecturer->id)
            ->where('is_active', true)
            ->update(['is_active' => false, 'status' => 'closed']);

        $session = AttendanceSession::create([
            'course_id' => $request->course_id,
            'lecturer_id' => $lecturer->id,
            'room_id' => $room?->id,
            'room_name' => $roomName,
            'programme' => $request->programme,
            'year_of_study' => $request->year_of_study,
            'latitude' => $room?->latitude,
            'longitude' => $room?->longitude,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'expires_at' => $endTime,
            'radius' => $radius,
            'wifi_bssid' => $request->wifi_bssid,
            'status' => 'active',
            'is_active' => true
        ]);

        if ($session->latitude && $session->longitude) {
            try {
                DB::statement("
                    UPDATE attendance_sessions
                    SET geofence = ST_Multi(ST_Buffer(ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)::geometry)
                    WHERE id = ?
                ", [$session->longitude, $session->latitude, $radius, $session->id]);
            } catch (\Exception $e) {
                Log::warning("Could not set PostGIS geofence: " . $e->getMessage());
            }
        }

        return response()->json($session->load('course'), 201);
    }

    public function openSession(Request $request, $id)
    {
        $session = AttendanceSession::where('lecturer_id', $request->user()->id)->findOrFail($id);
        $session->update(['status' => 'active', 'is_active' => true]);
        return response()->json(['message' => 'Session opened', 'session' => $session]);
    }

    public function pauseSession(Request $request, $id)
    {
        $session = AttendanceSession::where('lecturer_id', $request->user()->id)->findOrFail($id);
        $session->update(['status' => 'paused', 'is_active' => false]);
        return response()->json(['message' => 'Session paused', 'session' => $session]);
    }

    public function resumeSession(Request $request, $id)
    {
        $session = AttendanceSession::where('lecturer_id', $request->user()->id)->findOrFail($id);
        $session->update(['status' => 'active', 'is_active' => true]);
        return response()->json(['message' => 'Session resumed', 'session' => $session]);
    }

    public function closeSession(Request $request, $id)
    {
        $session = AttendanceSession::where('lecturer_id', $request->user()->id)->findOrFail($id);
        $session->update(['status' => 'closed', 'is_active' => false, 'expires_at' => now()]);
        return response()->json(['message' => 'Session closed', 'session' => $session]);
    }

    public function cancelSession(Request $request, $id)
    {
        $session = AttendanceSession::where('lecturer_id', $request->user()->id)->findOrFail($id);
        $session->update(['status' => 'cancelled', 'is_active' => false]);
        return response()->json(['message' => 'Session cancelled', 'session' => $session]);
    }

    /**
     * GET /api/lecturer/attendance-sessions/{id}/monitor
     */
    public function monitorAttendance(Request $request, $id)
    {
        $session = AttendanceSession::where('lecturer_id', $request->user()->id)
            ->with('course')
            ->findOrFail($id);

        $attendances = $session->attendances()
            ->with('student')
            ->get()
            ->map(function($a) {
                return [
                    'student_name' => $a->student->full_name,
                    'registration_number' => $a->student->registration_number,
                    'status' => $a->status,
                    'time' => $a->attended_at ? $a->attended_at->format('H:i') : '--:--',
                    'verification' => [
                        'device' => $a->device_verified,
                        'wifi' => $a->wifi_verified,
                        'location' => $a->gps_verified
                    ],
                    'is_flagged' => $a->status === 'flagged'
                ];
            });

        return response()->json([
            'session' => [
                'course' => $session->course->name,
                'code' => $session->course->course_code,
            ],
            'summary' => [
                'total' => $attendances->count(),
                'present' => $attendances->where('status', 'verified')->count() + $attendances->where('status', 'present')->count(),
                'late' => $attendances->where('status', 'late')->count(),
                'pending' => $attendances->where('status', 'pending')->count(),
                'flagged' => $attendances->where('status', 'flagged')->count(),
                'absent' => 0 // Logic to find enrolled but not present if needed
            ],
            'students' => $attendances
        ]);
    }

    /**
     * GET /api/lecturer/students
     */
    public function getStudents(Request $request)
    {
        $lecturer = $request->user();
        $courseIds = $lecturer ? $lecturer->courses()->pluck('courses.id') : collect();

        $hasCourseStudents = $courseIds->isNotEmpty() && Student::whereHas('courses', function($q) use ($courseIds) {
            $q->whereIn('courses.id', $courseIds);
        })->exists();

        if ($hasCourseStudents) {
            $query = Student::whereHas('courses', function($q) use ($courseIds) {
                $q->whereIn('courses.id', $courseIds);
            });
        } else {
            $query = Student::query();
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('full_name', 'ILIKE', "%$search%")
                  ->orWhere('registration_number', 'ILIKE', "%$search%")
                  ->orWhere('email', 'ILIKE', "%$search%");
            });
        }

        $students = $query->paginate(100);

        // Add attendance metrics for each student
        $students->getCollection()->transform(function($student) use ($courseIds) {
            $attendances = $student->attendances();
            if ($courseIds->isNotEmpty()) {
                $attendances->whereHas('session', function($q) use ($courseIds) {
                    $q->whereIn('course_id', $courseIds);
                });
            }
            $records = $attendances->get();

            $student->attendance_percentage = $records->count() > 0 ? round(($records->whereIn('status', ['present', 'verified'])->count() / $records->count()) * 100, 1) : 0;
            $student->classes_attended = $records->whereIn('status', ['present', 'verified'])->count();
            $student->classes_missed = $records->where('status', 'missed')->count();
            $student->flagged_records = $records->where('status', 'flagged')->count();
            return $student;
        });

        return response()->json($students);
    }

    public function getStudentAttendance(Request $request, $id)
    {
        $lecturer = $request->user();
        $student = Student::findOrFail($id);

        $courseIds = $lecturer->courses()->pluck('courses.id');
        $attendances = Attendance::where('student_id', $id)
            ->whereHas('session', function($q) use ($courseIds) {
                $q->whereIn('course_id', $courseIds);
            })
            ->with('session.course')
            ->orderBy('attended_at', 'desc')
            ->get();

        return response()->json($attendances);
    }

    /**
     * GET /api/lecturer/attendance-records
     */
    public function getAttendanceRecords(Request $request)
    {
        $lecturer = $request->user();
        $courseIds = $lecturer->courses()->pluck('courses.id');

        $query = Attendance::whereHas('session', function($q) use ($courseIds) {
                $q->whereIn('course_id', $courseIds);
            })
            ->with(['student', 'session.course']);

        if ($request->filled('course_id')) $query->whereHas('session', fn($q) => $q->where('course_id', $request->course_id));
        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('date_from')) $query->whereDate('attended_at', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('attended_at', '<=', $request->date_to);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('student', function($q) use ($search) {
                $q->where('full_name', 'ILIKE', "%$search%")
                  ->orWhere('registration_number', 'ILIKE', "%$search%");
            });
        }

        return response()->json($query->orderBy('attended_at', 'desc')->paginate(20));
    }

    public function generateAttendanceReport(Request $request)
    {
        $request->validate([
            'format' => 'required|in:pdf,excel,csv,xlsx,xls',
            'course_id' => 'nullable|exists:courses,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'type' => 'nullable|string',
        ]);

        if ($request->course_id && !$request->user()->courses()->where('courses.id', $request->course_id)->exists()) {
            return response()->json(['message' => 'Unauthorized course access'], 403);
        }

        $reportService = new \App\Services\Reports\AttendanceReportService();
        $result = $reportService->generateReport(
            $request->user(),
            $request->filled('course_id') ? (int)$request->course_id : null,
            $request->format,
            $request->start_date,
            $request->end_date,
            $request->type
        );

        $fileName = $result['file_name'];
        $host = rtrim($request->getSchemeAndHttpHost(), '/');
        $downloadUrl = $host . '/api/lecturer/reports/download?file=' . $fileName;

        return response()->json([
            'message' => 'Academic attendance & examination eligibility report generated successfully.',
            'download_url' => $downloadUrl,
            'file_name' => $fileName,
            'summary' => $result['report_data']['summary_kpis'] ?? []
        ]);
    }

    public function downloadAttendanceReport(Request $request)
    {
        $filename = basename($request->query('file'));
        $filePath = storage_path('app/public/reports/' . $filename);

        if (!file_exists($filePath)) {
            return response()->json(['message' => 'Report file not found.'], 404);
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'csv' => 'text/csv',
            default => 'application/octet-stream',
        };

        return response()->download($filePath, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"'
        ]);
    }

    public function updateAttendance(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:verified,rejected,flagged',
            'remarks' => 'nullable|string'
        ]);

        $attendance = Attendance::whereHas('session', function($q) use ($request) {
            $q->where('lecturer_id', $request->user()->id);
        })->findOrFail($id);

        $attendance->update([
            'status' => $request->status,
            'remarks' => $request->remarks
        ]);

        return response()->json(['message' => 'Attendance updated', 'attendance' => $attendance]);
    }

    public function getAssignedCourses(Request $request)
    {
        $lecturer = $request->user();
        $courses = $lecturer->courses()->latest()->get();

        if ($courses->isEmpty()) {
            $courses = \App\Models\Course::latest()->get();
        }

        return response()->json($courses);
    }

    public function getActiveRooms()
    {
        return response()->json(\App\Models\Room::where('status', 'active')->latest()->get());
    }

    public function getProfile(Request $request)
    {
        $lecturer = $request->user();
        if (!$lecturer) {
            return response()->json(['message' => 'User not found'], 401);
        }

        $courseIds = $lecturer->courses()->pluck('courses.id');
        $totalStudents = DB::table('course_student')->whereIn('course_id', $courseIds)->count();
        if ($totalStudents === 0) {
            $totalStudents = Student::count();
        }

        return response()->json([
            'id' => $lecturer->id,
            'name' => $lecturer->full_name ?? $lecturer->name,
            'full_name' => $lecturer->full_name ?? $lecturer->name,
            'email' => $lecturer->email,
            'staff_number' => $lecturer->staff_number ?? $lecturer->registration_number,
            'phone_number' => $lecturer->phone_number,
            'department' => $lecturer->department,
            'faculty' => $lecturer->faculty,
            'office_location' => $lecturer->office_location,
            'current_semester' => $lecturer->current_semester,
            'courses_assigned' => $courseIds->count(),
            'total_students' => $totalStudents,
            'profile_picture_url' => $lecturer->profile_picture_url,
            'account_status' => $lecturer->account_status ?? 'active',
        ]);
    }
}
