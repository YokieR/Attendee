<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Http\Request;

class CampusLocationController extends Controller
{
    /**
     * Search DeKUT campus directory (buildings + rooms).
     * GET /api/campus/locations?query={q}
     */
    public function search(Request $request)
    {
        $request->validate([
            'query' => 'nullable|string|max:100',
        ]);

        $query = trim($request->input('query', ''));

        if (mb_strlen($query) < 2) {
            return response()->json([
                'query'  => $query,
                'count'  => 0,
                'results' => [],
            ]);
        }

        $results = collect();

        // ── Buildings ────────────────────────────────────────────────────────
        $buildings = Building::active()
            ->search($query)
            ->orderBy('name')
            ->limit(20)
            ->get();

        foreach ($buildings as $b) {
            $results->push([
                'id'            => $b->id,
                'type'          => 'building',
                'name'          => $b->name,
                'display_name'  => $b->name,
                'building_name' => $b->name,
                'latitude'      => $b->latitude,
                'longitude'     => $b->longitude,
                'is_verified'   => (bool) $b->is_verified,
            ]);
        }

        // ── Rooms ────────────────────────────────────────────────────────────
        $like = '%' . mb_strtolower($query) . '%';

        $rooms = Room::with('buildingModel')
            ->where('is_active', true)
            ->where(function ($q) use ($like, $query) {
                $q->whereRaw('LOWER(room_name) ILIKE ?', [$like])
                  ->orWhereRaw('LOWER(room_code) ILIKE ?', [$like])
                  ->orWhereHas('buildingModel', function ($bq) use ($like) {
                      $bq->whereRaw('LOWER(name) ILIKE ?', [$like]);
                  });
            })
            ->limit(20)
            ->get();

        foreach ($rooms as $r) {
            $buildingName = $r->buildingModel ? $r->buildingModel->name : ($r->building ?? 'DeKUT Campus');
            $results->push([
                'id'            => $r->id,
                'type'          => 'room',
                'name'          => $r->room_name ?? $r->name,
                'display_name'  => ($r->room_name ?? $r->name) . ' · ' . $buildingName,
                'building_name' => $buildingName,
                'latitude'      => $r->latitude,
                'longitude'     => $r->longitude,
                'is_verified'   => (bool) $r->is_verified,
            ]);
        }

        // Buildings first, rooms after; cap total at 20
        $combined = $results->take(20)->values();

        return response()->json([
            'query'   => $query,
            'count'   => $combined->count(),
            'results' => $combined,
        ]);
    }

    /**
     * List all active buildings.
     * GET /api/campus/buildings
     */
    public function listBuildings(Request $request)
    {
        $buildings = Building::active()
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'building_code', 'category', 'aliases', 'latitude', 'longitude', 'is_verified']);

        return response()->json([
            'count'     => $buildings->count(),
            'buildings' => $buildings,
        ]);
    }

    /**
     * Show a single building with its active rooms.
     * GET /api/campus/buildings/{id}
     */
    public function showBuilding(Request $request, $id)
    {
        $building = Building::with('rooms')
            ->where('is_active', true)
            ->findOrFail($id);

        return response()->json($building);
    }

    /**
     * List active rooms for a building.
     * GET /api/campus/buildings/{id}/rooms
     */
    public function buildingRooms(Request $request, $id)
    {
        // Ensure the building itself is active
        Building::where('is_active', true)->findOrFail($id);

        $rooms = Room::where('building_id', $id)
            ->where('is_active', true)
            ->orderBy('room_name')
            ->get();

        return response()->json([
            'building_id' => (int) $id,
            'count'       => $rooms->count(),
            'rooms'       => $rooms,
        ]);
    }
}
