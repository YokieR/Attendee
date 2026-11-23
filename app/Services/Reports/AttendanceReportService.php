<?php

namespace App\Services\Reports;

use App\Models\Course;
use App\Models\Lecturer;
use App\Models\AttendanceSession;
use App\Models\Attendance;
use App\Models\Student;
use Carbon\Carbon;

class AttendanceReportService
{
    public function generateReport(
        Lecturer $lecturer,
        ?int $courseId,
        string $format,
        ?string $startDate,
        ?string $endDate,
        ?string $reportType
    ): array {
        $format = strtolower($format);
        if (!in_array($format, ['pdf', 'excel', 'csv', 'xlsx', 'xls'])) {
            $format = 'pdf';
        }
        if ($format === 'xlsx' || $format === 'xls') {
            $format = 'excel';
        }

        // 1. Identify Courses
        $assignedCourses = $lecturer->courses()->get();
        if ($courseId) {
            $selectedCourse = $assignedCourses->firstWhere('id', $courseId) ?? Course::find($courseId);
            $courses = $selectedCourse ? collect([$selectedCourse]) : $assignedCourses;
            $courseCode = $selectedCourse?->course_code ?? 'CRS-' . $courseId;
            $courseName = $selectedCourse?->name ?? 'Course ' . $courseId;
        } else {
            $courses = $assignedCourses;
            $courseCode = 'ALL';
            $courseName = $courses->isNotEmpty()
                ? $courses->pluck('course_code')->implode(', ')
                : 'All Assigned Courses';
        }

        $courseIds = $courses->pluck('id')->filter()->toArray();

        // 2. Query Sessions
        $sessionQuery = AttendanceSession::where('lecturer_id', $lecturer->id)
            ->with(['course', 'room', 'attendances.student']);

        if (!empty($courseIds)) {
            $sessionQuery->whereIn('course_id', $courseIds);
        }

        if (!empty($startDate)) {
            $sessionQuery->where(function($q) use ($startDate) {
                $q->whereDate('start_time', '>=', $startDate)
                  ->orWhere(function($sub) use ($startDate) {
                      $sub->whereNull('start_time')->whereDate('created_at', '>=', $startDate);
                  });
            });
        }

        if (!empty($endDate)) {
            $sessionQuery->where(function($q) use ($endDate) {
                $q->whereDate('start_time', '<=', $endDate)
                  ->orWhere(function($sub) use ($endDate) {
                      $sub->whereNull('start_time')->whereDate('created_at', '<=', $endDate);
                  });
            });
        }

        $sessions = $sessionQuery->orderBy('start_time', 'desc')->get();
        $totalSessionsCount = $sessions->count();

        // 3. Query All Enrolled Students & All Attendees
        $enrolledStudentsMap = [];

        // First add students enrolled via pivot
        foreach ($courses as $c) {
            $enrolled = $c->students()->get();
            foreach ($enrolled as $st) {
                $enrolledStudentsMap[$st->id] = $st;
            }
        }

        // Also ensure any student who has an attendance record in these sessions is included
        $sessionIds = $sessions->pluck('id')->toArray();
        $allAttendances = Attendance::whereIn('session_id', $sessionIds)
            ->with(['student', 'session.course', 'session.room'])
            ->orderBy('attended_at', 'desc')
            ->get();

        foreach ($allAttendances as $att) {
            if ($att->student && !isset($enrolledStudentsMap[$att->student->id])) {
                $enrolledStudentsMap[$att->student->id] = $att->student;
            }
        }

        $allStudents = array_values($enrolledStudentsMap);

        // 4. Calculate Student Matrix & Exam Eligibility
        $studentsMatrix = [];
        $attendancesByStudent = $allAttendances->groupBy('student_id');

        $verifiedChecksCount = 0;
        $totalChecksCount = 0;

        foreach ($allStudents as $student) {
            $records = $attendancesByStudent->get($student->id, collect());

            $attendedCount = $records->filter(function($r) {
                $status = strtolower($r->status ?? 'present');
                return in_array($status, ['present', 'verified', 'late']);
            })->count();

            $lateCount = $records->filter(function($r) {
                return strtolower($r->status ?? '') === 'late';
            })->count();

            // Track verification factors
            foreach ($records as $r) {
                $totalChecksCount++;
                if (!empty($r->gps_verified) || !empty($r->wifi_verified) || !empty($r->device_verified) || strtolower($r->status ?? '') === 'verified') {
                    $verifiedChecksCount++;
                }
            }

            $effectiveTotalSessions = max($totalSessionsCount, 1);
            $rate = round(($attendedCount / $effectiveTotalSessions) * 100, 1);

            // Statutory 75% Attendance Rule for Kenyan Universities (DeKUT)
            if ($rate >= 75.0) {
                $eligibility = 'ELIGIBLE';
                $recommendation = 'Qualified for Final Examination';
            } elseif ($rate >= 60.0) {
                $eligibility = 'AT RISK';
                $recommendation = 'Conditional - Requires HOD Clearance';
            } else {
                $eligibility = 'DEBARRED';
                $recommendation = 'Debarred (Failed 75% Attendance Rule)';
            }

            $studentsMatrix[] = [
                'student_id' => $student->id,
                'reg_no' => $student->registration_number ?? ('STU/' . $student->id),
                'name' => $student->full_name ?? ($student->name ?? 'Unknown Student'),
                'programme' => $student->programme ?? ($student->department ?? 'General'),
                'department' => $student->department ?? 'Computer Science',
                'sessions_held' => $totalSessionsCount,
                'attended' => $attendedCount,
                'late' => $lateCount,
                'rate' => $rate,
                'eligibility' => $eligibility,
                'recommendation' => $recommendation,
            ];
        }

        // Sorting according to report type
        if ($reportType === 'Absentee & Late Breakdown') {
            usort($studentsMatrix, fn($a, $b) => $a['rate'] <=> $b['rate']); // Lowest attendance first
        } else {
            usort($studentsMatrix, fn($a, $b) => strcmp($a['reg_no'], $b['reg_no']));
        }

        // 5. Compute Executive KPIs
        $totalEnrolled = count($studentsMatrix);
        $eligibleCount = count(array_filter($studentsMatrix, fn($s) => $s['eligibility'] === 'ELIGIBLE'));
        $atRiskCount = count(array_filter($studentsMatrix, fn($s) => $s['eligibility'] === 'AT RISK'));
        $debarredCount = count(array_filter($studentsMatrix, fn($s) => $s['eligibility'] === 'DEBARRED'));

        $avgRate = $totalEnrolled > 0
            ? round(array_sum(array_column($studentsMatrix, 'rate')) / $totalEnrolled, 1)
            : 0.0;

        $integrityIndex = $totalChecksCount > 0
            ? round(($verifiedChecksCount / $totalChecksCount) * 100, 1)
            : 100.0;

        // 6. Build Sessions Breakdown
        $sessionsBreakdown = [];
        foreach ($sessions as $s) {
            $sAttendedCount = $s->attendances->filter(function($r) {
                return in_array(strtolower($r->status ?? 'present'), ['present', 'verified', 'late']);
            })->count();

            $sTurnout = $totalEnrolled > 0
                ? round(($sAttendedCount / $totalEnrolled) * 100, 1)
                : 0.0;

            $dateStr = $s->start_time
                ? Carbon::parse($s->start_time)->format('Y-m-d H:i')
                : Carbon::parse($s->created_at)->format('Y-m-d H:i');

            $sessionsBreakdown[] = [
                'session_id' => $s->id,
                'date_time' => $dateStr,
                'room' => $s->room?->name ?? ($s->room_name ?? 'Classroom'),
                'course' => ($s->course?->course_code ?? 'CRS') . ' - ' . ($s->course?->name ?? 'Course'),
                'attended_count' => $sAttendedCount,
                'attendance_rate' => $sTurnout,
                'status' => $s->status ?? ($s->is_active ? 'ACTIVE' : 'COMPLETED'),
            ];
        }

        // 7. Build Detailed Audit Logs
        $detailedLogs = [];
        foreach ($allAttendances as $att) {
            $timeStr = $att->attended_at
                ? Carbon::parse($att->attended_at)->format('Y-m-d H:i:s')
                : Carbon::parse($att->created_at)->format('Y-m-d H:i:s');

            $detailedLogs[] = [
                'date_time' => $timeStr,
                'reg_no' => $att->student?->registration_number ?? 'N/A',
                'student_name' => $att->student?->full_name ?? ($att->student?->name ?? 'Unknown'),
                'course_code' => $att->session?->course?->course_code ?? 'N/A',
                'room' => $att->session?->room?->name ?? ($att->session?->room_name ?? 'Classroom'),
                'status' => $att->status ?? 'PRESENT',
                'gps_verified' => (bool)$att->gps_verified,
                'wifi_verified' => (bool)$att->wifi_verified,
                'device_verified' => (bool)$att->device_verified,
                'remarks' => $att->remarks ?? 'Verified attendance',
            ];
        }

        // 8. Compile Master Report Data Payload
        $periodStr = ($startDate && $endDate)
            ? "$startDate to $endDate"
            : ($startDate ? "From $startDate" : ($endDate ? "Up to $endDate" : 'Entire Semester'));

        $reportData = [
            'department' => $lecturer->department ?? 'Directorate of Academic Quality Assurance',
            'report_title' => strtoupper($reportType ?: 'Comprehensive Attendance Report'),
            'report_type' => $reportType ?: 'Comprehensive Attendance Report',
            'lecturer_name' => $lecturer->full_name ?? ($lecturer->name ?? 'Lecturer'),
            'staff_number' => $lecturer->staff_number ?? ('LEC/' . $lecturer->id),
            'course_code' => $courseCode,
            'course_name' => $courseName,
            'period' => $periodStr,
            'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'summary_kpis' => [
                'total_enrolled' => $totalEnrolled,
                'total_sessions' => $totalSessionsCount,
                'total_attendances' => $allAttendances->count(),
                'avg_attendance_rate' => $avgRate,
                'eligible_count' => $eligibleCount,
                'at_risk_count' => $atRiskCount,
                'debarred_count' => $debarredCount,
                'integrity_index' => $integrityIndex,
            ],
            'students_matrix' => $studentsMatrix,
            'sessions_breakdown' => $sessionsBreakdown,
            'detailed_logs' => $detailedLogs,
        ];

