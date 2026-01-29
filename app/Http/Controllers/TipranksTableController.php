<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use League\Csv\Reader;

class TipranksTableController extends Controller
{
    public function showTable()
{
    $csvPath = public_path('data/top_smart_score_stocks.csv');

    if (!file_exists($csvPath)) {
        return back()->with('error', '❌ File CSV tidak ditemukan.');
    }

    try {
        // Baca semua baris dari file
        $lines = file($csvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        // Ambil header
        $header = str_getcsv(array_shift($lines)); // pisahkan dengan koma

        // Parse setiap baris menjadi associative array
        $records = array_map(function ($line) use ($header) {
            $row = str_getcsv($line);
            return array_combine($header, $row);
        }, $lines);

        if (empty($records)) {
            return back()->with('error', '❌ File CSV kosong atau tidak valid.');
        }

        $rawData = $records[0]['data'] ?? null;

        if (!$rawData) {
            return back()->with('error', '❌ Kolom "data" tidak ditemukan di file CSV.');
        }

        // Convert Python-style ke JSON
        $jsonReady = str_replace(
            ["'", 'None', 'True', 'False'],
            ['"', 'null', 'true', 'false'],
            $rawData
        );

        $parsedStocks = json_decode($jsonReady, true);
        if (!is_array($parsedStocks)) {
            return back()->with('error', '❌ Format JSON tidak valid.');
        }

        return view('airecommended.table', [
            'records' => $parsedStocks
        ]);
    } catch (\Exception $e) {
        return back()->with('error', '❌ Gagal membaca file CSV: ' . $e->getMessage());
    }
}
}
