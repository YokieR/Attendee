<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * Get campus locations formatted as a GeoJSON FeatureCollection.
     */
    public function index()
    {
        $locations = Location::all();

        $features = $locations->map(function ($loc) {
            return [
                'type' => 'Feature',
                'properties' => [
                    'id' => (int) $loc->id,
                    'name' => $loc->name,
                    'category' => $loc->category,
                ],
                'geometry' => [
                    'type' => 'Point',
                    // GeoJSON standard requires [longitude, latitude]
                    'coordinates' => [
                        (float) $loc->longitude,
                        (float) $loc->latitude,
                    ],
                ],
            ];
        });

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features->values(),
        ]);
    }

    /**
     * System health endpoint.
     */
    public function health()
    {
        return response()->json([
            'status' => 'ok',
        ]);
    }
}
