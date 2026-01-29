<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StocksTableSeeder extends Seeder
{
    /**
     * Insert initial data into the stocks table
     *
     * @return void
     */
    public function run()
    {
        DB::table('stocks')->insert([
            ['id' => 1, 'symbol' => 'AAPL', 'name' => 'Apple Inc.', 'price' => 252.29, 'created_at' => null, 'updated_at' => '2025-10-19 04:30:02'],
            ['id' => 2, 'symbol' => 'GOOGL', 'name' => 'Alphabet Inc.', 'price' => 253.30, 'created_at' => null, 'updated_at' => '2025-10-19 04:30:02'],
            ['id' => 3, 'symbol' => 'TSLA', 'name' => 'Tesla Inc.', 'price' => 439.31, 'created_at' => null, 'updated_at' => '2025-10-19 04:30:02'],
            ['id' => 4, 'symbol' => 'MSFT', 'name' => 'Microsoft Corp', 'price' => 513.58, 'created_at' => null, 'updated_at' => '2025-10-19 04:30:02'],
            ['id' => 5, 'symbol' => 'NVDA', 'name' => 'NVIDIA Corp', 'price' => 183.22, 'created_at' => null, 'updated_at' => '2025-10-19 04:30:03'],
            ['id' => 6, 'symbol' => 'AMZN', 'name' => 'Amazon.com, Inc.', 'price' => 213.04, 'created_at' => null, 'updated_at' => '2025-10-19 04:30:03'],
            ['id' => 7, 'symbol' => 'META', 'name' => 'Meta Platforms Inc', 'price' => 716.92, 'created_at' => null, 'updated_at' => '2025-10-19 04:30:03'],
            ['id' => 8, 'symbol' => 'BRK.B', 'name' => 'Berkshire Hathaway Inc', 'price' => 492.42, 'created_at' => null, 'updated_at' => '2025-10-19 04:30:03'],
            ['id' => 9, 'symbol' => 'LLY', 'name' => 'Eli Lilly and Co', 'price' => 845.05, 'created_at' => null, 'updated_at' => '2025-10-07 11:00:04'],
        ]);
    }
}