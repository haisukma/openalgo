<?php

namespace App\Services;

use App\Repositories\Interfaces\StockSplitRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class StockSplitService
{
    protected $repo;

    public function __construct(StockSplitRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function getStockSplits(string $csvPath): array
    {
        $existingTickers = $this->repo->getExistingTickers();
        $rawRecords = $this->repo->getStockSplitCsvData($csvPath);

        $records = collect($rawRecords)->map(function($record) use ($existingTickers) {
            // parse effective_date
            if (!empty($record['effective_date'])) {
                try {
                    $record['effective_date'] = Carbon::parse($record['effective_date']);
                } catch (\Exception $e) {
                    $record['effective_date'] = null;
                }
            } else {
                $record['effective_date'] = null;
            }

            // hasLink
            $ticker = $record['Ticker'] ?? $record['ticker'] ?? null;
            $record['hasLink'] = $ticker && in_array($ticker, $existingTickers);

            return $record;
        });

        $today = Carbon::today();

        $upcoming = $records->filter(fn($r) => $r['effective_date'] && $r['effective_date']->greaterThanOrEqualTo($today));
        $history  = $records->filter(fn($r) => $r['effective_date'] && $r['effective_date']->lessThan($today));

        return [
            'upcoming' => $upcoming,
            'history' => $history
        ];
    }
}
