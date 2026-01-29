<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesTableSeeder extends Seeder
{
    /**
     * Insert data into the roles table.
     *
     * This function inserts predefined roles into the roles table.
     *
     * @return void
     */
    public function run()
    {
        DB::table('roles')->insert([
            [
                'id' => 1,
                'name' => 'root',
                'guard_name' => 'web',
                'is_featured' => 0,
                'created_at' => '2025-07-14 00:10:21',
                'updated_at' => '2025-07-14 00:10:21',
            ],
            [
                'id' => 2,
                'name' => 'owner',
                'guard_name' => 'web',
                'is_featured' => 0,
                'created_at' => '2025-07-14 00:10:22',
                'updated_at' => '2025-07-14 00:10:22',
            ],
            [
                'id' => 3,
                'name' => 'manager',
                'guard_name' => 'web',
                'is_featured' => 0,
                'created_at' => '2025-07-14 00:10:23',
                'updated_at' => '2025-07-14 00:10:23',
            ],
            [
                'id' => 11,
                'name' => 'Free',
                'guard_name' => 'web',
                'is_featured' => 1,
                'created_at' => '2025-10-12 04:07:24',
                'updated_at' => '2025-10-12 05:56:24',
            ],
            [
                'id' => 12,
                'name' => 'Basic',
                'guard_name' => 'web',
                'is_featured' => 1,
                'created_at' => '2025-10-12 04:18:42',
                'updated_at' => '2025-10-12 04:18:42',
            ],
            [
                'id' => 13,
                'name' => 'Medium',
                'guard_name' => 'web',
                'is_featured' => 1,
                'created_at' => '2025-10-12 04:20:24',
                'updated_at' => '2025-10-12 04:20:24',
            ],
            [
                'id' => 14,
                'name' => 'Premium',
                'guard_name' => 'web',
                'is_featured' => 1,
                'created_at' => '2025-10-12 04:22:24',
                'updated_at' => '2025-10-12 04:22:24',
            ],
            [
                'id' => 15,
                'name' => 'Platinum',
                'guard_name' => 'web',
                'is_featured' => 1,
                'created_at' => '2025-10-13 02:23:17',
                'updated_at' => '2025-10-13 02:23:17',
            ],
        ]);
    }
}