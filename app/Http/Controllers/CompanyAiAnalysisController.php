<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response as Http;
use App\Services\Interfaces\CompanyOverviewServiceInterface;
use App\Services\Interfaces\CompanyAiAnalysisServiceInterface;


/**
 * Controller untuk halaman "AI Stock Analysis".
 * - Overview diambil dari DB lokal (via OverviewService → Repository) — TANPA cache.
 * - Indikator teknikal dari Alphavantage Vantage (ditangani di AI Analysis Service/Repo).
 * - Panggil OpenAI Responses API via AJAX (POST /analyze).
 */
final class CompanyAiAnalysisController extends Controller
{
    public function __construct(
        private readonly CompanyOverviewServiceInterface $overviewService,
        private readonly CompanyAiAnalysisServiceInterface $aiService
    ) {}

    /**
     * Tampilkan halaman AI Analysis.
     * GET /company/{symbol}/ai
     */
    public function show(Request $request, string $symbol): View
    {
        $symbol = strtoupper(trim($symbol));

        // 1) Ambil overview dari LOKAL (NO CACHE) lewat service
        //    Return disarankan array (agar aman di Blade)
        $company = $this->overviewService->getOverview($symbol) ?? [];

        // 2) Ambil indikator teknikal (VWAP, MACD, RSI, BBANDS) — service boleh cache internal
        $snapshot = $this->aiService->buildSnapshot($symbol);

        // 3) Bangun prompt & skeleton
        $ctx     = $this->aiService->formatSnapshotForPrompt($snapshot);
        $prompt  = $this->aiService->buildAnalysisPrompt($symbol, $ctx);
        $skeleton = $this->aiService->buildOutputSkeleton($symbol);

        // 4) Kirim ke view
        return view('alphavantage.company_stock_analysis.show', [
            'symbol'    => $symbol,
            'company'   => $company,  // header/overview (lokal)
            'snapshot'  => $snapshot, // tabel indikator
            'prompt'    => $prompt,   // prompt siap copy
            'skeleton'  => $skeleton, // format output standar
            'errors'    => Arr::get($snapshot, 'errors', []),
            'modelCfg'  => config('openai.model', 'gpt-4o-mini'),
            'activeTab' => 'ai',
        ]);
    }

    /**
     * Jalankan analisis OpenAI (AJAX).
     * POST /company/{symbol}/ai/analyze
     * Body: model (opsional, string)
     */
    public function analyze(Request $request, string $symbol): JsonResponse
    {
        $symbol = strtoupper(trim($symbol));

        // Validasi ringan (boleh diganti FormRequest terpisah)
        $request->validate([
            'model' => ['nullable', 'string', 'max:100'],
        ]);

        $model = (string) ($request->input('model') ?: config('openai.model', 'gpt-4o-mini'));

        try {
            // Snapshot terbaru untuk konteks prompt
            $snapshot = $this->aiService->buildSnapshot($symbol);
            $ctx      = $this->aiService->formatSnapshotForPrompt($snapshot);
            $prompt   = $this->aiService->buildAnalysisPrompt($symbol, $ctx);

            // Panggil OpenAI Responses API
            $res = $this->aiService->callOpenAIResponses($prompt, $model);

            if (!$res['ok']) {
                return response()->json(
                    ['ok' => false, 'error' => $res['error'] ?? 'OpenAI error', 'debug' => $res['raw'] ?? null],
                    Http::HTTP_BAD_REQUEST
                );
            }

            return response()->json([
                'ok'     => true,
                'result' => $res['text'] ?: '(No text returned)',
            ]);
        } catch (\Throwable $e) {
            // Hardening: jangan bocorkan stack trace di production
            report($e);
            return response()->json(
                ['ok' => false, 'error' => 'Unexpected server error.'],
                Http::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
