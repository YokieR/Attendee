<?php

namespace App\Services\Reports;

class AttendancePdfReport extends FPDF
{
    protected array $reportData;

    public function __construct(array $data)
    {
        parent::__construct('L', 'mm', 'A4'); // Landscape A4: 297mm x 210mm
        $this->reportData = $data;
        $this->AliasNbPages('{nb}');
        $this->SetMargins(12, 12, 12);
        $this->SetAutoPageBreak(true, 15);

        // Document Metadata to identify as an Academic Document (not an eBook)
        $course = $data['course_code'] ?? 'DeKUT';
        $this->SetTitle("Attendance Report - {$course}");
        $this->SetAuthor("Dedan Kimathi University of Technology");
        $this->SetSubject("Official Academic Registry Record");
        $this->SetCreator("Attendee Academic System");
    }

    public function Header(): void
    {
        // Top Banner / University Branding
        $this->SetFillColor(26, 54, 93); // Dark Navy Blue
        $this->Rect(12, 10, 273, 20, 'F');

        $this->SetTextColor(255, 255, 255);
        $this->SetFont('helvetica', 'B', 13);
        $this->SetXY(14, 12);
        $this->Cell(269, 6, 'DEDAN KIMATHI UNIVERSITY OF TECHNOLOGY', 0, 1, 'C');

        $this->SetFont('helvetica', '', 9);
        $this->SetXY(14, 18);
        $dept = $this->reportData['department'] ?? 'DIRECTORATE OF ACADEMIC QUALITY ASSURANCE';
        $this->Cell(269, 5, strtoupper($dept) . ' - ATTENDANCE MANAGEMENT SYSTEM', 0, 1, 'C');

        $this->SetTextColor(200, 220, 255);
        $this->SetFont('helvetica', 'I', 7.5);
        $this->SetXY(14, 23);
        $this->Cell(269, 5, 'Official Academic Registry Record | Examination Gating & Statutory 75% Attendance Compliance', 0, 1, 'C');

        $this->Ln(6);
    }

