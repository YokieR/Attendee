<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'building_id',
        'name',
        'room_number',
        'room_code',
        'room_type',
        'building',
        'floor',
        'location_name',
        'latitude',
        'longitude',
        'osm_id',
        'osm_type',
        'wifi_identifier',
        'wifi_identifier_type',
        'wifi_name',
        'wifi_enabled',
        'description',
        'status',
        'is_verified',
        'is_active',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'latitude'    => 'double',
        'longitude'   => 'double',
        'wifi_enabled' => 'boolean',
        'is_verified' => 'boolean',
        'is_active'   => 'boolean',
        'verified_at' => 'datetime',
    ];

    // ── Relations ──────────────────────────────────────────────────────────

    public function sessions()
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function locationHistory()
    {
        return $this->hasMany(RoomLocationHistory::class)->orderBy('created_at', 'desc');
    }

    public function wifiAccessPoints()
    {
        return $this->hasMany(RoomWifiAccessPoint::class)->orderBy('created_at', 'desc');
    }

    /**
     * The building this room belongs to (structured Building record).
     * Named buildingModel to avoid collision with the legacy $building string attribute.
     */
    public function buildingModel()
    {
        return $this->belongsTo(Building::class, 'building_id');
    }

    /**
     * The admin who verified this room's location.
     */
    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // ── Scopes ─────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
