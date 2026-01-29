<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SecFormController extends Controller
{
    public function index()
    {
        // Path ke CSV
        $csvPath = storage_path('app/public/dailyinsidetracker.csv');

        if (!file_exists($csvPath)) {
            abort(404, "CSV file not found.");
        }

        // Baca CSV
        $rows = array_map('str_getcsv', file($csvPath));
        $header = array_shift($rows); // Ambil header

        $records = [];
        foreach ($rows as $row) {
            if (count($row) == count($header)) {
                $data = array_combine($header, $row);

                // manipulasi url untuk tambahkan xslF345X03
                $originalUrl = $data['url'] ?? '';
                $newUrl = $originalUrl;
                if ($originalUrl) {
                    // pisahkan direktori terakhir dan file
                    $pos = strrpos($originalUrl, '/');
                    if ($pos !== false) {
                        $dir = substr($originalUrl, 0, $pos);      // direktori
                        $file = substr($originalUrl, $pos + 1);     // nama file
                        $newUrl = $dir . '/xslF345X03/' . $file;    // gabung ulang
                    }
                }

                $records[] = [
                    'ticker'          => $data['ticker'],
                    'issuer_name'     => $data['issuer_name'],
                    'reporting_owner' => $data['reporting_owner'],
                    'transaction_date'=> $data['transaction_date'],
                    'transaction_type'=> $data['transaction_type'],
                    'value'           => isset($data['transaction_amount'], $data['transaction_price'])
                        ? (float)$data['transaction_amount'] * (float)$data['transaction_price']
                        : 0,
                    'secForm'         => $newUrl, // gunakan url yang sudah dimodifikasi
                ];
            }
        }

        return view('sec_forms.index', compact('records'));
    }
}
