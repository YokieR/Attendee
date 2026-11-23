<?php

namespace App\Services\Reports;

class AttendanceExcelReport
{
    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function generate(string $filePath): void
    {
        $xml = $this->buildXml();
        file_put_contents($filePath, $xml);
    }

    protected function buildXml(): string
    {
        $kpis = $this->data['summary_kpis'] ?? [];
        $students = $this->data['students_matrix'] ?? [];
        $sessions = $this->data['sessions_breakdown'] ?? [];
        $logs = $this->data['detailed_logs'] ?? [];

        $courseCode = htmlspecialchars($this->data['course_code'] ?? 'ALL');
        $courseName = htmlspecialchars($this->data['course_name'] ?? 'All Courses');
        $lecturer = htmlspecialchars($this->data['lecturer_name'] ?? 'N/A');
        $staffNo = htmlspecialchars($this->data['staff_number'] ?? 'LEC');
        $period = htmlspecialchars($this->data['period'] ?? 'Entire Semester');
        $generatedAt = htmlspecialchars($this->data['generated_at'] ?? date('Y-m-d H:i'));

        $totalEnrolled = $kpis['total_enrolled'] ?? 0;
        $totalSessions = $kpis['total_sessions'] ?? 0;
        $avgRate = $kpis['avg_attendance_rate'] ?? 0;
        $eligibleCount = $kpis['eligible_count'] ?? 0;
        $atRiskCount = $kpis['at_risk_count'] ?? 0;
        $debarredCount = $kpis['debarred_count'] ?? 0;
        $integrityIndex = $kpis['integrity_index'] ?? 100;

        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $out .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        $out .= ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n";
        $out .= ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n";
        $out .= ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        $out .= ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";

        // ─── Styles ──────────────────────────────────────────────────────────
        $out .= ' <Styles>' . "\n";
        // Default
        $out .= '  <Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="11" ss:Color="#000000"/></Style>' . "\n";
        // Main Title
        $out .= '  <Style ss:ID="Title"><Alignment ss:Horizontal="Left" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="16" ss:Bold="1" ss:Color="#1E3A8A"/></Style>' . "\n";
        // Subtitle
        $out .= '  <Style ss:ID="Subtitle"><Alignment ss:Horizontal="Left" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="11" ss:Italic="1" ss:Color="#475569"/></Style>' . "\n";
        // Section Header
        $out .= '  <Style ss:ID="SectionHeader"><Alignment ss:Horizontal="Left" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="13" ss:Bold="1" ss:Color="#1E3A8A"/><Borders><Bottom ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#1E3A8A"/></Borders></Style>' . "\n";
        // Table Header
        $out .= '  <Style ss:ID="Header"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Borders><Top ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/><Bottom ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0F172A"/><Left ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/><Right ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/></Borders><Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#1E3A8A" ss:Pattern="Solid"/></Style>' . "\n";
        $out .= '  <Style ss:ID="HeaderLeft"><Alignment ss:Horizontal="Left" ss:Vertical="Center" ss:WrapText="1"/><Borders><Top ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/><Bottom ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0F172A"/><Left ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/><Right ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/></Borders><Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#1E3A8A" ss:Pattern="Solid"/></Style>' . "\n";
        // KPI Card Label & Value
        $out .= '  <Style ss:ID="KpiLabel"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="9" ss:Bold="1" ss:Color="#64748B"/><Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/><Borders><Top ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Left ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Right ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders></Style>' . "\n";
        $out .= '  <Style ss:ID="KpiValue"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="14" ss:Bold="1" ss:Color="#0F172A"/><Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/><Borders><Bottom ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Left ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Right ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders></Style>' . "\n";
        // Meta Label & Value
        $out .= '  <Style ss:ID="MetaLabel"><Alignment ss:Horizontal="Right" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#334155"/></Style>' . "\n";
        $out .= '  <Style ss:ID="MetaValue"><Alignment ss:Horizontal="Left" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="10" ss:Color="#0F172A"/></Style>' . "\n";
        // Data Rows
        $out .= '  <Style ss:ID="DataCell"><Alignment ss:Horizontal="Left" ss:Vertical="Center"/><Borders><Top ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Bottom ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Left ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Right ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders><Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1E293B"/></Style>' . "\n";
        $out .= '  <Style ss:ID="DataCellCenter"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Top ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Bottom ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Left ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Right ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders><Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1E293B"/></Style>' . "\n";
        $out .= '  <Style ss:ID="DataCellNumber"><Alignment ss:Horizontal="Right" ss:Vertical="Center"/><Borders><Top ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Bottom ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Left ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Right ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders><Font ss:FontName="Calibri" ss:Size="10" ss:Color="#1E293B"/></Style>' . "\n";
        // Status Badges
        $out .= '  <Style ss:ID="StatusEligible"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#15803D"/><Interior ss:Color="#DCFCE7" ss:Pattern="Solid"/><Borders><Top ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#86EFAC"/><Bottom ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#86EFAC"/><Left ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#86EFAC"/><Right ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#86EFAC"/></Borders></Style>' . "\n";
        $out .= '  <Style ss:ID="StatusAtRisk"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#B45309"/><Interior ss:Color="#FEF3C7" ss:Pattern="Solid"/><Borders><Top ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FCD34D"/><Bottom ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FCD34D"/><Left ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FCD34D"/><Right ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FCD34D"/></Borders></Style>' . "\n";
        $out .= '  <Style ss:ID="StatusDebarred"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#B91C1C"/><Interior ss:Color="#FEE2E2" ss:Pattern="Solid"/><Borders><Top ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FCA5A5"/><Bottom ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FCA5A5"/><Left ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FCA5A5"/><Right ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FCA5A5"/></Borders></Style>' . "\n";
        $out .= ' </Styles>' . "\n";

        // ═════════════════════════════════════════════════════════════════════
        // WORKSHEET 1: Executive Summary & KPIs
        // ═════════════════════════════════════════════════════════════════════
        $out .= ' <Worksheet ss:Name="Executive Summary">' . "\n";
        $out .= '  <Table ss:DefaultRowHeight="20">' . "\n";
        $out .= '   <Column ss:Width="30"/>' . "\n";
        $out .= '   <Column ss:Width="160"/>' . "\n";
        $out .= '   <Column ss:Width="200"/>' . "\n";
        $out .= '   <Column ss:Width="160"/>' . "\n";
        $out .= '   <Column ss:Width="200"/>' . "\n";

        // Header Title
        $out .= '   <Row ss:Height="28"><Cell ss:Index="2" ss:MergeAcross="3" ss:StyleID="Title"><Data ss:Type="String">DEDAN KIMATHI UNIVERSITY OF TECHNOLOGY</Data></Cell></Row>' . "\n";
        $out .= '   <Row ss:Height="20"><Cell ss:Index="2" ss:MergeAcross="3" ss:StyleID="Subtitle"><Data ss:Type="String">ACADEMIC ATTENDANCE &amp; EXAMINATION ELIGIBILITY REPORT</Data></Cell></Row>' . "\n";
        $out .= '   <Row ss:Height="12"/>' . "\n"; // empty

        // Metadata block
        $out .= '   <Row><Cell ss:Index="2" ss:StyleID="MetaLabel"><Data ss:Type="String">Course Unit:</Data></Cell><Cell ss:StyleID="MetaValue"><Data ss:Type="String">' . "$courseCode - $courseName" . '</Data></Cell><Cell ss:StyleID="MetaLabel"><Data ss:Type="String">Lecturer / Instructor:</Data></Cell><Cell ss:StyleID="MetaValue"><Data ss:Type="String">' . "$lecturer ($staffNo)" . '</Data></Cell></Row>' . "\n";
        $out .= '   <Row><Cell ss:Index="2" ss:StyleID="MetaLabel"><Data ss:Type="String">Reporting Period:</Data></Cell><Cell ss:StyleID="MetaValue"><Data ss:Type="String">' . $period . '</Data></Cell><Cell ss:StyleID="MetaLabel"><Data ss:Type="String">Generated At:</Data></Cell><Cell ss:StyleID="MetaValue"><Data ss:Type="String">' . $generatedAt . '</Data></Cell></Row>' . "\n";
        $out .= '   <Row><Cell ss:Index="2" ss:StyleID="MetaLabel"><Data ss:Type="String">Report Classification:</Data></Cell><Cell ss:StyleID="MetaValue"><Data ss:Type="String">Official Academic Registry Audit</Data></Cell><Cell ss:StyleID="MetaLabel"><Data ss:Type="String">Statutory Rule:</Data></Cell><Cell ss:StyleID="MetaValue"><Data ss:Type="String">Minimum 75% Attendance Required</Data></Cell></Row>' . "\n";
        $out .= '   <Row ss:Height="16"/>' . "\n";

        // Section: KPIs
        $out .= '   <Row ss:Height="24"><Cell ss:Index="2" ss:MergeAcross="3" ss:StyleID="SectionHeader"><Data ss:Type="String">DECISION &amp; PERFORMANCE METRICS</Data></Cell></Row>' . "\n";
        $out .= '   <Row ss:Height="8"/>' . "\n";

        $out .= '   <Row ss:Height="18">' . "\n";
        $out .= '    <Cell ss:Index="2" ss:StyleID="KpiLabel"><Data ss:Type="String">TOTAL ENROLLED STUDENTS</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiLabel"><Data ss:Type="String">SESSIONS CONDUCTED</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiLabel"><Data ss:Type="String">AVERAGE ATTENDANCE RATE</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiLabel"><Data ss:Type="String">EXAM ELIGIBLE (&gt;=75%)</Data></Cell>' . "\n";
        $out .= '   </Row>' . "\n";

        $out .= '   <Row ss:Height="28">' . "\n";
        $out .= '    <Cell ss:Index="2" ss:StyleID="KpiValue"><Data ss:Type="Number">' . $totalEnrolled . '</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiValue"><Data ss:Type="Number">' . $totalSessions . '</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiValue"><Data ss:Type="String">' . $avgRate . '%</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiValue"><Data ss:Type="String">' . $eligibleCount . ' Students</Data></Cell>' . "\n";
        $out .= '   </Row>' . "\n";

        $out .= '   <Row ss:Height="8"/>' . "\n";

        $out .= '   <Row ss:Height="18">' . "\n";
        $out .= '    <Cell ss:Index="2" ss:StyleID="KpiLabel"><Data ss:Type="String">AT RISK STUDENTS (60-74%)</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiLabel"><Data ss:Type="String">DEBARRED FROM EXAMS (&lt;60%)</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiLabel"><Data ss:Type="String">SECURITY VERIFICATION INDEX</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiLabel"><Data ss:Type="String">REGULATORY BENCHMARK</Data></Cell>' . "\n";
        $out .= '   </Row>' . "\n";

        $out .= '   <Row ss:Height="28">' . "\n";
        $out .= '    <Cell ss:Index="2" ss:StyleID="KpiValue"><Data ss:Type="String">' . $atRiskCount . ' Students</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiValue"><Data ss:Type="String">' . $debarredCount . ' Barred</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiValue"><Data ss:Type="String">' . $integrityIndex . '% Verified</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="KpiValue"><Data ss:Type="String">&gt;= 75.0%</Data></Cell>' . "\n";
        $out .= '   </Row>' . "\n";

        $out .= '   <Row ss:Height="20"/>' . "\n";
        $out .= '   <Row ss:Height="22"><Cell ss:Index="2" ss:MergeAcross="3" ss:StyleID="Subtitle"><Data ss:Type="String">&#x2192; Switch to "Student Exam Eligibility" tab for full student clearance details.</Data></Cell></Row>' . "\n";

        $out .= '  </Table>' . "\n";
        $out .= ' </Worksheet>' . "\n";

        // ═════════════════════════════════════════════════════════════════════
        // WORKSHEET 2: Student Exam Eligibility & Action Recommendations
        // ═════════════════════════════════════════════════════════════════════
        $out .= ' <Worksheet ss:Name="Student Exam Eligibility">' . "\n";
        $out .= '  <Table ss:DefaultRowHeight="20">' . "\n";
        $out .= '   <Column ss:Width="40"/>' . "\n"; // No
        $out .= '   <Column ss:Width="140"/>' . "\n"; // Reg No
        $out .= '   <Column ss:Width="190"/>' . "\n"; // Name
        $out .= '   <Column ss:Width="160"/>' . "\n"; // Programme
        $out .= '   <Column ss:Width="90"/>' . "\n"; // Sessions
        $out .= '   <Column ss:Width="90"/>' . "\n"; // Attended
        $out .= '   <Column ss:Width="80"/>' . "\n"; // Late
        $out .= '   <Column ss:Width="95"/>' . "\n"; // Rate %
        $out .= '   <Column ss:Width="125"/>' . "\n"; // Eligibility
        $out .= '   <Column ss:Width="230"/>' . "\n"; // Recommendation

        // Header Row
        $out .= '   <Row ss:Height="26">' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">#</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="HeaderLeft"><Data ss:Type="String">Registration No</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="HeaderLeft"><Data ss:Type="String">Student Full Name</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="HeaderLeft"><Data ss:Type="String">Academic Programme</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">Sessions Held</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">Attended</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">Late</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">Attendance %</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">Exam Eligibility</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="HeaderLeft"><Data ss:Type="String">Official Academic Decision</Data></Cell>' . "\n";
        $out .= '   </Row>' . "\n";

        $idx = 1;
        foreach ($students as $st) {
            $regNo = htmlspecialchars($st['reg_no'] ?? 'N/A');
            $name = htmlspecialchars($st['name'] ?? 'N/A');
            $prog = htmlspecialchars($st['programme'] ?? 'N/A');
            $held = (int)($st['sessions_held'] ?? 0);
            $attended = (int)($st['attended'] ?? 0);
            $late = (int)($st['late'] ?? 0);
            $rate = (float)($st['rate'] ?? 0);
            $eligibility = $st['eligibility'] ?? 'ELIGIBLE';
            $rec = htmlspecialchars($st['recommendation'] ?? ($rate >= 75 ? 'Qualified for Exam' : 'Debarred from Exam'));

            $statusStyle = match ($eligibility) {
                'ELIGIBLE' => 'StatusEligible',
                'AT RISK' => 'StatusAtRisk',
                default => 'StatusDebarred',
            };

            $out .= '   <Row ss:Height="20">' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellCenter"><Data ss:Type="Number">' . $idx . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCell"><Data ss:Type="String">' . $regNo . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCell"><Data ss:Type="String">' . $name . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCell"><Data ss:Type="String">' . $prog . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellCenter"><Data ss:Type="Number">' . $held . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellCenter"><Data ss:Type="Number">' . $attended . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellCenter"><Data ss:Type="Number">' . $late . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellNumber"><Data ss:Type="String">' . number_format($rate, 1) . '%</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="' . $statusStyle . '"><Data ss:Type="String">' . $eligibility . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCell"><Data ss:Type="String">' . $rec . '</Data></Cell>' . "\n";
            $out .= '   </Row>' . "\n";

            $idx++;
        }

        $out .= '  </Table>' . "\n";
        $out .= ' </Worksheet>' . "\n";

        // ═════════════════════════════════════════════════════════════════════
        // WORKSHEET 3: Detailed Session Log
        // ═════════════════════════════════════════════════════════════════════
        $out .= ' <Worksheet ss:Name="Attendance Audit Trail">' . "\n";
        $out .= '  <Table ss:DefaultRowHeight="20">' . "\n";
        $out .= '   <Column ss:Width="40"/>' . "\n"; // No
        $out .= '   <Column ss:Width="140"/>' . "\n"; // Date/Time
        $out .= '   <Column ss:Width="140"/>' . "\n"; // Student Reg
        $out .= '   <Column ss:Width="180"/>' . "\n"; // Student Name
        $out .= '   <Column ss:Width="90"/>' . "\n"; // Course Code
        $out .= '   <Column ss:Width="120"/>' . "\n"; // Room
        $out .= '   <Column ss:Width="90"/>' . "\n"; // Status
        $out .= '   <Column ss:Width="80"/>' . "\n"; // GPS
        $out .= '   <Column ss:Width="80"/>' . "\n"; // WiFi
        $out .= '   <Column ss:Width="80"/>' . "\n"; // Device
        $out .= '   <Column ss:Width="150"/>' . "\n"; // Remarks

        $out .= '   <Row ss:Height="26">' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">#</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="HeaderLeft"><Data ss:Type="String">Check-in Date/Time</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="HeaderLeft"><Data ss:Type="String">Registration No</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="HeaderLeft"><Data ss:Type="String">Student Name</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">Course</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="HeaderLeft"><Data ss:Type="String">Venue / Room</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">Status</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">GPS</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">Wi-Fi</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="Header"><Data ss:Type="String">Device</Data></Cell>' . "\n";
        $out .= '    <Cell ss:StyleID="HeaderLeft"><Data ss:Type="String">Audit Remarks</Data></Cell>' . "\n";
        $out .= '   </Row>' . "\n";

        $logIdx = 1;
        foreach ($logs as $log) {
            $dt = htmlspecialchars($log['date_time'] ?? 'N/A');
            $reg = htmlspecialchars($log['reg_no'] ?? 'N/A');
            $nm = htmlspecialchars($log['student_name'] ?? 'N/A');
            $cCode = htmlspecialchars($log['course_code'] ?? 'N/A');
            $room = htmlspecialchars($log['room'] ?? 'N/A');
            $st = strtoupper($log['status'] ?? 'PRESENT');
            $gps = !empty($log['gps_verified']) ? 'PASSED' : 'UNCHECKED';
            $wifi = !empty($log['wifi_verified']) ? 'PASSED' : 'UNCHECKED';
            $dev = !empty($log['device_verified']) ? 'MATCHED' : 'UNCHECKED';
            $remarks = htmlspecialchars($log['remarks'] ?? 'Verified check-in');

            $out .= '   <Row ss:Height="20">' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellCenter"><Data ss:Type="Number">' . $logIdx . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCell"><Data ss:Type="String">' . $dt . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCell"><Data ss:Type="String">' . $reg . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCell"><Data ss:Type="String">' . $nm . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellCenter"><Data ss:Type="String">' . $cCode . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCell"><Data ss:Type="String">' . $room . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellCenter"><Data ss:Type="String">' . $st . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellCenter"><Data ss:Type="String">' . $gps . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellCenter"><Data ss:Type="String">' . $wifi . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCellCenter"><Data ss:Type="String">' . $dev . '</Data></Cell>' . "\n";
            $out .= '    <Cell ss:StyleID="DataCell"><Data ss:Type="String">' . $remarks . '</Data></Cell>' . "\n";
            $out .= '   </Row>' . "\n";

            $logIdx++;
        }

        $out .= '  </Table>' . "\n";
        $out .= ' </Worksheet>' . "\n";

        $out .= '</Workbook>' . "\n";

        return $out;
    }
}