        // 9. Generate Target Output File
        $reportsDir = storage_path('app/public/reports');
        if (!file_exists($reportsDir)) {
            mkdir($reportsDir, 0755, true);
        }

        $timestamp = time();
        switch ($format) {
            case 'excel':
                $ext = 'xls';
                $fileName = "attendance_report_{$timestamp}.{$ext}";
                $filePath = $reportsDir . '/' . $fileName;
                $generator = new AttendanceExcelReport($reportData);
                $generator->generate($filePath);
                $mimeType = 'application/vnd.ms-excel';
                break;

            case 'csv':
                $ext = 'csv';
                $fileName = "attendance_report_{$timestamp}.{$ext}";
                $filePath = $reportsDir . '/' . $fileName;
                $generator = new AttendanceCsvReport($reportData);
                $generator->generate($filePath);
                $mimeType = 'text/csv';
                break;

            case 'pdf':
            default:
                $ext = 'pdf';
                $fileName = "attendance_report_{$timestamp}.{$ext}";
                $filePath = $reportsDir . '/' . $fileName;
                $generator = new AttendancePdfReport($reportData);
                $generator->generate($filePath);
                $mimeType = 'application/pdf';
                break;
        }

        return [
            'file_name' => $fileName,
            'file_path' => $filePath,
            'extension' => $ext,
            'mime_type' => $mimeType,
            'report_data' => $reportData,
        ];
    }
}
