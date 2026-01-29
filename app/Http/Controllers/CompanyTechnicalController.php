<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Repositories\Interfaces\CompanyOverviewRepositoryInterface;
use App\Services\Interfaces\CompanyTechnicalServiceInterface;

class CompanyTechnicalController extends Controller
{
    public function __construct(
        protected CompanyOverviewRepositoryInterface $overviewRepo,
        protected CompanyTechnicalServiceInterface $technicalService
    ) {}

    public function show(string $symbol, Request $request)
    {
        $symbol = strtoupper($symbol);
        $ov     = $this->overviewRepo->findBySymbolOrFail($symbol);

        // default timeframe
        $frame  = $request->query('frame', '1d');

        $data = $this->technicalService->getAll($symbol, $frame);

        // fallback supaya Blade aman
        $def = ['bearish' => 0, 'neutral' => 0, 'bullish' => 0];
        $cons = $data['consensus'] ?? [];
        $consensus = [
            'overall' => $cons['overall'] ?? $def,
            'ta'      => $cons['ta']      ?? $def,
            'ma'      => $cons['ma']      ?? $def,
        ];

        return view('alphavantage.company_technical.show', [
            'symbol'          => $symbol,
            'ov'              => $ov,
            'frame'           => $frame,                 // ⬅️ dikirim ke Blade
            'consensus'       => $consensus,
            'pivot'           => $data['pivot'] ?? [],
            'movingAverages'  => $data['movingAverages'] ?? [],
            'indicators'      => $data['indicators'] ?? [],
        ]);
    }


    // optional untuk tab timeframe (AJAX)
    // JSON untuk tab timeframe
    public function data(string $symbol, Request $request)
    {
        $frame = $request->query('frame', '1d');  // 1m|5m|15m|30m|60m|1d|1w|1mo
        $data  = $this->technicalService->getAll(strtoupper($symbol), $frame);

        return response()->json([
            'frame'     => $frame,
            'error'     => $data['error'] ?? null,
            'consensus' => $data['consensus'] ?? null,
            'pivot'     => $data['pivot'] ?? null,
            'movingAverages' => $data['movingAverages'] ?? [],
            'indicators'     => $data['indicators'] ?? [],
        ]);
    }
}
