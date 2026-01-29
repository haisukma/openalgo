<?php

namespace App\Repositories;

use App\Repositories\Interfaces\OptionRepositoryInterface;
use App\Models\OptionHistory;
use Illuminate\Support\Facades\Log;

class OptionRepository implements OptionRepositoryInterface
{
    /**
     * Ambil data historis option (OI dan Volume) dari database
     */
    public function getHistoricalFromDb(string $symbol): array
    {
        try {
            $query = OptionHistory::query()
                ->whereHas('symbol', fn($q) => $q->where('symbol', $symbol))
                ->selectRaw("
                    DATE(trade_date) as date,
                    SUM(CASE WHEN type = 'call' THEN volume ELSE 0 END) as vol_call,
                    SUM(CASE WHEN type = 'put' THEN volume ELSE 0 END) as vol_put,
                    SUM(CASE WHEN type = 'call' THEN open_interest ELSE 0 END) as oi_call,
                    SUM(CASE WHEN type = 'put' THEN open_interest ELSE 0 END) as oi_put
                ")
                ->groupByRaw("DATE(trade_date)")
                ->orderByRaw("DATE(trade_date) ASC") // urut naik biar langsung cocok untuk chart
                ->limit(30)
                ->get();

            return $query->map(function ($row) {
                return [
                    'date' => $row->date,
                    'vol_call' => (int) $row->vol_call,
                    'vol_put' => (int) $row->vol_put,
                    'oi_call' => (int) $row->oi_call,
                    'oi_put' => (int) $row->oi_put,
                ];
            })->values()->toArray();

        } catch (\Throwable $e) {
            Log::error("OptionRepository@getHistoricalFromDb failed for {$symbol}: " . $e->getMessage());
            return [];
        }
    }
}
