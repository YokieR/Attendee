<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\AttendanceSession;

class CheckRoomNetwork
{
    /**
     * Handle incoming request to verify student is connected to the room's admin-selected Wi-Fi network.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $sessionId = $request->input('session_id');
        if (!$sessionId) {
            return response()->json([
                'success' => false,
                'message' => 'Attendance session ID is required.'
            ], 422);
        }

        $session = AttendanceSession::with('room.wifiAccessPoints')->find($sessionId);
        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Attendance session not found.'
            ], 404);
        }

        // Collect authorized BSSIDs/identifiers for the room selected by the admin
        $authorizedBssids = collect();

        if (!empty($session->wifi_bssid)) {
            $authorizedBssids->push(strtoupper(trim($session->wifi_bssid)));
        }

        if ($session->room_id) {
            $room = $session->room;
            if ($room) {
                if (!empty($room->wifi_identifier)) {
                    $authorizedBssids->push(strtoupper(trim($room->wifi_identifier)));
                }
                foreach ($room->wifiAccessPoints as $ap) {
                    if ($ap->status === 'active' && !empty($ap->wifi_identifier)) {
                        $authorizedBssids->push(strtoupper(trim($ap->wifi_identifier)));
                    }
                }
            }
        }

        $authorizedBssids = $authorizedBssids->unique()->filter();

        // If admin configured Wi-Fi for this room/session, verify student's connected network
        if ($authorizedBssids->isNotEmpty()) {
            $studentBssid = strtoupper(trim(
                $request->input('bssid') ??
                $request->input('wifi_bssid') ??
                $request->input('wifi_identifier') ?? ''
            ));
            $studentBssid = str_replace(['"', "'"], '', $studentBssid);

            if (empty($studentBssid)) {
                return response()->json([
                    'success' => false,
                    'reason' => 'WIFI_DISABLED',
                    'message' => 'You must be connected to the authorized classroom Wi-Fi selected by the admin to register your class attendance.'
                ], 403);
            }

            if (!$authorizedBssids->contains($studentBssid)) {
                return response()->json([
                    'success' => false,
                    'reason' => 'WIFI_MISMATCH',
                    'message' => 'Network mismatch: You are not connected to the classroom network designated by the administrator for this room.'
                ], 403);
            }
        }

        return $next($request);
    }
}
