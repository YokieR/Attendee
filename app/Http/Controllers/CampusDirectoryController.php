<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Room;
use App\Helpers\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CampusDirectoryController extends Controller
{
    /**
     * Search authoritative DeKUT campus directory (Buildings & Rooms).
     */
    public function search(Request $request)
    {
        $query = trim($request->input('query', ''));
        $lat = $request->input('lat') ? (float) $request->input('lat') : null;
        $lng = $request->input('lng') ? (float) $request->input('lng') : null;

        $results = collect();

        if (!empty($query)) {
            $queryLower = strtolower($query);

            // 1. Search Buildings by Name, Code or Aliases
            $buildings = Building::where('is_active', true)
                ->get()
                ->filter(function ($b) use ($queryLower) {
                    $aliases = is_array($b->aliases) ? $b->aliases : json_decode($b->aliases, true) ?? [];
                    if (str_contains(strtolower($b->name), $queryLower) ||
                        str_contains(strtolower($b->code ?? ''), $queryLower)) {
                        return true;
                    }
                    foreach ($aliases as $alias) {
                        if (str_contains(strtolower($alias), $queryLower)) {
                            return true;
                        }
                    }
                    return false;
                });

            foreach ($buildings as $b) {
                $results->push([
                    'type' => 'building',
                    'id' => $b->id,
                    'name' => $b->name,
                    'code' => $b->code,
                    'category' => $b->category,
                    'display_name' => $b->name . ($b->code ? " ({$b->code})" : ""),
                    'latitude' => (float) $b->latitude,
                    'longitude' => (float) $b->longitude,
                    'is_verified' => (bool) $b->is_verified,
                ]);
            }

            // 2. Search Rooms by Name, Number or Code
            $rooms = Room::with('buildingModel')
                ->where('status', 'active')
                ->where(function ($q) use ($queryLower) {
                    $q->whereRaw('LOWER(name) LIKE ?', ["%{$queryLower}%"])
                      ->orWhereRaw('LOWER(room_number) LIKE ?', ["%{$queryLower}%"])
                      ->orWhereRaw('LOWER(room_code) LIKE ?', ["%{$queryLower}%"]);
                })
                ->get();

            foreach ($rooms as $r) {
                $bName = $r->buildingModel ? $r->buildingModel->name : ($r->building ?? 'DeKUT Campus');
                $results->push([
                    'type' => 'room',
                    'id' => $r->id,
                    'building_id' => $r->building_id,
                    'name' => $r->name,
                    'room_number' => $r->room_number,
                    'building' => $bName,
                    'display_name' => "{$r->name} · {$bName}",
                    'latitude' => (float) $r->latitude,
                    'longitude' => (float) $r->longitude,
                    'is_verified' => (bool) $r->is_verified,
                ]);
            }
        } elseif ($lat !== null && $lng !== null) {
            // Reverse Lookup: Find nearest building/room within 100 meters
            $buildings = Building::where('is_active', true)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get();

            $nearestBuilding = null;
            $minDistance = 999999;

            foreach ($buildings as $b) {
                $dist = $this->haversineMeters($lat, $lng, (float) $b->latitude, (float) $b->longitude);
                if ($dist < $minDistance) {
                    $minDistance = $dist;
                    $nearestBuilding = $b;
                }
            }

            if ($nearestBuilding && $minDistance <= 100) {
                $results->push([
                    'type' => 'building',
                    'id' => $nearestBuilding->id,
                    'name' => $nearestBuilding->name,
                    'display_name' => $nearestBuilding->name,
                    'distance_meters' => round($minDistance, 1),
                    'latitude' => (float) $nearestBuilding->latitude,
                    'longitude' => (float) $nearestBuilding->longitude,
                    'is_verified' => (bool) $nearestBuilding->is_verified,
                ]);
            }
        }

        return response()->json([
            'query' => $query,
            'count' => $results->count(),
            'locations' => $results->values()
        ]);
    }

    /**
     * Get all active campus buildings.
     */
    public function getBuildings()
    {
        $buildings = Building::where('is_active', true)
            ->with('rooms')
            ->orderBy('name')
            ->get();

        return response()->json($buildings);
    }

    /**
     * Get specific building details.
     */
    public function getBuildingDetails($id)
    {
        $building = Building::with('rooms')->findOrFail($id);
        return response()->json($building);
    }

    /**
     * Get rooms for a building.
     */
    public function getBuildingRooms($id)
    {
        $rooms = Room::where('building_id', $id)
            ->where('status', 'active')
            ->get();

        return response()->json($rooms);
    }

    /**
     * Admin: Create building
     */
    public function createBuilding(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'category' => 'nullable|string',
            'aliases' => 'nullable|array',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'boundary_geojson' => 'nullable|string',
        ]);

        $data['slug'] = Str::slug($data['name']);
        if (isset($data['aliases'])) {
            $data['aliases'] = json_encode($data['aliases']);
        }

        $building = Building::create($data);
        AuditLogger::log('building_created', "Created campus building: {$building->name}", $building);

        return response()->json($building, 217);
    }

    /**
     * Admin: Verify building location
     */
    public function verifyBuilding(Request $request, $id)
    {
        $building = Building::findOrFail($id);
        $user = $request->user();

        $building->update([
            'is_verified' => true,
            'verified_by' => $user ? $user->id : null,
            'verified_at' => now(),
        ]);

        AuditLogger::log('building_verified', "Verified campus building location: {$building->name}", $building);
        return response()->json(['message' => 'Building verified successfully', 'building' => $building]);
    }

    /**
     * Calculate Haversine distance in meters between two lat/lng coordinates.
     */
    private function haversineMeters($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // meters
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}
