<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class MembershipSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $now = now();
        DB::table('memberships')->insert([
            [
                'id'                => 'a0bd20bd-0934-4309-b89c-6d3406977440',
                'member_id'         => 'a0bd0b82-a584-4522-9a81-d6bb5fb5762b',
                'plan_id'           => 'a017d98b-5299-429a-b15a-61bd1dc5a2c4',
                'change_by_admin'   => 0,
                'start_date'        => $now->toDateString(),
                'expiry_date'       => $now->copy()->addYear()->toDateString(),
                'status'            => 'Active',
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ]);
    }
}
