<?php

namespace App\Repositories\Interfaces;

interface CompanyDividendApiRepositoryInterface
{
    public function getDividends(array $params): array;
}
