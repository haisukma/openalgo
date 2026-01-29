<?php

namespace Database\Seeders;

use Illuminate\Support\Str;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    /**
     * Insert data into the users table.
     *
     * This function inserts super admin, owner, and manager data into the users table.
     *
     * @return void
     */
    public function run()
    {
        $users = [
            [
                'id' => 1,
                'user_id' => '8c1f5c27-500c-4791-a395-103921c974b9',
                'name' => 'Super Admin',
                'email' => 'superadmin@gmail.com',
                'type' => 'root',
                'profile' => null,
                'phone_number' => '08119088270',
                'lang' => 'english',
                'subscription' => 1,
                'subscription_expire_date' => null,
                'parent_id' => 1,
                'email_verified_at' => '2025-07-14 07:10:22',
                'email_verification_token' => null,
                'password' => Hash::make('password'),
                'twofa_secret' => Str::upper(Str::random(16)),
                'is_active' => 1,
                'is_2fa' => 0,
                'remember_token' => 'IJMxcffxBmLNVfs3jGdSLHDOAh7hAin6P8isgI9M1BxIMNZIDSSwC7UPiaU4',
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-22 03:59:11',
                'virtual_balance' => 4998385.53,
            ],
            [
                'id' => 2,
                'user_id' => '6c171f62-b8ab-4b89-9d30-265368d1fe74',
                'name' => 'Owner',
                'email' => 'info@baliproject.id',
                'type' => 'owner',
                'profile' => null,
                'phone_number' => null,
                'lang' => 'english',
                'subscription' => 1,
                'subscription_expire_date' => '2025-11-17',
                'parent_id' => 1,
                'email_verified_at' => '2025-07-14 07:10:23',
                'email_verification_token' => null,
                'password' => Hash::make('password'),
                'twofa_secret' => Str::upper(Str::random(16)),
                'is_active' => 1,
                'is_2fa' => 0,
                'remember_token' => 'cvag9WUnfmXNLA1RN15fFRia88ZtwDhWbiqmZ23nRVz6mf4fIdiXWgvRNSLG',
                'created_at' => '2025-07-14 07:10:23',
                'updated_at' => '2025-12-18 02:09:19',
                'virtual_balance' => 4971837.25,
            ],
            [
                'id' => 3,
                'user_id' => '0074e46f-cb6d-486c-84b5-ff4b23b3c424',
                'name' => 'Manager',
                'email' => 'mye@baliproject.id',
                'type' => 'manager',
                'profile' => null,
                'phone_number' => '08119088272',
                'lang' => 'english',
                'subscription' => 0,
                'subscription_expire_date' => null,
                'parent_id' => 1,
                'email_verified_at' => '2025-07-14 07:10:24',
                'email_verification_token' => null,
                'password' => Hash::make('password'),
                'twofa_secret' => Str::upper(Str::random(16)),
                'is_active' => 1,
                'is_2fa' => 0,
                'remember_token' => null,
                'created_at' => '2025-07-14 07:10:24',
                'updated_at' => '2025-11-12 08:48:14',
                'virtual_balance' => 5000000.00,
            ],
            [
                'id' => 128,
                'user_id' => 'e16804d3-df86-4852-8d58-ffd28f3a4c13',
                'name' => 'Member',
                'email' => 'member@gmail.com',
                'type' => 'member',
                'profile' => null,
                'phone_number' => '08118874425',
                'lang' => 'english',
                'subscription' => null,
                'subscription_expire_date' => null,
                'parent_id' => 0,
                'email_verified_at' => '2025-12-22 06:45:46',
                'email_verification_token' => null,
                'password' => Hash::make('password'),
                'twofa_secret' => Str::upper(Str::random(16)),
                'is_active' => 1,
                'is_2fa' => 0,
                'remember_token' => null,
                'created_at' => '2025-12-15 09:49:25',
                'updated_at' => '2025-12-22 06:45:46',
                'virtual_balance' => 5000000.00,
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['id' => $user['id']],
                $user
            );
        }

        $this->command->info('Seeded ' . count($users) . ' users.');
        $this->command->info('Default password for all users: "password"');
        $this->command->info('Login credentials:');
        $this->command->info('1. Super Admin: superadmin@gmail.com / password');
        $this->command->info('2. Owner: info@baliproject.id / password');
        $this->command->info('3. Manager: mye@baliproject.id / password');
        $this->command->info('4. Member 1: member@gmail.com / password');
    }
}