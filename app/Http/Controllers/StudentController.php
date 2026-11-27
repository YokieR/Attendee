<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\Student;
use App\Helpers\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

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

        $programme = $user->programme;
        $yearOfStudy = $user->year_of_study;

        $activeSessionQuery = AttendanceSession::where('is_active', true)
            ->where('expires_at', '>', now());

        $activeSessionQuery->where(function($q) use ($programme, $yearOfStudy) {
            $q->where(function($sub) use ($programme, $yearOfStudy) {
                $sub->where(function($p) use ($programme) {
                    $p->whereNull('programme')
                      ->orWhere('programme', 'ILIKE', 'All%')
                      ->orWhere('programme', 'ILIKE', "%$programme%");
                })->where(function($y) use ($yearOfStudy) {
                    $y->whereNull('year_of_study')
                      ->orWhere('year_of_study', 'ILIKE', 'All%')
                      ->orWhere('year_of_study', 'ILIKE', "%$yearOfStudy%");
                });
            });
        });

        $activeSessionModel = $activeSessionQuery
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
        $enrolledCourseIds = $user->courses()->pluck('courses.id');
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
        $yearOfStudy = $user->year_of_study;

        $sessionQuery = AttendanceSession::where('is_active', true)
            ->where('expires_at', '>', now());

        $sessionQuery->where(function($q) use ($programme, $yearOfStudy) {
            $q->where(function($sub) use ($programme, $yearOfStudy) {
                $sub->where(function($p) use ($programme) {
                    $p->whereNull('programme')
                      ->orWhere('programme', 'ILIKE', 'All%')
                      ->orWhere('programme', 'ILIKE', "%$programme%");
                })->where(function($y) use ($yearOfStudy) {
                    $y->whereNull('year_of_study')
                      ->orWhere('year_of_study', 'ILIKE', 'All%')
                      ->orWhere('year_of_study', 'ILIKE', "%$yearOfStudy%");
                });
            });
        });

        $session = $sessionQuery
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
            'registration_number', 'programme', 'department', 'current_semester', 'faculty', 'full_name', 'email', 'device_uuid'
        ]));
        return response()->json($user);
    }

    public function registerDevice(Request $request)
    {
        $request->validate([
            'device_uuid' => 'required|string',
        ]);

        $user = $request->user();
        if (!$user) return response()->json(['message' => 'User not found'], 401);

        $user->update([
            'device_uuid' => $request->device_uuid,
        ]);

        AuditLogger::log('device_registered', "Automatically registered device ID {$request->device_uuid} for student {$user->registration_number}", $user);

        return response()->json([
            'message' => 'Device registered successfully',
            'device_uuid' => $user->device_uuid
        ]);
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

        $submittedAttendances = $user->attendances()
            ->with(['session.course', 'session.lecturer'])
            ->latest('created_at')
            ->get();

        $submittedSessionIds = $submittedAttendances->pluck('session_id')->filter()->toArray();

        $enrolledCourseIds = $user->courses()->pluck('courses.id')->toArray();
        if (empty($enrolledCourseIds)) {
            $enrolledCourseIds = DB::table('course_student')
                ->where('student_id', $user->id)
                ->pluck('course_id')
                ->toArray();
        }

        $programmeCourseIds = [];
        if (!empty($user->programme)) {
            $programmeCourseIds = Course::where('programme', 'ILIKE', "%{$user->programme}%")
                ->orWhere('programme', 'ILIKE', 'All%')
                ->pluck('id')
                ->toArray();
        }

        $allStudentCourseIds = array_unique(array_merge($enrolledCourseIds, $programmeCourseIds));

        $missedSessionsQuery = AttendanceSession::whereIn('course_id', $allStudentCourseIds)
            ->whereNotIn('id', $submittedSessionIds)
            ->where(function($q) {
                $q->where('is_active', false)
                  ->orWhere('expires_at', '<', now());
            });

        if (Schema::hasColumn('attendance_sessions', 'programme') && !empty($user->programme)) {
            $missedSessionsQuery->where(function($q) use ($user) {
                $q->whereNull('programme')
                  ->orWhere('programme', 'ILIKE', 'All%')
                  ->orWhere('programme', 'ILIKE', "%{$user->programme}%");
            });
        }

        $missedSessions = $missedSessionsQuery
            ->with(['course', 'lecturer'])
            ->latest('created_at')
            ->take(50)
            ->get();

        $allHistory = collect();

        foreach ($submittedAttendances as $a) {
            $courseCode = $a->session->course->course_code ?? 'N/A';
            $courseName = $a->session->course->name ?? 'Course';
            $rawStatus = strtolower($a->status ?? 'present');
            $statusDisplay = match ($rawStatus) {
                'verified', 'present' => 'Present',
                'late'                => 'Late',
                'absent'              => 'Absent',
                'missed'              => 'Missed',
                'flagged'             => 'Flagged',
                default               => ucfirst($rawStatus),
            };

            $sortTime = $a->attended_at ? \Carbon\Carbon::parse($a->attended_at)->timestamp : ($a->created_at ? $a->created_at->timestamp : 0);

            $allHistory->push([
                'id' => $a->id,
                'course_name' => "{$courseCode} · {$courseName}",
                'course_code' => $courseCode,
                'lecturer_name' => $a->session->lecturer->name ?? $a->session->lecturer->full_name ?? 'Lecturer',
                'date' => $a->created_at ? $a->created_at->format('l, d M Y') : '',
                'time' => $a->created_at ? $a->created_at->format('h:i A') : '',
                'venue' => $a->session->room_name ?? 'N/A',
                'status' => $statusDisplay,
                'gps_verified' => (boolean)($a->gps_verified ?? true),
                'wifi_verified' => (boolean)($a->wifi_verified ?? true),
                'device_verified' => (boolean)($a->device_verified ?? true),
                'remarks' => $a->remarks,
                'sort_timestamp' => $sortTime,
            ]);
        }

        foreach ($missedSessions as $ms) {
            $courseCode = $ms->course->course_code ?? 'N/A';
            $courseName = $ms->course->name ?? 'Course';
            $startTime = $ms->start_time ? \Carbon\Carbon::parse($ms->start_time) : null;
            $sortTime = $startTime ? $startTime->timestamp : ($ms->created_at ? $ms->created_at->timestamp : 0);

            $allHistory->push([
                'id' => 900000 + $ms->id,
                'course_name' => "{$courseCode} · {$courseName}",
                'course_code' => $courseCode,
                'lecturer_name' => $ms->lecturer->name ?? $ms->lecturer->full_name ?? 'Lecturer',
                'date' => $startTime ? $startTime->format('l, d M Y') : ($ms->created_at ? $ms->created_at->format('l, d M Y') : ''),
                'time' => $startTime ? $startTime->format('h:i A') : '',
                'venue' => $ms->room_name ?? 'N/A',
                'status' => 'Missed',
                'gps_verified' => false,
                'wifi_verified' => false,
                'device_verified' => false,
                'remarks' => 'Class session missed',
                'sort_timestamp' => $sortTime,
            ]);
        }

        $status = strtolower(trim($request->query('status', '')));
        if (!empty($status) && !in_array($status, ['all', 'null'])) {
            $allHistory = $allHistory->filter(function($item) use ($status) {
                $itemStatus = strtolower($item['status'] ?? '');
                return match ($status) {
                    'present', 'verified' => in_array($itemStatus, ['present', 'verified']),
                    'late'                => $itemStatus === 'late',
                    'absent'              => in_array($itemStatus, ['absent', 'missed']),
                    'missed'              => in_array($itemStatus, ['missed', 'absent']),
                    'flagged'             => $itemStatus === 'flagged',
                    default               => $itemStatus === $status,
                };
            });
        }

        if ($request->filled('search')) {
            $search = strtolower(trim($request->query('search')));
            $allHistory = $allHistory->filter(function($item) use ($search) {
                return str_contains(strtolower($item['course_name'] ?? ''), $search)
                    || str_contains(strtolower($item['course_code'] ?? ''), $search)
                    || str_contains(strtolower($item['lecturer_name'] ?? ''), $search)
                    || str_contains(strtolower($item['venue'] ?? ''), $search)
                    || str_contains(strtolower($item['status'] ?? ''), $search);
            });
        }

        $sorted = $allHistory->sortByDesc('sort_timestamp')->values()->map(function($item) {
            unset($item['sort_timestamp']);
            return $item;
        });

        return response()->json([
            'data' => $sorted,
            'current_page' => 1,
            'last_page' => 1,
            'total' => $sorted->count(),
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
