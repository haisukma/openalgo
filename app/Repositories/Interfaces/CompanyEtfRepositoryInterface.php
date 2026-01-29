<?php

namespace App\Repositories\Interfaces;

interface CompanyEtfRepositoryInterface
{
    public function fetchProfileAndHoldings(string $symbol): array;
}
