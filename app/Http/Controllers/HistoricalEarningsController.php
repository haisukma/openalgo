<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class HistoricalEarningsController extends Controller
{
    public function index(Request $request)
    {
        $symbol = strtoupper($request->query('symbol', 'AAPL'));
        $apiKey = env('TWELVE_DATA_API_KEY');
        $endpoint = "https://api.twelvedata.com/earnings";

        $response = Http::get($endpoint, [
            'symbol' => $symbol,
            'apikey' => $apiKey,
        ]);

        $data = $response->json();

        // Tangani jika API gagal
        if (isset($data['status']) && $data['status'] === 'error') {
            $rawError = $data['message'] ?? 'API error.';

            // Khusus jika fitur eksklusif
            if (str_contains($rawError, '/earnings is available exclusively')) {
                $error = "📢 Fitur *Historical Earnings* hanya tersedia untuk paket Silver atau Gold. Silakan upgrade Membership kamu.";
            }
            // Jika melebihi limit kredit
            elseif (str_contains($rawError, 'out of API credits')) {
                $error = "⚠️ Kamu telah melebihi batas penggunaan API. Tunggu 1 menit atau upgrade Membership kamu.";
            } else {
                $error = $rawError;
            }

            return view('historical_earnings.index', compact('symbol', 'error'));
        }

        $earnings = $data['earnings'] ?? [];

        return view('historical_earnings.index', compact('symbol', 'earnings'));
    }
}
