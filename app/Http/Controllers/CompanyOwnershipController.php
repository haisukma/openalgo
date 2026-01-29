<?php

namespace App\Http\Controllers;

use App\Repositories\Interfaces\CompanyOverviewRepositoryInterface;

class CompanyOwnershipController extends Controller
{
    public function __construct(
        protected CompanyOverviewRepositoryInterface $overviewRepo
    ) {}

    public function show(string $symbol)
    {
        $ov = $this->overviewRepo->findBySymbolOrFail(strtoupper($symbol));

        // Safety casting
        $insiders     = (float) ($ov->percent_insiders ?? 0);
        $institutions = (float) ($ov->percent_institutions ?? 0);

        // Clamp 0..100 dan hitung retail
        $insiders     = max(0, min(100, $insiders));
        $institutions = max(0, min(100, $institutions));
        $retail       = max(0, round(100 - $insiders - $institutions, 2));

        // helper format
        $fmtPct = fn($v) => number_format((float)$v, 2) . '%';
        $fmtMoneyBill = function ($v) {
            if (!$v) return '—';
            // tampilkan B/T otomatis
            $v = (float)$v;
            if ($v >= 1e12) return number_format($v / 1e12, 2) . 'T';
            if ($v >= 1e9)  return number_format($v / 1e9, 2)  . 'B';
            if ($v >= 1e6)  return number_format($v / 1e6, 2)  . 'M';
            return number_format($v, 0);
        };


        $activeTab = request('tab', 'ownership');




        return view('alphavantage.company_ownership.show', [
            'symbol'        => strtoupper($symbol),
            'cards'         => [
                ['label' => 'Market Cap',       'value' => '$' . $fmtMoneyBill($ov->market_capitalization)],
                ['label' => 'Shares Outstanding', 'value' => number_format((float)$ov->shares_outstanding)],
                ['label' => 'Insiders',          'value' => $fmtPct($insiders)],
                ['label' => 'Institutions',      'value' => $fmtPct($institutions)],
            ],
            'chart' => [
                'insiders'     => $insiders,
                'institutions' => $institutions,
                'retail'       => $retail,
            ],
            'last_synced_at' => optional($ov->last_synced_at)->toDateTimeString(),
            'activeTab'     => $activeTab,

        ]);
    }
}
