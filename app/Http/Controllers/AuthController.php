<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Lecturer;
use App\Models\User;
use App\Models\Course;
use App\Mail\ResetPasswordMail;
use App\Mail\VerificationMail;
use App\Helpers\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        Log::info('Register request data:', $request->all());
        $request->validate([
            'name' => 'required|string|max:255',
            'registration_number' => 'required|string|unique:students,registration_number',
            'programme' => 'required|string|max:255',
            'department' => 'required|string|max:255',
            'year_of_study' => 'nullable|string|max:50',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                function ($attribute, $value, $fail) {
                    if (!preg_match('/^[a-zA-Z]+\.[a-zA-Z]+[0-9]+@students\.dkut\.ac\.ke$/', $value)) {
                        $fail('Registration is restricted to students with valid institutional emails.');
                    }
                },
            ],
            'password' => 'required|string|min:8|confirmed',
        ]);

        $student = Student::create([
            'full_name' => $request->name,
            'registration_number' => $request->registration_number,
            'email' => $request->email,
            'programme' => $request->programme,
            'department' => $request->department,
            'year_of_study' => $request->year_of_study,
            'password' => Hash::make($request->password),
            'is_verified' => false,
        ]);

        $code = rand(100000, 999999);
        $student->update(['verification_code' => $code]);

        try {
            Mail::to($student->email)->send(new VerificationMail($code, $student->full_name));
            Log::info("Verification code sent synchronously to student email {$student->email}");
        } catch (\Exception $e) {
            Log::error("Failed to send student verification email: " . $e->getMessage());
        }

        Log::warning("========================================");
        Log::warning(" VERIFICATION CODE FOR [{$student->email}]: $code ");
        Log::warning("========================================");

        $response = [
            'message' => 'Registration successful! Verification code sent to your email.',
            'registration_number' => $student->registration_number,
            'role' => 'student',
            'user' => $student,
        ];

        if (app()->environment('local', 'development', 'testing')) {
            $response['debug_verification_code'] = $code;
        }

        return response()->json($response);
    }

    private function findUserAndRole(string $identifier): array
    {
        $clean = trim($identifier);

        // 1. Check User table (Admin / System Users)
        $user = User::where('email', 'ILIKE', $clean)
            ->orWhere('registration_number', 'ILIKE', $clean)
            ->orWhere('staff_id', 'ILIKE', $clean)
            ->first();

        if ($user) {
            return [$user, $user->role ?? 'admin'];
        }

        // 2. Check Student table
        $student = Student::where('email', 'ILIKE', $clean)
            ->orWhere('registration_number', 'ILIKE', $clean)
            ->first();

        if ($student) {
            return [$student, 'student'];
        }

        // 3. Check Lecturer table
        $lecturer = Lecturer::where('email', 'ILIKE', $clean)
            ->orWhere('staff_number', 'ILIKE', $clean)
            ->first();

        if ($lecturer) {
            return [$lecturer, 'lecturer'];
        }

        return [null, null];
    }

    public function login(Request $request)
    {
        $request->validate([
            'registration_number' => 'required|string',
            'password' => 'required',
        ]);

        $regNumber = trim($request->registration_number);
        $password = $request->password;

        Log::info("Login attempt for: '{$regNumber}'");

        list($user, $role) = $this->findUserAndRole($regNumber);

        if (!$user) {
            Log::warning("User not found in table for: '{$regNumber}'");
            throw ValidationException::withMessages([
                'registration_number' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!Hash::check($password, $user->password)) {
            Log::warning("Password check failed for: '{$regNumber}'. Hash in DB: " . substr($user->password, 0, 10) . "...");
            throw ValidationException::withMessages([
                'registration_number' => ['The provided credentials are incorrect.'],
            ]);
        }

        Log::info("Login successful for: {$regNumber} as {$role}");

        // Check if user is verified
        if (!$user->is_verified) {
            $code = rand(100000, 999999);
            $user->update(['verification_code' => $code]);

            try {
                $name = $user->full_name ?? ($user->name ?? 'Student');
                Mail::to($user->email)->send(new VerificationMail($code, $name));
                Log::info("Verification code sent synchronously on login for {$user->email}");
            } catch (\Exception $e) {
                Log::error("Failed to send verification email on login: " . $e->getMessage());
            }

            return response()->json([
                'message' => 'First-time login verification required. Code sent to your email.',
                'registration_number' => $regNumber,
                'role' => $role
            ], 403);
        }

        $token = $user->createToken('auth_token', ["role:$role"])->plainTextToken;

        try {
            if (method_exists($user, 'update')) {
                $user->update(['last_login_at' => now()]);
            }
            AuditLogger::log(
                'user_login',
                "Logged in as {$role}: " . ($user->name ?? $user->full_name ?? $user->email),
                $user
            );
        } catch (\Exception $e) {
            Log::error("Failed to log audit event on login: " . $e->getMessage());
        }

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
            'role' => $role
        ]);
    }

    public function resendVerificationCode(Request $request)
    {
        $request->validate(['registration_number' => 'required|string']);

        $regNumber = $request->registration_number;
        list($user, $role) = $this->findUserAndRole($regNumber);

        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        if ($user->is_verified) {
            return response()->json(['message' => 'Account is already verified. Please sign in.'], 400);
        }

        $code = rand(100000, 999999);
        $user->update(['verification_code' => $code]);

        try {
            $name = $user->full_name ?? ($user->name ?? 'Student');
            Mail::to($user->email)->send(new VerificationMail($code, $name));
            Log::info("Resent verification code to {$user->email}");
        } catch (\Exception $e) {
            Log::error("Failed to resend verification email: " . $e->getMessage());
            return response()->json(['message' => 'Failed to send email: ' . $e->getMessage()], 500);
        }

        $res = ['message' => 'Verification code resent successfully to your email.'];
        if (app()->environment('local', 'development', 'testing')) {
            $res['debug_verification_code'] = $code;
        }

        return response()->json($res);
    }

    public function verifyCode(Request $request)
    {
        $request->validate([
            'registration_number' => 'required|string',
            'code' => 'required|string|size:6',
        ]);

        $regNumber = $request->registration_number;
        list($user, $role) = $this->findUserAndRole($regNumber);

        if (!$user || $user->verification_code !== $request->code) {
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        $user->update([
            'is_verified' => true,
            'verification_code' => null
        ]);

        if ($role === 'student' || $user instanceof Student) {
            $this->enrollStudentInCourses($user);
        }

        $token = $user->createToken('auth_token', ["role:$role"])->plainTextToken;

        return response()->json([
            'message' => 'Verification successful.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->fresh()->load('courses'),
            'role' => $role
        ]);
    }

    private function enrollStudentInCourses($student)
    {
        if (!$student || !($student instanceof Student)) {
            return;
        }

        $query = Course::query();

        if (!empty($student->programme) || !empty($student->department)) {
            $query->where(function($q) use ($student) {
                if (!empty($student->programme)) {
                    $q->orWhere('programme', 'ILIKE', "%{$student->programme}%")
                      ->orWhere('name', 'ILIKE', "%{$student->programme}%")
                      ->orWhere('course_code', 'ILIKE', "%{$student->programme}%");
                }
                if (!empty($student->department)) {
                    $q->orWhere('department', 'ILIKE', "%{$student->department}%");
                }
            });
        }

        $matchingCourses = $query->get();

        // Fallback: If no specific course matches the programme, enroll in all existing courses
        if ($matchingCourses->isEmpty()) {
            $matchingCourses = Course::all();
        }

        if ($matchingCourses->isNotEmpty()) {
            $student->courses()->syncWithoutDetaching($matchingCourses->pluck('id'));
            Log::info("Auto-enrolled student {$student->registration_number} into " . $matchingCourses->count() . " course(s).");
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['registration_number' => 'required|string']);

        $regNumber = $request->registration_number;
        list($user, $role) = $this->findUserAndRole($regNumber);

        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $code = rand(100000, 999999);
        $user->update(['verification_code' => $code]);

        try {
            $name = $user->full_name ?? ($user->name ?? 'User');
            Mail::to($user->email)->send(new ResetPasswordMail($code, $name));
            Log::info("Password reset code sent synchronously to {$user->email}");
        } catch (\Exception $e) {
            Log::error("Failed to send reset email: " . $e->getMessage());
            return response()->json(['message' => 'Failed to send reset code: ' . $e->getMessage()], 500);
        }

        return response()->json(['message' => 'Reset code sent to your email.']);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'registration_number' => 'required|string',
            'code' => 'required|string|size:6',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $regNumber = $request->registration_number;
        list($user, $role) = $this->findUserAndRole($regNumber);

        if (!$user || $user->verification_code !== $request->code) {
            return response()->json(['message' => 'Invalid or expired reset code.'], 422);
        }

        $user->update([
            'password' => Hash::make($request->password),
            'verification_code' => null
        ]);

        return response()->json(['message' => 'Password reset successful.']);
    }
}
