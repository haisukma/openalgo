<?php

// app/Services/CompanyEarningsService.php
namespace App\Services;

use App\Models\CompanyOverview; // model lokal md_company_overviews
use App\Repositories\Interfaces\CompanyEarningsRepositoryInterface;
use App\Services\Interfaces\CompanyEarningsServiceInterface;

class CompanyEarningsService implements CompanyEarningsServiceInterface
{
    public function __construct(private readonly CompanyEarningsRepositoryInterface $repo) {}

    public function getEarningsPageData(string $symbol): array
    {
        $symbol    = strtoupper($symbol);
        $payload   = $this->repo->fetchFromApi($symbol);

        $annual    = $payload['annualEarnings']    ?? [];
        $quarterly = $payload['quarterlyEarnings'] ?? [];

        // ===== Metrics
        // TTM EPS (4 kuartal terakhir)
        $ttm = null;
        if (count($quarterly) >= 4) {
            $ttm = round(array_sum(array_map(fn($i) => (float)$quarterly[$i]['reportedEPS'], range(0, 3))), 2);
        }

        // YoY EPS (Annual: tahun terakhir vs sebelumnya)
        $yoyAnnual = null;
        if (count($annual) >= 2) {
            $a = (float)$annual[0]['reportedEPS'];
            $b = (float)$annual[1]['reportedEPS'];
            $yoyAnnual = $b != 0.0 ? round((($a - $b) / $b) * 100, 2) : null;
        }

        // YoY kuartal terbaru vs kuartal yg sama setahun lalu
        $yoyQuarter = null;
        if (count($quarterly) >= 5) {
            $a = (float)$quarterly[0]['reportedEPS'];
            $b = (float)$quarterly[4]['reportedEPS'];
            $yoyQuarter = $b != 0.0 ? round((($a - $b) / $b) * 100, 2) : null;
        }

        // Rata-rata surprise % (8Q)
        $avgSurprise8 = null;
        if (count($quarterly) >= 8) {
            $avgSurprise8 = round(
                array_sum(array_map(fn($i) => (float)($quarterly[$i]['surprisePercentage'] ?? 0), range(0, 7))) / 8,
                2
            );
        }

        // Beat streak (berapa kuartal beruntun reported > estimate)
        $beatStreak = 0;
        foreach ($quarterly as $i => $q) {
            if (!isset($q['estimatedEPS'])) break;
            if ((float)$q['reportedEPS'] > (float)$q['estimatedEPS']) $beatStreak++;
            else break;
        }

        // Chart data (12 kuartal terakhir: reported vs estimate)
        $chartRows   = collect($quarterly)->take(12)->reverse()->values();
        $chartLabels = $chartRows->map(fn($q) => \Carbon\Carbon::parse($q['fiscalDateEnding'])->format('M y'))->all();
        $chartRep    = $chartRows->map(fn($q) => (float)$q['reportedEPS'])->all();
        $chartEst    = $chartRows->map(fn($q) => (float)($q['estimatedEPS'] ?? 0))->all();

        // Overview dari DB lokal (optional untuk header)
        $overview = CompanyOverview::query()->where('symbol', $symbol)->first();

        // Nilai header tambahan (terbaru)
        $latestQ   = $quarterly[0] ?? null;
        $lastEPS   = $latestQ['reportedEPS']   ?? null;
        $lastDate  = $latestQ['reportedDate']  ?? null;
        $reportTime = $latestQ['reportTime']    ?? null;

        return [
            'symbol'           => $payload['symbol'] ?? $symbol,
            'overview'         => $overview?->toArray() ?? [],
            'annual'           => $annual,
            'quarterly'        => $quarterly,

            // metrics/tiles
            'ttm_eps'          => $ttm,
            'yoy_eps_annual'   => $yoyAnnual,
            'yoy_eps_quarter'  => $yoyQuarter,
            'avg_surprise_8'   => $avgSurprise8,
            'beat_streak'      => $beatStreak,
            'last_reported_eps' => $lastEPS,
            'last_reported_date' => $lastDate,
            'last_report_time' => $reportTime,

            // chart
            'chartLabels'      => $chartLabels,
            'chartReported'    => $chartRep,
            'chartEstimate'    => $chartEst,
        ];
    }
}
