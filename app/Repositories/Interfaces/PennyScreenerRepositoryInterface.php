<?php

namespace App\Repositories\Interfaces;

interface PennyScreenerRepositoryInterface
{
    public function getAllListedTickers(): array;

    public function fetchStockDetails(array $ticker): ?array;

    public function getPriceData(string $symbol): array;

    public function getOverview(string $symbol): array;

    public function getLatestArticle(string $symbol): ?string;
}
