<?php

// app/Services/Interfaces/NewsSentimentServiceInterface.php
namespace App\Services\Interfaces;

interface NewsSentimentServiceInterface
{
    /**
     * @param string $symbol e.g. "AAPL" (boleh gabungan: "AAPL,MSFT")
     * @param array $opts ['limit'=>50,'sort'=>'LATEST','topics'=>null]
     * @return array shape langsung dari Alpha Vantage (items, feed, defs), plus ringkasan
     */
    public function fetch(string $symbol, array $opts = []): array;
}
