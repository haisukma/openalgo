<?php

namespace App\Services;

use App\Services\Interfaces\CompanyEtfServiceInterface;
use App\Repositories\Interfaces\CompanyEtfRepositoryInterface;

class CompanyEtfService implements CompanyEtfServiceInterface
{
    public function __construct(
        private readonly CompanyEtfRepositoryInterface $repo
    ) {}

    public function getProfileAndHoldings(string $symbol): array
    {
        return $this->repo->fetchProfileAndHoldings($symbol);
    }
}
