<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MembershipPlansTableSeeder extends Seeder
{
    /**
     * This function truncates the membership_plans table and inserts the given plans into the table.
     * It also sets the foreign key checks to 0 before truncating and inserting the plans, and then sets it back to 1 after the operation is complete.
     * 
     * @return void
     */
    public function run()
    {
        $plans = [
            [
                'id' => 'a017d42e-13a8-4a4c-aa01-a8e8eab63031',
                'plan_id' => 1760242044,
                'role_id' => 11,
                'plan_name' => 'Free',
                'plan_order' => 1,
                'is_free' => 1,
                'percent_discount' => 0.00,
                'price_discount' => 0.00,
                'plan_description' => 'Plan Free',
                'duration' => 'Month',
                'qty' => 1,
                'price' => 0.00,
                'billing_frequency' => 'Month',
                'benefits' => null,
                'access_level' => null,
                'created_at' => '2025-10-12 04:07:24',
                'updated_at' => '2025-10-12 05:56:24',
            ],
            [
                'id' => 'a017d838-db53-4946-a641-42a56763df78',
                'plan_id' => 1760242722,
                'role_id' => 12,
                'plan_name' => 'Basic',
                'plan_order' => 2,
                'is_free' => 0,
                'percent_discount' => 40.00,
                'price_discount' => 10.80,
                'plan_description' => 'Basic Plan',
                'duration' => 'Month',
                'qty' => 12,
                'price' => 26.99,
                'billing_frequency' => 'Month',
                'benefits' => null,
                'access_level' => null,
                'created_at' => '2025-10-12 04:18:42',
                'updated_at' => '2025-10-15 07:55:31',
            ],
            [
                'id' => 'a017d8d3-3be7-46f4-9746-16b5b6e85f77',
                'plan_id' => 1760242824,
                'role_id' => 13,
                'plan_name' => 'Medium',
                'plan_order' => 3,
                'is_free' => 0,
                'percent_discount' => 40.00,
                'price_discount' => 22.00,
                'plan_description' => 'Medium Plan',
                'duration' => 'Month',
                'qty' => 12,
                'price' => 54.99,
                'billing_frequency' => 'Month',
                'benefits' => null,
                'access_level' => null,
                'created_at' => '2025-10-12 04:20:24',
                'updated_at' => '2025-10-15 07:56:13',
            ],
            [
                'id' => 'a017d98b-5299-429a-b15a-61bd1dc5a2c4',
                'plan_id' => 1760242944,
                'role_id' => 14,
                'plan_name' => 'Premium',
                'plan_order' => 4,
                'is_free' => 0,
                'percent_discount' => 39.00,
                'price_discount' => 25.74,
                'plan_description' => 'Premium Plan',
                'duration' => 'Month',
                'qty' => 12,
                'price' => 65.99,
                'billing_frequency' => 'Month',
                'benefits' => null,
                'access_level' => null,
                'created_at' => '2025-10-12 04:22:24',
                'updated_at' => '2025-10-15 07:56:31',
            ],
            [
                'id' => 'a019b1ec-ffcf-42b7-90ae-1a345dd1d5f3',
                'plan_id' => 1760322197,
                'role_id' => 15,
                'plan_name' => 'Platinum',
                'plan_order' => 5,
                'is_free' => 0,
                'percent_discount' => 39.00,
                'price_discount' => 39.00,
                'plan_description' => '-',
                'duration' => 'Month',
                'qty' => 12,
                'price' => 100.00,
                'billing_frequency' => 'Month',
                'benefits' => null,
                'access_level' => null,
                'created_at' => '2025-10-13 02:23:17',
                'updated_at' => '2025-10-15 07:57:02',
            ],
        ];
            foreach ($plans as $plan) {
                DB::table('membership_plans')->updateOrInsert(
                    ['id' => $plan['id']],
                    $plan
                );
            }
                $this->command->info('Seeded ' . count($plans) . ' membership plans.');
    }
}