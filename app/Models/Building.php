<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Building extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'code', 'building_code', 'category',
        'aliases', 'campus', 'description',
        'latitude', 'longitude', 'boundary_geojson',
        'is_verified', 'is_active', 'verified_by', 'verified_at',
    ];

    protected $casts = [
        'aliases'     => 'array',
        'latitude'    => 'double',
        'longitude'   => 'double',
        'is_verified' => 'boolean',
        'is_active'   => 'boolean',
        'verified_at' => 'datetime',
    ];

    // ── Relations ──────────────────────────────────────────────────────────

    public function rooms()
    {
        return $this->hasMany(Room::class)->where('is_active', true);
    }

    public function allRooms()
    {
        return $this->hasMany(Room::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // ── Scopes ─────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    /**
     * Search across name, code, building_code, slug, and aliases (JSON).
     * ILIKE = case-insensitive on PostgreSQL.
     */
    public function scopeSearch($query, string $term)
    {
        $like = '%' . $term . '%';

        return $query->where(function ($q) use ($like, $term) {
            $q->whereRaw('LOWER(name) ILIKE ?', [$like])
              ->orWhereRaw('LOWER(COALESCE(building_code,\'\')) ILIKE ?', [$like])
              ->orWhereRaw('LOWER(COALESCE(code,\'\')) ILIKE ?', [$like])
              ->orWhereRaw('LOWER(slug) ILIKE ?', [$like])
              ->orWhereRaw("aliases::text ILIKE ?", [$like]);
        });
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }
}
