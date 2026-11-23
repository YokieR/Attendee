<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Seed DeKUT campus locations.
     * Note: Coordinates are approximate — TODO: verify against official DeKUT GIS source.
     */
    public function run(): void
    {
        $locations = [
            [
                'name' => 'Main Campus Gate',
                'category' => 'Landmark',
                'latitude' => -0.3916000,
                'longitude' => 36.9591000,
            ],
            [
                'name' => 'School of Business',
                'category' => 'Academic',
                'latitude' => -0.3924700,
                'longitude' => 36.9582000,
            ],
            [
                'name' => 'School of Engineering',
                'category' => 'Academic',
                'latitude' => -0.3938000,
                'longitude' => 36.9602000,
            ],
            [
                'name' => 'Resource Centre I',
                'category' => 'Facility',
                'latitude' => -0.3921000,
                'longitude' => 36.9605000,
            ],
            [
                'name' => 'Resource Centre II',
                'category' => 'Facility',
                'latitude' => -0.3910000,
                'longitude' => 36.9612000,
            ],
            [
                'name' => 'Library',
                'category' => 'Facility',
                'latitude' => -0.3920000,
                'longitude' => 36.9598000,
            ],
            [
                'name' => 'Administration Block',
                'category' => 'Landmark',
                'latitude' => -0.3918000,
                'longitude' => 36.9588000, // TODO: verify
            ],
            [
                'name' => 'Lecture Halls Complex',
                'category' => 'Academic',
                'latitude' => -0.3929000,
                'longitude' => 36.9595000, // TODO: verify
            ],
            [
                'name' => 'Main Cafeteria',
                'category' => 'Facility',
                'latitude' => -0.3932000,
                'longitude' => 36.9608000, // TODO: verify
            ],
            [
                'name' => 'Sports Ground',
                'category' => 'Facility',
                'latitude' => -0.3945000,
                'longitude' => 36.9618000, // TODO: verify
            ],
        ];

        foreach ($locations as $loc) {
            Location::updateOrCreate(
                ['name' => $loc['name']],
                $loc
            );
        }
    }
}
