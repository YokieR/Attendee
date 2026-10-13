<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoomLocationHistory extends Model
{
    use HasFactory;

    protected $table = 'room_location_history';

    protected $fillable = [
        'room_id',
        'old_latitude',
        'old_longitude',
        'new_latitude',
        'new_longitude',
        'changed_by',
        'reason',
    ];

    protected $casts = [
        'old_latitude' => 'double',
        'old_longitude' => 'double',
        'new_latitude' => 'double',
        'new_longitude' => 'double',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
