<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('members')->insert([
            [
                'id' => 'a0bd0b82-a584-4522-9a81-d6bb5fb5762b',
                'user_id' => 128,
                'member_id' => '4c7e98a4-acf1-43ea-82d3-149cd2233ee7',
                'first_name' => 'Jessica',
                'last_name' => 'Norton',
                'gender' => 'Female',
                'dob' => '1996-06-13',
                'address' => 'Warner Bros. Studio Tour Hollywood',
                'emergency_contact_information' => null,
                'notes' => null,
                'created_at' => '2026-01-02 07:13:43',
                'updated_at' => '2026-01-02 07:13:43',
            ],
        ]);
    }
}
