<?php

namespace App\Services\Interfaces;

interface CompanyEtfServiceInterface
{
    /**
     * @return array{0: array|null, 1: array<int, array>|null}
     */
    public function getProfileAndHoldings(string $symbol): array;
}
