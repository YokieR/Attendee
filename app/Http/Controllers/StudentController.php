<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StudentController extends Controller
{
    public function getDashboardStats(Request $request)
    {
        $user = $request->user();
        if (!$user) return response()->json(['message' => 'User not found'], 401);

        $totalAttended = $user->attendances()->where('attendances.status', 'verified')->count();
        $totalFlagged = $user->attendances()->where('attendances.status', 'flagged')->count();

        $enrolledCourseIds = $user->courses()->pluck('courses.id');
        $totalSessions = AttendanceSession::whereIn('course_id', $enrolledCourseIds)->count();
        $totalMissed = max(0, $totalSessions - $totalAttended);
        $percentage = $totalSessions > 0 ? ($totalAttended / $totalSessions) * 100 : 100.0;

        // Active Session
        $activeSessionModel = AttendanceSession::where('is_active', true)
            ->where('expires_at', '>', now())
            ->with(['course', 'lecturer'])
            ->first();

        $activeSession = null;
        if ($activeSessionModel) {
            $activeSession = [
                'id' => $activeSessionModel->id,
                'course' => [
                    'id' => $activeSessionModel->course->id ?? 0,
                    'name' => $activeSessionModel->course->name ?? 'Course',
                    'code' => $activeSessionModel->course->course_code ?? 'CODE',
                ],
                'lecturer' => $activeSessionModel->lecturer->name ?? $activeSessionModel->lecturer->full_name ?? 'Lecturer',
                'venue' => $activeSessionModel->room_name ?? 'Classroom',
                'start_time' => \Carbon\Carbon::parse($activeSessionModel->start_time ?? $activeSessionModel->created_at)->toDateTimeString(),
                'end_time' => \Carbon\Carbon::parse($activeSessionModel->expires_at ?? $activeSessionModel->end_time)->toDateTimeString(),
                'status' => 'Active',
            ];
        }

        // Recent Attendance Records
        $recentAttendance = $user->attendances()
            ->with(['session.course', 'session.lecturer'])
            ->latest()
            ->take(10)
            ->get()
            ->map(function($a) {
                return [
                    'id' => $a->id,
                    'course_name' => $a->session->course->name ?? 'N/A',
                    'course_code' => $a->session->course->course_code ?? 'N/A',
                    'lecturer_name' => $a->session->lecturer->name ?? 'N/A',
                    'date' => $a->created_at->format('d M Y'),
                    'time' => $a->created_at->format('h:i A'),
                    'venue' => $a->session->room_name ?? 'N/A',
                    'status' => ucfirst($a->status),
                    'gps_verified' => (boolean)$a->gps_verified,
                    'wifi_verified' => (boolean)$a->wifi_verified,
                    'device_verified' => (boolean)$a->device_verified,
                    'remarks' => $a->remarks
                ];
            });

        return response()->json([
            'student' => [
                'name' => $user->full_name,
                'registration_number' => $user->registration_number,
                'profile_image' => $user->profile_picture_url,
            ],
            'attendance_summary' => [
                'percentage' => round($percentage, 1),
                'attended' => $totalAttended,
                'missed' => $totalMissed,
                'flagged' => $totalFlagged,
            ],
            'active_session' => $activeSession,
            'recent_attendance' => $recentAttendance,
        ]);
    }

    public function getProfile(Request $request)
    {
        $user = $request->user();
        if (!$user) return response()->json(['message' => 'User not found'], 401);

        $totalAttended = $user->attendances()->where('attendances.status', 'verified')->count();
        $enrolledCourseIds = $user->courses()->pluck('id');
        $totalSessions = AttendanceSession::whereIn('course_id', $enrolledCourseIds)->count();
        $totalMissed = max(0, $totalSessions - $totalAttended);
        $percentage = $totalSessions > 0 ? ($totalAttended / $totalSessions) * 100 : 0;

        return response()->json([
            'name' => $user->full_name,
            'registration_number' => $user->registration_number,
            'programme' => $user->programme,
            'department' => $user->department,
            'current_semester' => $user->current_semester,
            'total_attended' => $totalAttended,
            'total_missed' => $totalMissed,
            'attendance_percentage' => round($percentage, 2),
        ]);
    }

    public function getActiveSession(Request $request)
    {
        $user = $request->user();
        if (!$user) return response()->json(['message' => 'User not found'], 401);

        $programme = $user->programme;

        $session = AttendanceSession::whereHas('course', function($q) use ($programme) {
                $q->where('name', 'ILIKE', "%$programme%")
                  ->orWhere('course_code', 'ILIKE', "%$programme%");
            })
            ->where('is_active', true)
            ->where('expires_at', '>', now())
            ->with('course', 'lecturer')
            ->first();

        return response()->json($session);
    }

    public function getAttendanceStats(Request $request)
    {
        $user = $request->user();
        // Load courses with session counts
        $stats = $user->courses()->withCount('sessions')->get();

        // Add attendance count for each course manually or via a clever query
        foreach ($stats as $course) {
            $course->total_attended = Attendance::where('student_id', $user->id)
                ->whereHas('session', function($q) use ($course) {
                    $q->where('course_id', $course->id);
                })
                ->where('attendances.status', 'verified')
                ->count();
        }

        return response()->json($stats);
    }

    public function getTimetable(Request $request)
    {
        return response()->json([]);
    }

    public function getNotifications(Request $request)
    {
        return response()->json([]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $user->update($request->only([
            'registration_number', 'programme', 'department', 'current_semester', 'faculty', 'full_name', 'email'
        ]));
        return response()->json($user);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'old_password' => 'required',
            'new_password' => 'required|min:8',
        ]);

        $user = $request->user();
        if (!Hash::check($request->old_password, $user->password)) {
            return response()->json(['message' => 'Old password incorrect'], 422);
        }

        $user->update(['password' => Hash::make($request->new_password)]);
        return response()->json(['message' => 'Password updated successfully']);
    }

    public function getEnrolledCourses(Request $request)
    {
        return response()->json($request->user()->courses);
    }

    public function getAttendanceHistory(Request $request)
    {
        $user = $request->user();
        if (!$user) return response()->json(['message' => 'User not found'], 401);

        $query = $user->attendances()
            ->with(['session.course', 'session.lecturer']);

        if ($request->filled('course_id')) {
            $query->whereHas('session', function($q) use ($request) {
                $q->where('course_id', $request->course_id);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $paginator = $query->latest()->paginate(15);

        $mappedData = collect($paginator->items())->map(function($a) {
            return [
                'id' => $a->id,
                'course_name' => $a->session->course->name ?? 'N/A',
                'course_code' => $a->session->course->course_code ?? 'N/A',
                'lecturer_name' => $a->session->lecturer->name ?? $a->session->lecturer->full_name ?? 'N/A',
                'date' => $a->created_at ? $a->created_at->format('d M Y') : '',
                'time' => $a->created_at ? $a->created_at->format('h:i A') : '',
                'venue' => $a->session->room_name ?? 'N/A',
                'status' => ucfirst($a->status ?? 'Verified'),
                'gps_verified' => (boolean)($a->gps_verified ?? true),
                'wifi_verified' => (boolean)($a->wifi_verified ?? true),
                'device_verified' => (boolean)($a->device_verified ?? true),
                'remarks' => $a->remarks
            ];
        });

        return response()->json([
            'data' => $mappedData,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ]);
    }

    public function getAttendanceDetails(Request $request, $id)
    {
        $user = $request->user();
        if (!$user) return response()->json(['message' => 'User not found'], 401);

        $a = $user->attendances()
            ->with(['session.course', 'session.lecturer'])
            ->findOrFail($id);

        return response()->json([
            'id' => $a->id,
            'course_name' => $a->session->course->name ?? 'N/A',
            'course_code' => $a->session->course->course_code ?? 'N/A',
            'lecturer_name' => $a->session->lecturer->name ?? $a->session->lecturer->full_name ?? 'N/A',
            'date' => $a->created_at ? $a->created_at->format('d M Y') : '',
            'time' => $a->created_at ? $a->created_at->format('h:i A') : '',
            'venue' => $a->session->room_name ?? 'N/A',
            'status' => ucfirst($a->status ?? 'Verified'),
            'gps_verified' => (boolean)($a->gps_verified ?? true),
            'wifi_verified' => (boolean)($a->wifi_verified ?? true),
            'device_verified' => (boolean)($a->device_verified ?? true),
            'remarks' => $a->remarks
        ]);
    }

    public function updateProfilePicture(Request $request)
    {
        $request->validate(['image' => 'required|image|max:5000']);
        $user = $request->user();
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('profiles', 'public');
            $url = url('/storage/' . $path);
            $user->update(['profile_picture_url' => $url]);
            return response()->json(['message' => 'Profile picture updated', 'url' => $url]);
        }
        return response()->json(['message' => 'No image uploaded'], 400);
    }

    public function markNotificationRead(Request $request, $id)
    {
        return response()->json(['message' => 'Notification marked as read']);
    }

    public function deleteNotification(Request $request, $id)
    {
        return response()->json(['message' => 'Notification deleted']);
    }

    public function submitDispute(Request $request)
    {
        $request->validate([
            'attendance_id' => 'nullable|integer',
            'reason' => 'required|string',
        ]);
        return response()->json(['message' => 'Dispute submitted successfully']);
    }

    public function getDisputes(Request $request)
    {
        return response()->json([]);
    }

    public function submitDeviceChangeRequest(Request $request)
    {
        $request->validate([
            'reason' => 'required|string',
            'new_device_uuid' => 'nullable|string',
        ]);
        return response()->json(['message' => 'Device change request submitted successfully']);
    }
}
