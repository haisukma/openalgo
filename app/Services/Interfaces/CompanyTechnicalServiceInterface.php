<?php

namespace App\Services\Interfaces;

interface CompanyTechnicalServiceInterface
{
    /** Timeframes yang didukung. */
    public const FRAMES = ['1m', '5m', '15m', '30m', '60m', '1h', '1d', '1w', '1mo'];

    /**
     * Ambil paket data lengkap untuk halaman Technical.
     *
     * Kontrak: selalu kembalikan struktur lengkap (dengan default nol) agar Blade aman.
     *
     * @param string $symbol  e.g. "NVDA"
     * @param string $frame   salah satu dari self::FRAMES. Default '1d'.
     *
     * @return array{
     *   consensus: array{
     *     overall: array{bearish:int, neutral:int, bullish:int},
     *     ma:      array{bearish:int, neutral:int, bullish:int},
     *     ta:      array{bearish:int, neutral:int, bullish:int}
     *   },
     *   movingAverages: list<array{
     *     period:string, simple:float, exp:float, action:'Buy'|'Sell'|'Neutral'
     *   }>,
     *   indicators: list<array{
     *     name:string, value:float, action:'Buy'|'Sell'|'Neutral'|'—'
     *   }>,
     *   pivot: array{
     *     classic:   array{s3:float,s2:float,s1:float,pivot:float,r1:float,r2:float,r3:float},
     *     fibonacci: array{s3:float,s2:float,s1:float,pivot:float,r1:float,r2:float,r3:float}
     *   }
     * }
     */
    public function getAll(string $symbol, string $frame = '1d'): array;

    // (Opsional) kalau mau akses parsial tanpa hitung semua:
    // public function getConsensus(string $symbol, string $frame = '1d'): array;
    // public function getMovingAverages(string $symbol, string $frame = '1d'): array;
    // public function getIndicators(string $symbol, string $frame = '1d'): array;
    // public function getPivot(string $symbol, string $frame = '1d'): array;
}
