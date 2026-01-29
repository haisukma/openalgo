<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModelHasRolesTableSeeder extends Seeder
{
    /**
     * Seeds the model_has_roles table.
     *
     * This function inserts predefined roles into the model_has_roles table.
     *
     * @return void
     */
    public function run()
    {
        $modelRoles = [
            ['role_id' => 1, 'model_type' => 'App\\Models\\User', 'model_id' => 1],
            ['role_id' => 2, 'model_type' => 'App\\Models\\User', 'model_id' => 2],
            ['role_id' => 3, 'model_type' => 'App\\Models\\User', 'model_id' => 3],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 98],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 103],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 104],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 105],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 109],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 111],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 113],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 115],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 116],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 117],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 118],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 122],
            ['role_id' => 11, 'model_type' => 'App\\Models\\User', 'model_id' => 129],
            ['role_id' => 12, 'model_type' => 'App\\Models\\User', 'model_id' => 110],
            ['role_id' => 12, 'model_type' => 'App\\Models\\User', 'model_id' => 112],
            ['role_id' => 12, 'model_type' => 'App\\Models\\User', 'model_id' => 115],
            ['role_id' => 13, 'model_type' => 'App\\Models\\User', 'model_id' => 99],
            ['role_id' => 13, 'model_type' => 'App\\Models\\User', 'model_id' => 114],
            ['role_id' => 13, 'model_type' => 'App\\Models\\User', 'model_id' => 115],
            ['role_id' => 13, 'model_type' => 'App\\Models\\User', 'model_id' => 120],
            ['role_id' => 13, 'model_type' => 'App\\Models\\User', 'model_id' => 123],
            ['role_id' => 13, 'model_type' => 'App\\Models\\User', 'model_id' => 125],
            ['role_id' => 13, 'model_type' => 'App\\Models\\User', 'model_id' => 126],
            ['role_id' => 13, 'model_type' => 'App\\Models\\User', 'model_id' => 127],
            ['role_id' => 13, 'model_type' => 'App\\Models\\User', 'model_id' => 128],
            ['role_id' => 14, 'model_type' => 'App\\Models\\User', 'model_id' => 102],
            ['role_id' => 14, 'model_type' => 'App\\Models\\User', 'model_id' => 106],
            ['role_id' => 14, 'model_type' => 'App\\Models\\User', 'model_id' => 107],
            ['role_id' => 14, 'model_type' => 'App\\Models\\User', 'model_id' => 115],
            ['role_id' => 14, 'model_type' => 'App\\Models\\User', 'model_id' => 119],
            ['role_id' => 14, 'model_type' => 'App\\Models\\User', 'model_id' => 121],
            ['role_id' => 14, 'model_type' => 'App\\Models\\User', 'model_id' => 124],
            ['role_id' => 14, 'model_type' => 'App\\Models\\User', 'model_id' => 128],
            ['role_id' => 15, 'model_type' => 'App\\Models\\User', 'model_id' => 100],
            ['role_id' => 15, 'model_type' => 'App\\Models\\User', 'model_id' => 101],
            ['role_id' => 15, 'model_type' => 'App\\Models\\User', 'model_id' => 108],
            ['role_id' => 15, 'model_type' => 'App\\Models\\User', 'model_id' => 128],
        ];
        
        foreach ($modelRoles as $modelRole) {
            DB::table('model_has_roles')->updateOrInsert(
                [
                    'role_id' => $modelRole['role_id'],
                    'model_type' => $modelRole['model_type'],
                    'model_id' => $modelRole['model_id']
                ],
                $modelRole
            );
        }

        $this->command->info('Seeded ' . count($modelRoles) . ' model-role relationships.');
        $this->command->info('Summary by Role:');
        $roleCounts = [];
        foreach ($modelRoles as $mr) {
            $roleId = $mr['role_id'];
            $roleCounts[$roleId] = ($roleCounts[$roleId] ?? 0) + 1;
        }
        
        ksort($roleCounts);
        foreach ($roleCounts as $roleId => $count) {
            $this->command->info("  Role ID {$roleId}: {$count} users");
        }

        $this->command->info("\nUsers with multiple roles:");
        $userRoles = [];
        foreach ($modelRoles as $mr) {
            $userId = $mr['model_id'];
            $userRoles[$userId][] = $mr['role_id'];
        }
        
        foreach ($userRoles as $userId => $roles) {
            if (count($roles) > 1) {
                sort($roles);
                $this->command->info("  User ID {$userId}: Roles " . implode(', ', $roles));
            }
        }
    }
}