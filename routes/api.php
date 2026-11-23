<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\LecturerController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\MLController;
use App\Http\Controllers\AIAssistantController;
use App\Http\Controllers\CampusDirectoryController;
use App\Http\Controllers\CampusLocationController;
use App\Http\Controllers\Admin\AdminCampusController;
use App\Http\Controllers\Api\LocationController;
use Illuminate\Support\Facades\Route;

Route::get('/locations', [LocationController::class, 'index']);
Route::get('/health', [LocationController::class, 'health']);
Route::get('/run-migration', function () {
    try {
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE attendance_sessions ADD COLUMN IF NOT EXISTS programme VARCHAR(255) NULL;');
        \Illuminate\Support\Facades\Log::info("SUCCESS: Executed ALTER TABLE attendance_sessions ADD COLUMN IF NOT EXISTS programme");
        return response()->json(['status' => 'success', 'message' => "Column 'programme' added or already exists."]);
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error("Direct SQL error: " . $e->getMessage());
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
});

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-code', [AuthController::class, 'verifyCode']);
Route::post('/verify-student', [AuthController::class, 'verifyCode']);
Route::post('/verify-lecturer', [AuthController::class, 'verifyCode']);
Route::post('/verify-admin', [AuthController::class, 'verifyCode']);
Route::post('/resend-code', [AuthController::class, 'resendVerificationCode']);
Route::post('/password/forgot', [AuthController::class, 'forgotPassword']);
Route::post('/password/reset', [AuthController::class, 'resetPassword']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Common Routes
    Route::get('/rooms', [AdminController::class, 'getRooms']);
    Route::get('/rooms/{id}/wifi', [AdminController::class, 'getRoomWifiList']);

    // Campus Directory Routes — served by CampusLocationController
    Route::prefix('campus')->group(function () {
        Route::get('/locations', [CampusLocationController::class, 'search']);
        Route::get('/buildings', [CampusLocationController::class, 'listBuildings']);
        Route::get('/buildings/{id}', [CampusLocationController::class, 'showBuilding']);
        Route::get('/buildings/{id}/rooms', [CampusLocationController::class, 'buildingRooms']);
    });

    // Admin Routes
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'getStats']);

        // Semesters
        Route::get('/semesters', [AdminController::class, 'getSemesters']);
        Route::post('/semesters', [AdminController::class, 'createSemester']);
        Route::get('/semesters/{id}', [AdminController::class, 'getSemesterDetails']);
        Route::put('/semesters/{id}', [AdminController::class, 'updateSemester']);
        Route::post('/semesters/{id}/activate', [AdminController::class, 'activateSemester']);
        Route::post('/semesters/{id}/close', [AdminController::class, 'closeSemester']);

        // Rooms & Locations
        Route::get('/rooms', [AdminController::class, 'getRooms']);
        Route::post('/rooms', [AdminController::class, 'createRoom']);
        Route::get('/rooms/{id}', [AdminController::class, 'getRoomDetails']);
        Route::put('/rooms/{id}', [AdminController::class, 'updateRoom']);
        Route::post('/rooms/{id}/activate', [AdminController::class, 'activateRoom']);
        Route::post('/rooms/{id}/deactivate', [AdminController::class, 'deactivateRoom']);
        Route::delete('/rooms/{id}', [AdminController::class, 'deleteRoom']);
        Route::get('/rooms/{id}/wifi', [AdminController::class, 'getRoomWifiList']);
        Route::post('/rooms/{id}/wifi', [AdminController::class, 'addRoomWifi']);
        Route::put('/rooms/{id}/wifi/{wifiId}', [AdminController::class, 'updateRoomWifi']);
        Route::delete('/rooms/{id}/wifi/{wifiId}', [AdminController::class, 'deleteRoomWifi']);
        Route::post('/system/reset', [AdminController::class, 'resetSystem']);

        // Students Management
        Route::get('/students', [AdminController::class, 'getStudents']);
        Route::post('/students', [AdminController::class, 'addStudent']);
        Route::put('/students/{id}', [AdminController::class, 'updateStudent']);
        Route::delete('/students/{id}', [AdminController::class, 'deleteStudent']);
        Route::post('/students/{id}/reset-device', [AdminController::class, 'resetStudentDevice']);
        Route::post('/students/{id}/toggle-status', [AdminController::class, 'toggleStudentStatus']);

        // Lecturers Management
        Route::get('/lecturers', [AdminController::class, 'getLecturers']);
        Route::post('/lecturers', [AdminController::class, 'addLecturer']);
        Route::put('/lecturers/{id}', [AdminController::class, 'updateLecturer']);
        Route::delete('/lecturers/{id}', [AdminController::class, 'deleteLecturer']);
        Route::post('/lecturers/{id}/assign-course', [AdminController::class, 'assignLecturerCourse']);
        Route::delete('/lecturers/{id}/remove-course', [AdminController::class, 'removeCourseAssignment']);

        // Courses Management (Plural & Singular aliases)
        Route::get('/courses', [AdminController::class, 'getCourses']);
        Route::get('/course', [AdminController::class, 'getCourses']);
        Route::post('/courses', [AdminController::class, 'createCourse']);
        Route::post('/course', [AdminController::class, 'createCourse']);
        Route::put('/courses/{id}', [AdminController::class, 'updateCourse']);
        Route::put('/course/{id}', [AdminController::class, 'updateCourse']);
        Route::delete('/courses/{id}', [AdminController::class, 'deleteCourse']);
        Route::delete('/course/{id}', [AdminController::class, 'deleteCourse']);

        // Sessions, Records, Devices & Anomalies
        Route::get('/sessions', [AdminController::class, 'getActiveSessions']);
        Route::get('/sessions/active', [AdminController::class, 'getActiveSessions']);
        Route::get('/records', [AdminController::class, 'getAttendanceRecords']);
        Route::get('/attendance/records', [AdminController::class, 'getAttendanceRecords']);
        Route::get('/devices', [AdminController::class, 'getDevices']);
        Route::get('/anomalies', [AdminController::class, 'getAnomalies']);
        Route::post('/anomalies/{id}/resolve', [AdminController::class, 'resolveAnomaly']);

        // Settings, Analytics, Profile & Logs
        Route::post('/profile/picture', [AdminController::class, 'updateProfilePicture']);
        Route::get('/rooms/{id}/location-history', [AdminController::class, 'getRoomLocationHistory']);
        Route::get('/settings', [AdminController::class, 'getSettings']);
        Route::post('/settings/update', [AdminController::class, 'updateSettings']);
        Route::get('/analytics', [AdminController::class, 'getAnalytics']);
        Route::get('/logs', [AdminController::class, 'getLogs']);
        Route::post('/timetable/import', [AdminController::class, 'importTimetable']);

        // Campus Building & Room Management
        Route::prefix('campus')->group(function () {
            Route::post('/buildings', [AdminCampusController::class, 'storeBuilding']);
            Route::put('/buildings/{id}', [AdminCampusController::class, 'updateBuilding']);
            Route::post('/buildings/{id}/verify', [AdminCampusController::class, 'verifyBuilding']);
            Route::delete('/buildings/{id}', [AdminCampusController::class, 'deactivateBuilding']);
            Route::post('/buildings/{id}/rooms', [AdminCampusController::class, 'storeRoom']);
            Route::put('/rooms/{id}', [AdminCampusController::class, 'updateRoom']);
            Route::post('/rooms/{id}/verify', [AdminCampusController::class, 'verifyRoom']);
            Route::delete('/rooms/{id}', [AdminCampusController::class, 'deactivateRoom']);
        });
    });

    // Student Routes
    Route::prefix('student')->middleware('role:student')->group(function () {
        Route::get('/dashboard', [StudentController::class, 'getDashboardStats']);
        Route::get('/profile', [StudentController::class, 'getProfile']);
        Route::get('/active-session', [StudentController::class, 'getActiveSession']);
        Route::get('/stats', [StudentController::class, 'getAttendanceStats']);
        Route::get('/timetable', [StudentController::class, 'getTimetable']);
        Route::get('/notifications', [StudentController::class, 'getNotifications']);
        Route::post('/notifications/{id}/read', [StudentController::class, 'markNotificationRead']);
        Route::delete('/notifications/{id}', [StudentController::class, 'deleteNotification']);
        Route::post('/profile/update', [StudentController::class, 'updateProfile']);
        Route::post('/profile/picture', [StudentController::class, 'updateProfilePicture']);
        Route::post('/password/change', [StudentController::class, 'changePassword']);
        Route::post('/profile/change-password', [StudentController::class, 'changePassword']);
        Route::get('/courses', [StudentController::class, 'getEnrolledCourses']);
        Route::post('/submit-dispute', [StudentController::class, 'submitDispute']);
        Route::get('/disputes', [StudentController::class, 'getDisputes']);
        Route::post('/device-change-request', [StudentController::class, 'submitDeviceChangeRequest']);
        Route::post('/device/register', [StudentController::class, 'registerDevice']);

        // Student Attendance Routes (matching Android ApiService)
        Route::middleware(['room.network'])->group(function () {
            Route::post('/attendance', [AttendanceController::class, 'checkIn']);
        });
        Route::get('/attendance/active', [StudentController::class, 'getActiveSession']);
        Route::get('/attendance', [StudentController::class, 'getAttendanceHistory']);
        Route::get('/attendance/{id}', [StudentController::class, 'getAttendanceDetails']);
    });

    // Attendance Routes (with room network restriction)
    Route::middleware(['auth:sanctum', 'role:student', 'room.network'])->group(function () {
        Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn']);
        Route::post('/student/attendance', [AttendanceController::class, 'checkIn']);
    });

    // Lecturer Routes
    Route::prefix('lecturer')->middleware('role:lecturer')->group(function () {
        Route::get('/profile', [LecturerController::class, 'getProfile']);
        Route::get('/dashboard', [LecturerController::class, 'getDashboardStats']);

        // Session creation & list (Plural, Singular & Action aliases)
        Route::get('/attendance-sessions', [LecturerController::class, 'getSessions']);
        Route::get('/attendance-session', [LecturerController::class, 'getSessions']);
        Route::post('/attendance-sessions', [LecturerController::class, 'createSession']);
        Route::post('/attendance-session', [LecturerController::class, 'createSession']);
        Route::post('/create-session', [LecturerController::class, 'createSession']);
        Route::post('/sessions', [LecturerController::class, 'createSession']);

        // Session actions (Plural & Singular)
        Route::post('/attendance-sessions/{id}/open', [LecturerController::class, 'openSession']);
        Route::post('/attendance-session/{id}/open', [LecturerController::class, 'openSession']);
        Route::post('/attendance-sessions/{id}/pause', [LecturerController::class, 'pauseSession']);
        Route::post('/attendance-session/{id}/pause', [LecturerController::class, 'pauseSession']);
        Route::post('/attendance-sessions/{id}/resume', [LecturerController::class, 'resumeSession']);
        Route::post('/attendance-session/{id}/resume', [LecturerController::class, 'resumeSession']);
        Route::post('/attendance-sessions/{id}/close', [LecturerController::class, 'closeSession']);
        Route::post('/attendance-session/{id}/close', [LecturerController::class, 'closeSession']);
        Route::post('/attendance-sessions/{id}/cancel', [LecturerController::class, 'cancelSession']);
        Route::post('/attendance-session/{id}/cancel', [LecturerController::class, 'cancelSession']);

        // Monitoring (Plural & Singular)
        Route::get('/attendance-sessions/{id}/monitor', [LecturerController::class, 'monitorAttendance']);
        Route::get('/attendance-session/{id}/monitor', [LecturerController::class, 'monitorAttendance']);
        Route::get('/sessions/{id}/live', [LecturerController::class, 'getLiveStudents']);

        // Students & Attendance Management
        Route::get('/students', [LecturerController::class, 'getStudents']);
        Route::get('/student', [LecturerController::class, 'getStudents']);
        Route::get('/students/{id}/attendance', [LecturerController::class, 'getStudentAttendance']);
        Route::get('/attendance-records', [LecturerController::class, 'getAttendanceRecords']);
        Route::get('/attendance', [LecturerController::class, 'getAttendanceRecords']);
        Route::get('/reports/attendance', [LecturerController::class, 'generateAttendanceReport']);
        Route::get('/reports/download', [LecturerController::class, 'downloadAttendanceReport']);

        Route::get('/courses', [LecturerController::class, 'getAssignedCourses']);
        Route::get('/rooms', [LecturerController::class, 'getActiveRooms']);
        Route::get('/rooms/{id}/wifi', [AdminController::class, 'getRoomWifiList']);
        Route::get('/history', [LecturerController::class, 'getAttendanceHistory']);
        Route::get('/anomalies', [LecturerController::class, 'getAnomalyAlerts']);
        Route::get('/report/{courseId}', [LecturerController::class, 'generateReport']);
    });

    // ML Subsystem Routes
    Route::prefix('ml')->group(function () {
        Route::get('/health', [MLController::class, 'getHealth']);
        Route::get('/anomalies', [MLController::class, 'getAnomalies']);
        Route::get('/anomalies/{id}', [MLController::class, 'getAnomalyDetails']);
        Route::get('/risk/students', [MLController::class, 'getRiskStudents']);
        Route::get('/analytics/attendance', [MLController::class, 'getAttendanceAnalytics']);
    });

    // AI Assistant Routes
    Route::prefix('ai')->group(function () {
        Route::post('/ask', [AIAssistantController::class, 'ask']);
        Route::get('/history', [AIAssistantController::class, 'getHistory']);
    });
});
