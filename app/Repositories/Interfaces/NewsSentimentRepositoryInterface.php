<?php
// app/Repositories/Contracts/NewsSentimentRepositoryInterface.php

namespace App\Repositories\interfaces;

interface NewsSentimentRepositoryInterface
{
    /**
     * Ambil data news sentiment dari Alpha Vantage (cached).
     * Return sudah berisi: ok
     * - items   : array item yg sudah dinormalisasi (siap untuk Resource/Blade)
     * - summary : ringkasan (bullish/bearish/neutral/avg_score/total)
     * - meta    : definisi2 dari alpha (sentiment_def, relevance_def, items)
     */
    public function getData(string $symbol, array $opts = []): array;
}
