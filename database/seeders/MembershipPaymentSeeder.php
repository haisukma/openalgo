<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class MembershipPaymentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('membership_payments')->insert([
            [
                'id' => 'a0bd108e-ac90-422f-88cd-e423ea2971c3',
                'payment_id' => 'b6f200bc-eb1b-44b3-9116-95f0c3bd12fe',
                'membership_id' => 'a0bd20bd-0934-4309-b89c-6d3406977440',
                'plan_id' => 'a017d98b-5299-429a-b15a-61bd1dc5a2c4',
                'payment_date' => now(),
                'amount' => 791.88,
                'payment_method' => 'Stripe',
                'transaction_id' => '179e1875-d60a-44d7-a72c-7a925d5538aa',
                'notes' => 'Paid via Stripe',
                'status' => 'Paid',
                'invoice_id' => 'INV/126/00001',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
