<?php

namespace Database\Seeders;

use Illuminate\Support\Arr;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class MdCompanyOverviewsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $path = storage_path('upload/md_company_overviews.json');
        if (!File::exists($path)) {
            $this->command->error('The md_company_overviews.json file was not found.');
            return;
        }

        $json = File::get($path);
        $data = json_decode($json, true);

        if (!is_array($data)) {
            $this->command->error('Invalid JSON format');
            return;
        }

        $table      = 'md_company_overviews';
        $columns    = Schema::getColumnListing($table);

        $now        = now();
        $chunks     = array_chunk($data, 300);

        foreach ($chunks as $chunk) {
            $payload = [];
            foreach ($chunk as $item) {
                if (!is_array($item)) {
                    continue;
                }
                    $row = array_intersect_key($item, array_flip($columns));
                    $row['created_at'] = $row['created_at'] ?? $now;
                    $row['updated_at'] = $row['updated_at'] ?? $now;
                        $payload[] = $row;
            }
            if (!empty($payload)) {
                DB::table($table)->insert($payload);
            }
        }
        $this->command->info('Seeder md_company_overviews was successfully run.');
    }
}
