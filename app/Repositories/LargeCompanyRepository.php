<?php

namespace App\Repositories;

use App\Repositories\Interfaces\LargeCompanyRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LargeCompanyRepository implements LargeCompanyRepositoryInterface
{
    protected string $basePath;

    public function __construct()
    {
        // Using storage/app/public as requested
        $this->basePath = storage_path('app/public');
    }

    public function getTopSymbols(int $limit = 100): array
    {
        $rows = DB::table('md_company_overviews')
            ->select('symbol')
            ->whereNotNull('market_capitalization')
            ->orderByDesc('market_capitalization')
            ->limit($limit)
            ->get();

        return $rows->pluck('symbol')->map(fn($s) => strtoupper($s))->toArray();
    }

    public function getCompanyOverview(string $symbol): ?array
    {
        $row = DB::table('md_company_overviews')
            ->where('symbol', '=', strtoupper($symbol))
            ->first();

        if (!$row) {
            return null;
        }

        $data = (array)$row;

        // Format market cap sebelum dikirim
        if (isset($data['market_capitalization'])) {
            $data['market_capitalization_formatted'] = $this->formatMarketCap($data['market_capitalization']);
        }

        return $data;
    }

    public function readCache(string $filename): array
    {
        $path = $this->basePath . DIRECTORY_SEPARATOR . $filename;
        if (!file_exists($path)) {
            return [];
        }

        $content = @file_get_contents($path);
        if (!$content) {
            return [];
        }

        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Format angka besar menjadi singkatan:
     * Contoh: 1,200,000,000 → 1.2B
     */
    protected function formatMarketCap($value): string
    {
        if (!is_numeric($value)) {
            return '-';
        }

        $abs = abs($value);
        if ($abs >= 1_000_000_000_000_000) {
            return number_format($value / 1_000_000_000_000_000, 2) . 'Z'; // zillion (quadrillion+)
        } elseif ($abs >= 1_000_000_000_000) {
            return number_format($value / 1_000_000_000_000, 2) . 'T'; // trillion
        } elseif ($abs >= 1_000_000_000) {
            return number_format($value / 1_000_000_000, 2) . 'B'; // billion
        } elseif ($abs >= 1_000_000) {
            return number_format($value / 1_000_000, 2) . 'M'; // million
        } elseif ($abs >= 1_000) {
            return number_format($value / 1_000, 2) . 'K'; // thousand
        }

        return number_format($value, 0);
    }
}