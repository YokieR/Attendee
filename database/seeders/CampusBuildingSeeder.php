<?php

namespace Database\Seeders;

use App\Models\Building;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CampusBuildingSeeder extends Seeder
{
    /**
     * Seed the initial campus building directory candidates.
     *
     * IMPORTANT: All buildings are seeded with is_verified = false.
     * An administrator must verify each building's name and coordinates
     * against an authoritative campus reference before marking it verified.
     *
     * This seeder is idempotent: running it multiple times will not create
     * duplicate records. It uses updateOrCreate keyed on slug.
     *
     * For "Science and ICT Block", the seeder also checks for any older record
     * named "Science & ICT Block" (slug: science-ict-block) and updates it in
     * place to avoid creating a duplicate building entry.
     */
    public function run(): void
    {
        $buildings = [
            [
                'name'         => 'Batian Library',
                'building_code' => null,
                'category'     => 'library',
                'aliases'      => ['Batian'],
            ],
            [
                'name'         => 'Resource Centre',
                'building_code' => null,
                'category'     => 'academic_block',
                'aliases'      => ['RC', 'RC1'],
            ],
            [
                'name'         => 'Resource Centre 2',
                'building_code' => null,
                'category'     => 'academic_block',
                'aliases'      => ['RC2'],
            ],
            [
                'name'         => 'Resource Centre 3',
                'building_code' => null,
                'category'     => 'academic_block',
                'aliases'      => ['RC3'],
            ],
            [
                'name'          => 'Science and ICT Block',
                'building_code' => null,
                'category'      => 'academic_block',
                'aliases'       => ['ICT Block', 'Sci ICT'],
                // Older variant that may exist from a previous seeder run
                '_legacy_slugs' => ['science-ict-block'],
            ],
            [
                'name'         => 'Main Library',
                'building_code' => null,
                'category'     => 'library',
                'aliases'      => ['Library'],
            ],
        ];

        foreach ($buildings as $data) {
            $slug        = Str::slug($data['name']);
            $legacySlugs = $data['_legacy_slugs'] ?? [];
            unset($data['_legacy_slugs']);

            $updateData = [
                'name'          => $data['name'],
                'slug'          => $slug,
                'building_code' => $data['building_code'],
                'category'      => $data['category'],
                'aliases'       => $data['aliases'],
                'is_verified'   => false,
                'is_active'     => true,
                'verified_by'   => null,
                'verified_at'   => null,
            ];

            // Find by canonical slug first, then fall back to any legacy slugs
            // so we update in-place rather than create a duplicate record.
            $existing = Building::where('slug', $slug)->first();

            if (!$existing && !empty($legacySlugs)) {
                $existing = Building::whereIn('slug', $legacySlugs)->first();
            }

            if ($existing) {
                $existing->update($updateData);
            } else {
                Building::create($updateData);
            }
        }
    }
}
