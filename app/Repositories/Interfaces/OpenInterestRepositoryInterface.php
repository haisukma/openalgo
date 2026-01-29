<?php

namespace App\Repositories\Interfaces;

interface OpenInterestRepositoryInterface
{
    public function getBySymbol(string $symbol);
}
