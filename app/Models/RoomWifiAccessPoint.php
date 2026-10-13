<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoomWifiAccessPoint extends Model
{
    use HasFactory;

    protected $table = 'room_wifi_access_points';

    protected $fillable = [
        'room_id',
        'wifi_identifier',
        'wifi_identifier_type',
        'wifi_name',
        'status',
    ];

    protected $casts = [
        'room_id' => 'integer',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
