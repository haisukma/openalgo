<?php

namespace App\Services\Interfaces;

interface TopCompaniesServiceInterface
{
    public function getTopCompanies(string $type): array;
}
