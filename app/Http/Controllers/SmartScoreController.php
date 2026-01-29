<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Interfaces\SmartScoreServiceInterface;
use App\Models\MdSymbol;
use Illuminate\Support\Facades\Log;

class SmartScoreController extends Controller
{
    protected SmartScoreServiceInterface $service;

    public function __construct(SmartScoreServiceInterface $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        // DEBUG: Log semua parameter yang masuk
        Log::info('=== SMARTSCORE CONTROLLER START ===');
        Log::info('Request URL: ' . $request->fullUrl());
        Log::info('All request parameters:', $request->all());
        
        // Ambil SEMUA filter yang mungkin
        $filters = [
            'symbol'    => $request->input('symbol'),
            'sector'    => $request->input('sector'),
            'exchange'  => $request->input('exchange'),
            'min_score' => $request->input('min_score'),
        ];
        
        Log::info('Controller - Filters before processing:', $filters);
        
        // Hapus nilai null atau string kosong
        $filters = array_filter($filters, function($value) {
            return !is_null($value) && $value !== '';
        });
        
        Log::info('Controller - Filters after filtering:', $filters);
        
        // Jika tidak ada min_score dari request, set default
        if (!isset($filters['min_score'])) {
            $filters['min_score'] = 7;
            Log::info('Controller - Set default min_score to 7');
        }

        // Get data dari service
        $scores = $this->service->getFilteredScores($filters);
        
        Log::info('Controller - Retrieved scores:', ['count' => $scores->total()]);

        // Ambil data dropdown dengan cache untuk performa
        $sectors = cache()->remember('smartscore_sectors', 3600, function() {
            return MdSymbol::select('sector')
                ->whereNotNull('sector')
                ->where('sector', '!=', '')
                ->distinct()
                ->orderBy('sector')
                ->pluck('sector');
        });
        
        $exchanges = cache()->remember('smartscore_exchanges', 3600, function() {
            return MdSymbol::select('exchange')
                ->whereNotNull('exchange')
                ->where('exchange', '!=', '')
                ->distinct()
                ->orderBy('exchange')
                ->pluck('exchange');
        });

        Log::info('=== SMARTSCORE CONTROLLER END ===');
        
        return view('smartscore.smartscore', compact(
            'scores',
            'filters',
            'sectors',
            'exchanges'
        ));
    }
}