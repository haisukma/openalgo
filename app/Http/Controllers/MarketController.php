<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;

class MarketController extends Controller
{
    private $apiBase;

    public function __construct()
    {
        $this->apiBase = env('FASTAPI_URL6', 'http://127.0.01:8010');
    }
    
    public function index($refresh = false)
    {
        $api = $this->apiBase;
        $response = Http::timeout(420)->get("$api/market-data?refresh=false");

        if ($response->failed()) {
            return view('market.index', ['error' => 'Gagal mengambil data dari FastAPI']);
        }

        $data = $response->json();

        return view('market.index', [
            'gainers'  => $data['gainers'] ?? [],
            'losers'   => $data['losers'] ?? [],
            'active'   => $data['active'] ?? [],
            'weekHigh' => $data['weekHigh'] ?? [],
            'weekLow'  => $data['weekLow'] ?? [],
            'unusual'  => $data['unusual'] ?? [],
        ]);
    }

    public function refresh()
    {
        return $this->index(true); // Panggil ulang tapi pakai refresh=true
    }
}
