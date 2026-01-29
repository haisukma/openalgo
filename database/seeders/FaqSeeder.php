<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('f_a_q_s')->insert([
            [
                'id' => '1dc64b40-f63a-4ff6-9f2e-c7649d11c968',
                'question' => "I'm a complete beginner with no trading experience. Can I use this?",
                'description' => 'Yes! No trading knowledge required - as easy as following ABC',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-12 03:15:20',
            ],
            [
                'id' => '6cc326d4-b696-4745-8d9c-f3998b987688',
                'question' => 'Do I need technical expertise to use the software?',
                'description' => 'Not at all. Our software is designed for users of all skill levels. Plus, our support team is available to guide you through any setup or usage questions.',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-12 03:14:32',
            ],
            [
                'id' => '6d5f49a9-9a75-471c-a0a7-18eff794c1dd',
                'question' => 'Is customer support available?',
                'description' => 'Yes! We offer 24/7 customer support. Our dedicated team is ready to assist you with any questions or issues you may have.',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-12 03:14:36',
            ],
            [
                'id' => '77ed73f2-2351-49fd-96ee-df6c41cbda49',
                'question' => 'How much money do I need to start trading?',
                'description' => "No Minimum Required! You can start with any amount you're comfortable with",
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-12 03:14:39',
            ],
            [
                'id' => '8d59f2f7-6d18-4f98-a278-932c9dc1d973',
                'question' => 'Is your software easy to use?',
                'description' => 'Yes! Our platform is designed to be user-friendly and intuitive, so your team can get started quickly without a steep learning curve.',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-12 03:14:43',
            ],
            [
                'id' => '90bb8eb6-f7e7-431e-80ca-94d3e1c71e50',
                'question' => 'Do I need to deposit money to your system?',
                'description' => 'Absolutely No! We never touch your money',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-12 03:14:47',
            ],
            [
                'id' => 'a6c0e9bb-a053-4c7d-b457-6d8da84398eb',
                'question' => 'What platforms does OpenAlgo.ai work with?',
                'description' => 'You can use ThinkorSwim and TradingView',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-12 03:14:51',
            ],
            [
                'id' => 'ac434f65-5a5b-4e10-b03d-b7e06dae7956',
                'question' => 'Is there a free trial available?',
                'description' => 'Yes! We offer a free trial so you can explore the features and capabilities of our software before committing.',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-12 03:14:55',
            ],
            [
                'id' => 'e7d853b3-71b3-410a-a52f-93dadb34634e',
                'question' => 'Is my data secure with your software?',
                'description' => 'Yes. We use advanced encryption and data protection protocols to ensure your data is secure and private at all times.',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-12 03:14:59',
            ],
            [
                'id' => 'f402f14b-e8c6-45b4-91c5-79242d22f765',
                'question' => 'How often is the software updated?',
                'description' => 'We regularly release updates to improve features, security, and overall performance, ensuring that you always have access to the latest technology.',
                'enabled' => 1,
                'parent_id' => 1,
                'created_at' => '2025-07-14 07:10:22',
                'updated_at' => '2025-12-12 03:15:03',
            ],
        ]);
    }
}
