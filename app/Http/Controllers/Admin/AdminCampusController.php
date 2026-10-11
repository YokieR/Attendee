<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBuildingRequest;
use App\Http\Requests\UpdateBuildingRequest;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Models\Building;
use App\Models\Room;
use App\Helpers\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCampusController extends Controller
{
    // ── Buildings ────────────────────────────────────────────────────────────

    /**
     * Create a new building.
     * POST /api/admin/campus/buildings
     */
    public function storeBuilding(StoreBuildingRequest $request)
    {
        $data = $request->validated();

        // Auto-generate slug from name if not supplied
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $building = Building::create($data);

        AuditLogger::log(
            'building_created',
            "Admin created campus building: {$building->name}",
            $building
        );

        return response()->json($building, 201);
    }

    /**
     * Update an existing building.
     * PUT /api/admin/campus/buildings/{id}
     */
    public function updateBuilding(UpdateBuildingRequest $request, $id)
    {
        $building = Building::findOrFail($id);
        $data = $request->validated();

        // Regenerate slug when name changes and slug is not explicitly provided
        if (!empty($data['name']) && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $building->update($data);

        AuditLogger::log(
            'building_updated',
            "Admin updated campus building: {$building->name}",
            $building
        );

        return response()->json($building);
    }

    /**
     * Mark a building as verified.
     * POST /api/admin/campus/buildings/{id}/verify
     */
    public function verifyBuilding(Request $request, $id)
    {
        $building = Building::findOrFail($id);

        $building->update([
            'is_verified' => true,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        AuditLogger::log(
            'building_verified',
            "Admin verified campus building location: {$building->name}",
            $building
        );

        return response()->json($building);
    }

    /**
     * Soft-deactivate a building (does NOT hard-delete).
     * DELETE /api/admin/campus/buildings/{id}
     */
    public function deactivateBuilding(Request $request, $id)
    {
        $building = Building::findOrFail($id);

        $building->update(['is_active' => false]);

        AuditLogger::log(
            'building_deactivated',
            "Admin deactivated campus building: {$building->name}",
            $building
        );

        return response()->json(null, 204);
    }

    // ── Rooms ────────────────────────────────────────────────────────────────

    /**
     * Create a room under a building.
     * POST /api/admin/campus/buildings/{id}/rooms
     */
    public function storeRoom(StoreRoomRequest $request, $id)
    {
        $building = Building::findOrFail($id);
        $data = $request->validated();
        $data['building_id'] = $building->id;

        // Keep legacy 'building' string column in sync
        $data['building'] = $building->name;

        // Map room_name → name for legacy column compatibility
        if (!empty($data['room_name'])) {
            $data['name'] = $data['room_name'];
        }

        $room = Room::create($data);

        AuditLogger::log(
            'room_created',
            "Admin created room: {$room->name} in {$building->name}",
            $room
        );

        return response()->json($room, 201);
    }

    /**
     * Update a room.
     * PUT /api/admin/campus/rooms/{id}
     */
    public function updateRoom(UpdateRoomRequest $request, $id)
    {
        $room = Room::findOrFail($id);
        $data = $request->validated();

        // Keep legacy 'name' column in sync when room_name changes
        if (!empty($data['room_name'])) {
            $data['name'] = $data['room_name'];
        }

        $room->update($data);

        AuditLogger::log(
            'room_updated',
            "Admin updated room: {$room->name}",
            $room
        );

        return response()->json($room);
    }

    /**
     * Mark a room as verified.
     * POST /api/admin/campus/rooms/{id}/verify
     */
    public function verifyRoom(Request $request, $id)
    {
        $room = Room::findOrFail($id);

        $room->update([
            'is_verified' => true,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        AuditLogger::log(
            'room_verified',
            "Admin verified room location: {$room->name}",
            $room
        );

        return response()->json($room);
    }

    /**
     * Soft-deactivate a room (does NOT hard-delete).
     * DELETE /api/admin/campus/rooms/{id}
     */
    public function deactivateRoom(Request $request, $id)
    {
        $room = Room::findOrFail($id);

        $room->update(['is_active' => false]);

        AuditLogger::log(
            'room_deactivated',
            "Admin deactivated room: {$room->name}",
            $room
        );

        return response()->json(null, 204);
    }
}
