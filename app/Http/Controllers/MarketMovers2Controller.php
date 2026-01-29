<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\MarketMovers2ServiceInterface;

class MarketMovers2Controller extends Controller
{
    private MarketMovers2ServiceInterface $marketMovers2Service;

    public function __construct(MarketMovers2ServiceInterface $marketMovers2Service)
    {
        $this->marketMovers2Service = $marketMovers2Service;
    }

    public function mamov()
    {
        // Ambil data langsung (tanpa tab)
        $result = $this->marketMovers2Service->getMarketData();

        return view('market.mamov', [
            'rows'        => $result['rows'] ?? [],
            'lastUpdated' => $result['lastUpdated'] ?? 'Unknown',
            'tab'         => 'default', // supaya Blade tidak error
        ]);
    }
}
