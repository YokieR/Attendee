<?php

namespace App\Providers;

use App\Models\Building;
use App\Models\Room;
use App\Policies\BuildingPolicy;
use App\Policies\RoomPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider;

class AppServiceProvider extends AuthServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Building::class => BuildingPolicy::class,
        Room::class     => RoomPolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('attendance_sessions') && !\Illuminate\Support\Facades\Schema::hasColumn('attendance_sessions', 'programme')) {
                \Illuminate\Support\Facades\DB::statement('ALTER TABLE attendance_sessions ADD COLUMN IF NOT EXISTS programme VARCHAR(255) NULL;');
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }
    }
}
