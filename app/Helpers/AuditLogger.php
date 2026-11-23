<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;

class AuditLogger
{
    public static function log($action, $description, $model = null)
    {
        $userId = null;
        $user = auth()->user();

        // Only assign user_id if the authenticated user is an admin/user in the users table
        if ($user && (method_exists($user, 'getTable') && $user->getTable() === 'users')) {
            if (DB::table('users')->where('id', $user->id)->exists()) {
                $userId = $user->id;
            }
        }

        DB::table('audit_logs')->insert([
            'action' => $action,
            'description' => $description,
            'model_type' => $model ? get_class($model) : null,
            'model_id' => $model ? $model->id : null,
            'user_id' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
