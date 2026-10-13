<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CampusDirectorySeeder extends Seeder
{
    public function run(): void
    {
        $adminId = \App\Models\User::where('role', 'admin')->value('id');

        $buildingsData = [
            [
                'name' => 'Batian Library',
                'code' => 'BAT',
                'category' => 'library',
                'aliases' => json_encode(['Batian', 'Main Library', 'DeKUT Library']),
                'latitude' => -0.3975000,
                'longitude' => 36.9581000,
                'description' => 'Batian Library & Learning Resource Centre at DeKUT Main Campus',
                'is_verified' => true,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ],
            [
                'name' => 'Resource Centre',
                'code' => 'RC1',
                'category' => 'academic_block',
                'aliases' => json_encode(['Resource Centre 1', 'Campus Center', 'RC 1']),
                'latitude' => -0.3980120,
                'longitude' => 36.9588900,
                'description' => 'Resource Centre 1 Main Academic Block & Auditorium',
                'is_verified' => true,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ],
            [
                'name' => 'Resource Centre 2',
                'code' => 'RC2',
                'category' => 'academic_block',
                'aliases' => json_encode(['RC2', 'RC 2', 'RCL2']),
                'latitude' => -0.3980120,
                'longitude' => 36.9588900,
                'description' => 'Resource Centre 2 Computer Labs & Lecture Halls',
                'is_verified' => true,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ],
            [
                'name' => 'Resource Centre 3',
                'code' => 'RC3',
                'category' => 'academic_block',
                'aliases' => json_encode(['RC3', 'RC 3', 'PGSR', 'PG_SR']),
                'latitude' => -0.3985100,
                'longitude' => 36.9592100,
                'description' => 'Resource Centre 3 Postgraduate Seminar Rooms & Lecture Halls',
                'is_verified' => true,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ],
            [
                'name' => 'Science & ICT Block',
                'code' => 'SICT',
                'category' => 'academic_block',
                'aliases' => json_encode(['ICT Block', 'Science Block', 'SICT Block']),
                'latitude' => -0.3968000,
                'longitude' => 36.9575000,
                'description' => 'School of Computer Science & Information Technology Building',
                'is_verified' => true,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ],
            [
                'name' => 'Main Library',
                'code' => 'LIB',
                'category' => 'library',
                'aliases' => json_encode(['Library', 'DeKUT Central Library']),
                'latitude' => -0.3975000,
                'longitude' => 36.9581000,
                'description' => 'DeKUT Main Campus Central Library Wing',
                'is_verified' => true,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ],
        ];

        foreach ($buildingsData as $bData) {
            $building = Building::updateOrCreate(
                ['name' => $bData['name']],
                array_merge($bData, ['slug' => Str::slug($bData['name'])])
            );

            // Seed associated rooms if not exist
            if ($building->code === 'RC3') {
                Room::updateOrCreate(
                    ['name' => 'PG-SR'],
                    [
                        'building_id' => $building->id,
                        'building' => $building->name,
                        'floor' => 'Ground Floor',
                        'room_number' => 'PG-SR-01',
                        'room_code' => 'PG-SR',
                        'room_type' => 'lecture_hall',
                        'latitude' => -0.3985100,
                        'longitude' => 36.9592100,
                        'location_name' => 'PG-SR · Resource Centre 3',
                        'is_verified' => true,
                        'verified_by' => $adminId,
                        'verified_at' => now(),
                    ]
                );
            } elseif ($building->code === 'RC2') {
                Room::updateOrCreate(
                    ['name' => 'RCL2'],
                    [
                        'building_id' => $building->id,
                        'building' => $building->name,
                        'floor' => '1st Floor',
                        'room_number' => 'RCL2-02',
                        'room_code' => 'RCL2',
                        'room_type' => 'laboratory',
                        'latitude' => -0.3980120,
                        'longitude' => 36.9588900,
                        'location_name' => 'RCL2 · Resource Centre 2',
                        'is_verified' => true,
                        'verified_by' => $adminId,
                        'verified_at' => now(),
                    ]
                );
            }
        }
    }
}
