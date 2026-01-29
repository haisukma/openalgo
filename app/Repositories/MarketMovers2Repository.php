<?php

namespace App\Repositories;

use App\Repositories\Interfaces\MarketMovers2RepositoryInterface;

class MarketMovers2Repository implements MarketMovers2RepositoryInterface
{
    private const JSON_FILE_PATH = '/var/www/openalgo.ai/storage/app/public/market_mover.json';

    public function getAllMarketData(): array
    {
        if (!file_exists(self::JSON_FILE_PATH)) {
            return [];
        }

        $jsonContent = file_get_contents(self::JSON_FILE_PATH);
        $data = json_decode($jsonContent, true);

        return $data ?? [];
    }

    public function getLastUpdated(): string
    {
        if (!file_exists(self::JSON_FILE_PATH)) {
            return 'Unknown';
        }

        return date('Y-m-d H:i:s', filemtime(self::JSON_FILE_PATH));
    }
}
