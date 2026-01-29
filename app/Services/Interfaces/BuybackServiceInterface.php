<?php

namespace App\Services\Interfaces;

interface BuybackServiceInterface
{
    /**
     * Ambil data buyback dari file CSV dan simbol yang terkait.
     *
     * @return array
     */
    public function getBuybackData(): array;
}
