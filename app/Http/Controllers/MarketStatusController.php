<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MarketStatusController extends Controller
{
    public function index()
{
    $apiKey = env('ALPHAVANTAGE_API_KEY', 'F8A2XKW6MPZ3239Z');
    $endpoint = env('ALPHAVANTAGE_BASE', 'https://www.alphavantage.co/query');

    if (empty($endpoint)) {
        $error = "Configuration error: ALPHAVANTAGE_BASE is not set";
        return view('market_status.index', compact('error'));
    }

    if (empty($apiKey)) {
        $error = "Configuration error: ALPHAVANTAGE_API_KEY is not set";
        return view('market_status.index', compact('error'));
    }

    try {
        $response = Http::timeout(30)->get($endpoint, [
            'function' => 'MARKET_STATUS',
            'apikey' => $apiKey,
        ]);

        if ($response->failed()) {
            $error = "Failed to connect to AlphaVantage API. HTTP Status: " . $response->status();
            return view('market_status.index', compact('error'));
        }

        $data = $response->json();

        if (isset($data['Error Message'])) {
            $error = "Error dari AlphaVantage: " . $data['Error Message'];
            return view('market_status.index', compact('error'));
        }

        if (isset($data['Note'])) {
            $error = "API Limit: " . $data['Note'];
            return view('market_status.index', compact('error'));
        }

        if (!isset($data['markets'])) {
            $error = "Data market status tidak tersedia dalam respons API";
            return view('market_status.index', compact('error'));
        }

        // Filter market utama
        $mainRegions = ['United States', 'Canada', 'United Kingdom', 'Germany', 'Japan', 'Hong Kong', 'Australia', 'India', 'Brazil'];
        $mainMarkets = collect($data['markets'])->filter(function ($market) use ($mainRegions) {
            return in_array($market['region'], $mainRegions);
        });

        // Jika tidak ada market utama, ambil 10 pertama
        if ($mainMarkets->isEmpty()) {
            $mainMarkets = collect($data['markets'])->take(10);
        }

        return view('market_status.index', [
            'main_markets' => $mainMarkets,
            'time' => now()->format('Y-m-d H:i:s') . ' UTC',
        ]);

    } catch (\Exception $e) {
        $error = "Terjadi kesalahan: " . $e->getMessage();
        return view('market_status.index', compact('error'));
    }

}
}