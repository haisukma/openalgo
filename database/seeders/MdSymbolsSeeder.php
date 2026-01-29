<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class MdSymbolsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        try {
            $path = storage_path('upload/md_symbols.json');
            if (!File::exists($path)) {
                $this->command->error("File md_symbols.json tidak ditemukan");
                return;
            }

            $json = File::get($path);
            $data = json_decode($json, true);

            if (!is_array($data)) {
                $this->command->error("Format JSON tidak valid");
                return;
            }

            DB::table('md_symbols')->delete();
            $chunks = array_chunk($data, 500);
            foreach ($chunks as $chunk) {
                DB::table('md_symbols')->insert(
                    array_map(function ($item) {
                        return [
                            'id'              => $item['id'],
                            'symbol'          => $item['symbol'],
                            'exchange'        => $item['exchange'],
                            'name'            => $item['name'],
                            'asset_type'      => $item['asset_type'],
                            'ipo_date'        => $item['ipo_date'],
                            'delisting_date'  => $item['delisting_date'],
                            'status'          => $item['status'],
                            'currency'        => $item['currency'],
                            'sector'          => $item['sector'],
                            'industry'        => $item['industry'],
                            'created_at'      => $item['created_at'] ?? now(),
                            'updated_at'      => $item['updated_at'] ?? now(),
                        ];
                    }, $chunk)
                );
            }
                $this->command->info('Seeded ' . count($data) . ' md_symbols.');
        } catch (\Throwable $th) {
            $this->command->error($th->getMessage());
            Log::info("Error Seeder" . $th->getMessage());
        }
    }
}
