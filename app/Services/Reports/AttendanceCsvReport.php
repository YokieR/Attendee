<?php

namespace App\Services\Reports;

class AttendanceCsvReport
{
    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function generate(string $filePath): void
    {
        $handle = fopen($filePath, 'w');

        // Output UTF-8 BOM so Microsoft Excel recognizes special characters and accents
        fputs($handle, "\xEF\xBB\xBF");

        // ─── Header & Metadata ───────────────────────────────────────────────
        fputcsv($handle, ['DEDAN KIMATHI UNIVERSITY OF TECHNOLOGY']);
        fputcsv($handle, ['ACADEMIC ATTENDANCE & EXAMINATION ELIGIBILITY REPORT']);
        fputcsv($handle, ['Official Academic Registry Audit | Statutory Minimum 75% Attendance Compliance']);
        fputcsv($handle, []);

        $courseCode = $this->data['course_code'] ?? 'ALL';
        $courseName = $this->data['course_name'] ?? 'All Courses';
        $lecturer = $this->data['lecturer_name'] ?? 'N/A';
        $staffNo = $this->data['staff_number'] ?? 'LEC';

        fputcsv($handle, ['Course Unit:', "$courseCode - $courseName"]);
        fputcsv($handle, ['Lecturer:', "$lecturer (Staff No: $staffNo)"]);
        fputcsv($handle, ['Reporting Period:', $this->data['period'] ?? 'Entire Semester']);
        fputcsv($handle, ['Report Type:', $this->data['report_type'] ?? 'Comprehensive Attendance Report']);
        fputcsv($handle, ['Generated At:', $this->data['generated_at'] ?? date('Y-m-d H:i')]);
        fputcsv($handle, []);

        // ─── Executive Summary & Decision KPIs ───────────────────────────────
        $kpis = $this->data['summary_kpis'] ?? [];
        fputcsv($handle, ['=== EXECUTIVE SUMMARY & DECISION METRICS ===']);
        fputcsv($handle, ['Metric Description', 'Value', 'Benchmark / Reference']);
        fputcsv($handle, ['Total Enrolled Students', $kpis['total_enrolled'] ?? 0, 'Class Cohort Size']);
        fputcsv($handle, ['Total Sessions Conducted', $kpis['total_sessions'] ?? 0, 'Scheduled Lecture Sessions']);
        fputcsv($handle, ['Total Attendance Marked', $kpis['total_attendances'] ?? 0, 'Total Recorded Check-ins']);
        fputcsv($handle, ['Class Average Attendance Rate', ($kpis['avg_attendance_rate'] ?? 0) . '%', 'Benchmark: >= 75.0%']);
        fputcsv($handle, ['Exam Eligible Students (>=75%)', ($kpis['eligible_count'] ?? 0) . ' Students', 'Permitted to sit final exams']);
        fputcsv($handle, ['At Risk Students (60-74%)', ($kpis['at_risk_count'] ?? 0) . ' Students', 'Requires departmental warning/clearance']);
        fputcsv($handle, ['Debarred Students (<60%)', ($kpis['debarred_count'] ?? 0) . ' Students', 'Barred from examinations']);
        fputcsv($handle, ['Security Verification Index', ($kpis['integrity_index'] ?? 100) . '%', 'Multi-factor: GPS + Wi-Fi + Device']);
        fputcsv($handle, []);

        // ─── Student Decision Matrix ─────────────────────────────────────────
        fputcsv($handle, ['=== 1. STUDENT EXAMINATION ELIGIBILITY DECISION MATRIX ===']);
        fputcsv($handle, [
            '#',
            'Registration Number',
            'Student Full Name',
            'Academic Programme',
            'Department',
            'Sessions Scheduled',
            'Sessions Attended',
            'Late Check-ins',
            'Attendance Rate (%)',
            'Exam Eligibility Status',
            'Official Recommendation / Action'
        ]);

        $students = $this->data['students_matrix'] ?? [];
        $idx = 1;
        foreach ($students as $st) {
            $rate = (float)($st['rate'] ?? 0);
            $rec = $st['recommendation'] ?? ($rate >= 75 ? 'Qualified for Exam' : 'Debarred from Exam');

            fputcsv($handle, [
                $idx,
                $st['reg_no'] ?? 'N/A',
                $st['name'] ?? 'N/A',
                $st['programme'] ?? 'N/A',
                $st['department'] ?? 'N/A',
                $st['sessions_held'] ?? 0,
                $st['attended'] ?? 0,
                $st['late'] ?? 0,
                number_format($rate, 1) . '%',
                $st['eligibility'] ?? 'ELIGIBLE',
                $rec
            ]);
            $idx++;
        }
        fputcsv($handle, []);

        // ─── Session Breakdown ───────────────────────────────────────────────
        $sessions = $this->data['sessions_breakdown'] ?? [];
        if (!empty($sessions)) {
            fputcsv($handle, ['=== 2. COURSE SESSIONS & CLASS TURNOUT AUDIT ===']);
            fputcsv($handle, [
                'Session #',
                'Date & Time',
                'Room / Venue',
                'Course Unit',
                'Attended Count',
                'Turnout Rate (%)',
                'Session Status'
            ]);

            $sIdx = 1;
            foreach ($sessions as $sess) {
                fputcsv($handle, [
                    $sIdx,
                    $sess['date_time'] ?? 'N/A',
                    $sess['room'] ?? 'N/A',
                    $sess['course'] ?? 'N/A',
                    $sess['attended_count'] ?? 0,
                    number_format((float)($sess['attendance_rate'] ?? 0), 1) . '%',
                    strtoupper($sess['status'] ?? 'COMPLETED')
                ]);
                $sIdx++;
            }
            fputcsv($handle, []);
        }

        // ─── Detailed Log ───────────────────────────────────────────────────
        $logs = $this->data['detailed_logs'] ?? [];
        if (!empty($logs)) {
            fputcsv($handle, ['=== 3. DETAILED ATTENDANCE AUDIT LOG ===']);
            fputcsv($handle, [
                '#',
                'Check-in Timestamp',
                'Registration Number',
                'Student Name',
                'Course Code',
                'Room / Venue',
                'Status',
                'GPS Verified',
                'Wi-Fi Verified',
                'Device Matched',
                'Audit Remarks'
            ]);

            $lIdx = 1;
            foreach ($logs as $log) {
                fputcsv($handle, [
                    $lIdx,
                    $log['date_time'] ?? 'N/A',
                    $log['reg_no'] ?? 'N/A',
                    $log['student_name'] ?? 'N/A',
                    $log['course_code'] ?? 'N/A',
                    $log['room'] ?? 'N/A',
                    strtoupper($log['status'] ?? 'PRESENT'),
                    !empty($log['gps_verified']) ? 'YES' : 'NO',
                    !empty($log['wifi_verified']) ? 'YES' : 'NO',
                    !empty($log['device_verified']) ? 'YES' : 'NO',
                    $log['remarks'] ?? 'Verified'
                ]);
                $lIdx++;
            }
            fputcsv($handle, []);
        }

        // ─── Sign-off Block ──────────────────────────────────────────────────
        fputcsv($handle, ['=== OFFICIAL CLEARANCE SIGN-OFF ===']);
        fputcsv($handle, ['Lecturer Signature:', '______________________________', 'Date:', '________________']);
        fputcsv($handle, ['Head of Department Signature:', '______________________________', 'Date:', '________________']);
        fputcsv($handle, ['Dean of School Signature:', '______________________________', 'Date:', '________________']);

        fclose($handle);
    }
}
