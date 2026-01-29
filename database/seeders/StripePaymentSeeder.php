<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class StripePaymentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        DB::table('strip_payments')->insert([
            [
                'id' => 'a0bd108f-e314-4571-ae9e-4c488175803d',
                'membership_payment_id' => 'a0bd108e-ac90-422f-88cd-e423ea2971c3',
                'stripe_session_id' => 'cs_test_a1Zub7nKzEVNqWoRiykRte6h0sLc9wqVMMreCO8fdmMvhqjfy8z9mV1gKK',
                'status' => 'Paid',
                'amount_total' => 792,
                'currency' => 'usd',
                'checkout_url' => 'https://checkout.stripe.com/c/pay/cs_test_a1Zub7nKzEVNqWoRiykRte6h0sLc9wqVMMreCO8fdmMvhqjfy8z9mV1gKK#fid1d2BpamRhQ2prcSc%2FJ0hqa3F2YHd3ZHEnKSdnandhYHdWcXxpYCc%2FJ3dqcGthJyknZHVsTmB8Jz8ndW5acWB2cVowNFdrPHBjVz1WY05ibFVjaFJNbFQwUExWYFRofG1mRGJiYWoySlJmaDNDYW81Ql1zPV9GYzVmXE1KZEpQcXZNcXZOV1FmNzBydEBRaH8zbkE8N3xATn93bzU1Nzd2TWxrczYnKSdjd2poVmB3c2B3Jz9xd3BgKSdnZGZuYndqcGthRmppancnPycmY2NjY2NjJyknaWR8anBxUXx1YCc%2FJ3Zsa2JpYFpscWBoJyknYGtkZ2lgVWlkZmBtamlhYHd2Jz9xd3BgeCUl',
                'stripe_created_at' => '2026-01-02 07:27:51',
                'stripe_expires_at' => '2026-01-03 07:27:51',
                'created_at' => '2026-01-02 07:27:51',
                'updated_at' => '2026-01-02 07:27:51',
            ],
        ]);
    }
}
