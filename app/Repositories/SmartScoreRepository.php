<?php

namespace App\Repositories;

use App\Models\SmartScore;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str; // Tambahkan ini

class SmartScoreRepository implements \App\Repositories\Interfaces\SmartScoreRepositoryInterface
{
    public function getFiltered($filters)
    {
        Log::info('SmartScoreRepository - Filters received:', $filters);
        
        $query = SmartScore::query()
            ->select(
                'md_smart_score.*',
                'md_symbols.symbol',
                'md_symbols.name',
                'md_symbols.sector',
                'md_symbols.exchange'
            )
            ->join('md_symbols', 'md_symbols.id', '=', 'md_smart_score.symbol_id')
            ->whereNotNull('md_smart_score.score')
            ->whereNotNull('md_smart_score.analyst_consensus');

        // Filter symbol
        if (!empty($filters['symbol'])) {
            $symbol = $filters['symbol'];
            Log::info('Repository - Searching symbol:', ['symbol' => $symbol]);
            
            // OPTION 1: Case-insensitive search menggunakan UPPER()
            $query->where(function($q) use ($symbol) {
                $q->whereRaw('UPPER(md_symbols.symbol) LIKE ?', ['%' . strtoupper($symbol) . '%'])
                  ->orWhere('md_symbols.symbol', 'LIKE', '%' . $symbol . '%');
            });
            
            // OPTION 2 (Alternatif): Jika ingin lebih sederhana
            // $query->where('md_symbols.symbol', 'LIKE', '%' . $symbol . '%');
        }

        // Filter sector
        if (!empty($filters['sector'])) {
            $query->where('md_symbols.sector', $filters['sector']);
        }

        // Filter exchange
        if (!empty($filters['exchange'])) {
            $query->where('md_symbols.exchange', $filters['exchange']);
        }

        // Min score
        if (!empty($filters['min_score'])) {
            $query->where('md_smart_score.score', '>=', $filters['min_score']);
        }

        // Debug: Tampilkan query SQL (FIXED)
        $sql = $query->toSql();
        $bindings = $query->getBindings();
        
        // Replace parameter placeholders dengan nilai aktual
        foreach ($bindings as $binding) {
            $value = is_numeric($binding) ? $binding : "'" . $binding . "'";
            $sql = preg_replace('/\?/', $value, $sql, 1);
        }
        
        Log::info('Repository - Generated SQL:', ['sql' => $sql]);

        $results = $query
            ->orderByDesc('md_smart_score.score')
            ->paginate(20)
            ->withQueryString();
            
        Log::info('Repository - Query executed:', [
            'total_results' => $results->total(),
            'current_page' => $results->currentPage(),
            'per_page' => $results->perPage()
        ]);
        
        return $results;
    }
}