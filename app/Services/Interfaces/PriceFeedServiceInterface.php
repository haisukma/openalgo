<?php

// app/Services/Interfaces/PriceFeedServiceInterface.php
namespace App\Services\Interfaces;

interface PriceFeedServiceInterface
{
    /** Harga terkini (prefer: GLOBAL_QUOTE; fallback: daily latest close) */
    public function latestClose(string $symbol): ?float;

    /** Series daily close (array ['date' => 'YYYY-MM-DD', 'close' => float]) */
    public function seriesDaily(string $symbol, int $limit = 120): array;
}
