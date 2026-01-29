<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;

class PennyStockController extends Controller
{
    // Menampilkan data penny stocks tanpa form
    public function index()
    {
        $stockData = [];
        
        try {
            // Mengambil data dari API FastAPI
            $response = Http::get("http://127.0.0.1:8011/penny-stocks");

            if ($response->successful()) {
                // Ambil data dari response JSON
                $stockData = $response->json()['data'] ?? [];
            } else {
                return back()->withErrors(['API Error' => 'FastAPI response not successful']);
            }
        } catch (\Exception $e) {
            return back()->withErrors(['API Error' => $e->getMessage()]);
        }

        dd($stockData[0] ?? 'No data received');
        
        return view('pennystock.index', compact('stockData'));
    }
}