    public function Footer(): void
    {
        $this->SetY(-12);
        $this->SetFont('helvetica', 'I', 7.5);
        $this->SetTextColor(120, 120, 120);

        // Footer line
        $this->SetDrawColor(200, 200, 200);
        $this->Line(12, $this->h - 13, 285, $this->h - 13);

        $dateStr = $this->reportData['generated_at'] ?? date('Y-m-d H:i');
        $this->Cell(130, 8, 'Attendee Academic System | Generated on ' . $dateStr . ' | Confidential', 0, 0, 'L');
        $this->Cell(143, 8, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R');
    }

    public function generate(string $filePath): void
    {
        $this->AddPage();

        // ─── Document Title ──────────────────────────────────────────────────
        $this->SetY(32);
        $this->SetFont('helvetica', 'B', 12);
        $this->SetTextColor(26, 54, 93);
        $reportTitle = $this->reportData['report_title'] ?? 'ACADEMIC ATTENDANCE & EXAMINATION ELIGIBILITY REPORT';
        $this->Cell(273, 6, $reportTitle, 0, 1, 'L');

        // ─── Metadata Cards (Course & Lecturer Info) ─────────────────────────
        $this->SetFillColor(245, 247, 250);
        $this->SetDrawColor(220, 225, 235);
        $this->Rect(12, 39, 273, 16, 'DF');

        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetTextColor(70, 70, 70);
        $this->SetXY(14, 40);
        $this->Cell(24, 5, 'Course:', 0, 0, 'L');
        $this->SetFont('helvetica', '', 8.5);
        $this->SetTextColor(20, 20, 20);
        $courseText = ($this->reportData['course_code'] ?? 'ALL') . ' - ' . ($this->reportData['course_name'] ?? 'All Assigned Courses');
        $this->Cell(95, 5, substr($courseText, 0, 50), 0, 0, 'L');

        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetTextColor(70, 70, 70);
        $this->Cell(24, 5, 'Lecturer:', 0, 0, 'L');
        $this->SetFont('helvetica', '', 8.5);
        $this->SetTextColor(20, 20, 20);
        $lecText = ($this->reportData['lecturer_name'] ?? 'N/A') . ' (' . ($this->reportData['staff_number'] ?? 'LEC') . ')';
        $this->Cell(65, 5, substr($lecText, 0, 35), 0, 0, 'L');

        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetTextColor(70, 70, 70);
        $this->Cell(24, 5, 'Date Range:', 0, 0, 'L');
        $this->SetFont('helvetica', '', 8.5);
        $this->SetTextColor(20, 20, 20);
        $periodText = $this->reportData['period'] ?? 'Entire Semester';
        $this->Cell(41, 5, $periodText, 0, 1, 'L');

        $this->SetXY(14, 47);
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetTextColor(70, 70, 70);
        $this->Cell(24, 5, 'Report Type:', 0, 0, 'L');
        $this->SetFont('helvetica', '', 8.5);
        $this->SetTextColor(20, 20, 20);
        $this->Cell(95, 5, $this->reportData['report_type'] ?? 'Comprehensive', 0, 0, 'L');

        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetTextColor(70, 70, 70);
        $this->Cell(24, 5, 'Status:', 0, 0, 'L');
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetTextColor(22, 101, 52); // Green
        $this->Cell(65, 5, 'Official Audited Record', 0, 0, 'L');

        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetTextColor(70, 70, 70);
        $this->Cell(24, 5, 'Generated:', 0, 0, 'L');
        $this->SetFont('helvetica', '', 8.5);
        $this->SetTextColor(20, 20, 20);
        $this->Cell(41, 5, $this->reportData['generated_at'] ?? date('Y-m-d H:i'), 0, 1, 'L');

        // ─── Executive Summary KPI Cards ──────────────────────────────────────
        $this->SetY(58);
        $kpis = $this->reportData['summary_kpis'] ?? [];
        $totalEnrolled = $kpis['total_enrolled'] ?? 0;
        $totalSessions = $kpis['total_sessions'] ?? 0;
        $avgRate = $kpis['avg_attendance_rate'] ?? 0;
        $eligibleCount = $kpis['eligible_count'] ?? 0;
        $atRiskCount = $kpis['at_risk_count'] ?? 0;
        $debarredCount = $kpis['debarred_count'] ?? 0;
        $integrityIndex = $kpis['integrity_index'] ?? 100;

        $eligiblePct = $totalEnrolled > 0 ? round(($eligibleCount / $totalEnrolled) * 100) : 0;
        $debarredPct = $totalEnrolled > 0 ? round(($debarredCount / $totalEnrolled) * 100) : 0;

        $cardW = 52.6; // (273 - 4*2.5)/5 = 52.6
        $gap = 2.5;

        // Card 1: Total Enrolled & Sessions
        $this->renderKpiCard(12, 58, $cardW, 16, 'Enrolled Students', (string)$totalEnrolled, $totalSessions . ' Sessions Held', [235, 242, 250], [26, 54, 93]);
        // Card 2: Average Attendance Rate
        $this->renderKpiCard(12 + ($cardW + $gap), 58, $cardW, 16, 'Class Attendance Health', $avgRate . '%', 'Benchmark: >= 75%', [236, 253, 245], [21, 128, 61]);
        // Card 3: Exam Eligible Students
        $this->renderKpiCard(12 + 2 * ($cardW + $gap), 58, $cardW, 16, 'Exam Eligible (>=75%)', $eligibleCount . ' Students', $eligiblePct . '% of class qualified', [236, 253, 245], [21, 128, 61]);
        // Card 4: Exam Debarred / At Risk
        $this->renderKpiCard(12 + 3 * ($cardW + $gap), 58, $cardW, 16, 'Debarred (<60%) / Risk', $debarredCount . ' Barred | ' . $atRiskCount . ' Risk', $debarredPct . '% ineligible', [254, 242, 242], [185, 28, 28]);
        // Card 5: Security & Verification Index
        $this->renderKpiCard(12 + 4 * ($cardW + $gap), 58, $cardW, 16, 'Verification Trust Index', $integrityIndex . '%', 'GPS, Wi-Fi & Device verified', [240, 244, 255], [30, 64, 175]);

        // ─── Student Decision Matrix Table ───────────────────────────────────
        $this->SetY(78);
        $this->SetFont('helvetica', 'B', 10);
        $this->SetTextColor(26, 54, 93);
        $this->Cell(180, 6, '1. STUDENT ATTENDANCE & EXAMINATION ELIGIBILITY DECISION MATRIX', 0, 0, 'L');
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(93, 6, '* Statutory Rule: Minimum 75% lecture attendance required to sit examinations', 0, 1, 'R');

        // Table Header
        $this->SetFillColor(26, 54, 93);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('helvetica', 'B', 8);

        $cols = [
            ['name' => '#', 'w' => 10, 'align' => 'C'],
            ['name' => 'Registration No', 'w' => 38, 'align' => 'L'],
            ['name' => 'Student Full Name', 'w' => 52, 'align' => 'L'],
            ['name' => 'Programme', 'w' => 36, 'align' => 'L'],
            ['name' => 'Sessions', 'w' => 18, 'align' => 'C'],
            ['name' => 'Attended', 'w' => 18, 'align' => 'C'],
            ['name' => 'Late', 'w' => 14, 'align' => 'C'],
            ['name' => 'Rate %', 'w' => 18, 'align' => 'C'],
            ['name' => 'Exam Eligibility', 'w' => 31, 'align' => 'C'],
            ['name' => 'Action / Decision', 'w' => 38, 'align' => 'L'],
        ];

        foreach ($cols as $col) {
            $this->Cell($col['w'], 6.5, $col['name'], 1, 0, $col['align'], true);
        }
        $this->Ln();

        // Table Rows
        $students = $this->reportData['students_matrix'] ?? [];
        $fill = false;
        $rowNum = 1;

        $this->SetFont('helvetica', '', 7.8);

        if (empty($students)) {
            $this->SetTextColor(100, 100, 100);
            $this->Cell(273, 10, 'No student attendance records found matching the specified parameters.', 1, 1, 'C');
        } else {
            foreach ($students as $st) {
                // Check page break trigger
                if ($this->GetY() > 185) {
                    $this->AddPage();
                    // Re-render header on new page
                    $this->SetFillColor(26, 54, 93);
                    $this->SetTextColor(255, 255, 255);
                    $this->SetFont('helvetica', 'B', 8);
                    foreach ($cols as $col) {
                        $this->Cell($col['w'], 6.5, $col['name'], 1, 0, $col['align'], true);
                    }
                    $this->Ln();
                    $this->SetFont('helvetica', '', 7.8);
                }

                $fillColor = $fill ? [248, 250, 252] : [255, 255, 255];
                $this->SetFillColor($fillColor[0], $fillColor[1], $fillColor[2]);
                $this->SetDrawColor(226, 232, 240);

                // Row values
                $this->SetTextColor(50, 50, 50);
                $this->Cell(10, 6, (string)$rowNum, 1, 0, 'C', true);
                $this->Cell(38, 6, substr($st['reg_no'] ?? 'N/A', 0, 20), 1, 0, 'L', true);
                $this->Cell(52, 6, substr($st['name'] ?? 'N/A', 0, 30), 1, 0, 'L', true);
                $this->Cell(36, 6, substr($st['programme'] ?? 'N/A', 0, 20), 1, 0, 'L', true);
                $this->Cell(18, 6, (string)($st['sessions_held'] ?? 0), 1, 0, 'C', true);
                $this->Cell(18, 6, (string)($st['attended'] ?? 0), 1, 0, 'C', true);
                $this->Cell(14, 6, (string)($st['late'] ?? 0), 1, 0, 'C', true);

                // Rate % with color
                $rate = (float)($st['rate'] ?? 0);
                if ($rate >= 75) $this->SetTextColor(22, 101, 52); // green
                elseif ($rate >= 60) $this->SetTextColor(180, 83, 9); // amber
                else $this->SetTextColor(185, 28, 28); // red
                $this->SetFont('helvetica', 'B', 7.8);
                $this->Cell(18, 6, number_format($rate, 1) . '%', 1, 0, 'C', true);

                // Eligibility Status Badge
                $eligibility = $st['eligibility'] ?? 'ELIGIBLE';
                if ($eligibility === 'ELIGIBLE') {
                    $this->SetTextColor(22, 101, 52);
                    $this->Cell(31, 6, 'ELIGIBLE', 1, 0, 'C', true);
                } elseif ($eligibility === 'AT RISK') {
                    $this->SetTextColor(180, 83, 9);
                    $this->Cell(31, 6, 'AT RISK', 1, 0, 'C', true);
                } else {
                    $this->SetTextColor(185, 28, 28);
                    $this->Cell(31, 6, 'DEBARRED', 1, 0, 'C', true);
                }

                // Action Recommendation
                $this->SetFont('helvetica', '', 7.3);
                $this->SetTextColor(40, 40, 40);
                $rec = $st['recommendation'] ?? ($rate >= 75 ? 'Qualified for Exam' : 'Debarred from Exam');
                $this->Cell(38, 6, substr($rec, 0, 24), 1, 1, 'L', true);

                $fill = !$fill;
                $rowNum++;
            }
        }

        // ─── Section 2: Session Breakdown (if space permits or on next page) ─
        $sessions = $this->reportData['sessions_breakdown'] ?? [];
        if (!empty($sessions)) {
            if ($this->GetY() > 150) {
                $this->AddPage();
            } else {
                $this->Ln(4);
            }

            $this->SetFont('helvetica', 'B', 10);
            $this->SetTextColor(26, 54, 93);
            $this->Cell(273, 6, '2. COURSE SESSIONS & CLASS TURNOUT AUDIT', 0, 1, 'L');

            $this->SetFillColor(71, 85, 105);
            $this->SetTextColor(255, 255, 255);
            $this->SetFont('helvetica', 'B', 8);

            $sessCols = [
                ['name' => 'Sess #', 'w' => 16, 'align' => 'C'],
                ['name' => 'Date & Start Time', 'w' => 45, 'align' => 'L'],
                ['name' => 'Room / Venue', 'w' => 40, 'align' => 'L'],
                ['name' => 'Course Unit', 'w' => 60, 'align' => 'L'],
                ['name' => 'Attended Headcount', 'w' => 40, 'align' => 'C'],
                ['name' => 'Turnout Rate %', 'w' => 36, 'align' => 'C'],
                ['name' => 'Session Status', 'w' => 36, 'align' => 'C'],
            ];

            foreach ($sessCols as $sc) {
                $this->Cell($sc['w'], 6, $sc['name'], 1, 0, $sc['align'], true);
            }
            $this->Ln();

            $this->SetFont('helvetica', '', 7.8);
            $sFill = false;
            $sIdx = 1;
            foreach ($sessions as $sess) {
                if ($this->GetY() > 185) {
                    $this->AddPage();
                    $this->SetFillColor(71, 85, 105);
                    $this->SetTextColor(255, 255, 255);
                    $this->SetFont('helvetica', 'B', 8);
                    foreach ($sessCols as $sc) {
                        $this->Cell($sc['w'], 6, $sc['name'], 1, 0, $sc['align'], true);
                    }
                    $this->Ln();
                    $this->SetFont('helvetica', '', 7.8);
                }

                $this->SetFillColor($sFill ? 248 : 255, $sFill ? 250 : 255, $sFill ? 252 : 255);
                $this->SetTextColor(40, 40, 40);

                $this->Cell(16, 5.5, (string)$sIdx, 1, 0, 'C', true);
                $this->Cell(45, 5.5, $sess['date_time'] ?? 'N/A', 1, 0, 'L', true);
                $this->Cell(40, 5.5, substr($sess['room'] ?? 'N/A', 0, 22), 1, 0, 'L', true);
                $this->Cell(60, 5.5, substr($sess['course'] ?? 'N/A', 0, 35), 1, 0, 'L', true);
                $this->Cell(40, 5.5, (string)($sess['attended_count'] ?? 0), 1, 0, 'C', true);
                $sRate = (float)($sess['attendance_rate'] ?? 0);
                $this->Cell(36, 5.5, number_format($sRate, 1) . '%', 1, 0, 'C', true);
                $this->Cell(36, 5.5, strtoupper($sess['status'] ?? 'COMPLETED'), 1, 1, 'C', true);

                $sFill = !$sFill;
                $sIdx++;
            }
        }

        // ─── Section 3: Official Sign-Off & Verification Block ───────────────
        if ($this->GetY() > 160) {
            $this->AddPage();
        } else {
            $this->Ln(6);
        }

        $this->SetFillColor(248, 250, 252);
        $this->SetDrawColor(203, 213, 225);
        $signY = $this->GetY();
        $this->Rect(12, $signY, 273, 28, 'DF');

        $this->SetXY(16, $signY + 2);
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetTextColor(26, 54, 93);
        $this->Cell(265, 4.5, 'OFFICIAL ENDORSEMENT & ACADEMIC CLEARANCE SIGN-OFF', 0, 1, 'L');

        $this->SetFont('helvetica', '', 7.5);
        $this->SetTextColor(80, 80, 80);
        $this->SetXY(16, $signY + 7);
        $this->Cell(265, 4, 'I hereby certify that the attendance records above are accurate and compiled in accordance with DeKUT Examination Regulations.', 0, 1, 'L');

        // 3 Sign-off columns
        $colW = 86;
        $signBaseY = $signY + 14;

        // Lecturer
        $this->SetXY(16, $signBaseY);
        $this->SetFont('helvetica', 'B', 7.5);
        $this->SetTextColor(40, 40, 40);
        $this->Cell($colW, 4, 'Lecturer Signature: _________________________', 0, 0, 'L');

        // HOD
        $this->SetXY(16 + $colW + 5, $signBaseY);
        $this->Cell($colW, 4, 'Head of Department: _________________________', 0, 0, 'L');

        // Dean
        $this->SetXY(16 + 2 * ($colW + 5), $signBaseY);
        $this->Cell($colW, 4, 'Dean of School / Faculty: __________________', 0, 1, 'L');

        $this->SetXY(16, $signBaseY + 5);
        $this->SetFont('helvetica', 'I', 7);
        $this->SetTextColor(120, 120, 120);
        $this->Cell($colW, 4, 'Date: ________________________', 0, 0, 'L');
        $this->SetXY(16 + $colW + 5, $signBaseY + 5);
        $this->Cell($colW, 4, 'Date: ________________________', 0, 0, 'L');
        $this->SetXY(16 + 2 * ($colW + 5), $signBaseY + 5);
        $this->Cell($colW, 4, 'Date: ________________________', 0, 1, 'L');

        $this->Output('F', $filePath);
    }

    protected function renderKpiCard(float $x, float $y, float $w, float $h, string $title, string $value, string $subtext, array $bg, array $text): void
    {
        $this->SetFillColor($bg[0], $bg[1], $bg[2]);
        $this->SetDrawColor(210, 220, 235);
        $this->Rect($x, $y, $w, $h, 'DF');

        $this->SetXY($x + 2, $y + 1.5);
        $this->SetFont('helvetica', 'B', 7.2);
        $this->SetTextColor(100, 116, 139);
        $this->Cell($w - 4, 3.5, strtoupper($title), 0, 1, 'L');

        $this->SetXY($x + 2, $y + 5);
        $this->SetFont('helvetica', 'B', 11);
        $this->SetTextColor($text[0], $text[1], $text[2]);
        $this->Cell($w - 4, 6, $value, 0, 1, 'L');

        $this->SetXY($x + 2, $y + 11.2);
        $this->SetFont('helvetica', '', 6.8);
        $this->SetTextColor(120, 120, 120);
        $this->Cell($w - 4, 3.5, $subtext, 0, 1, 'L');
    }
}
