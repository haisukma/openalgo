<?php

namespace App\Services;

use App\Repositories\Interfaces\TrendingStocksRepositoryInterface;

class TrendingStocksService
{
    protected $repository;

    public function __construct(TrendingStocksRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Ambil data trending stocks lengkap
     */
    public function getTrendingData(): array
    {
        $existingTickers = $this->repository->getExistingTickers();

        $files = [
            'analysts'  => storage_path('app/public/trendingstockanalisis.csv'),
            'followers' => storage_path('app/public/trendingstocksbyfollowers.csv'),
            'volume'    => storage_path('app/public/trendingstocksbyunusualvolume.csv'),
        ];

        $data = [];
        foreach ($files as $key => $path) {
            $data[$key] = $this->parseStandardCSV($path, $existingTickers);
        }

        return $data;
    }

    /**
     * Parse CSV standar dan format angka
     */
    private function parseStandardCSV(string $path, array $existingTickers): array
    {
        $rows = [];
        $header = [];

        if (!file_exists($path)) {
            return ['header' => [], 'rows' => []];
        }

        if (($handle = fopen($path, 'r')) !== false) {
            $header = fgetcsv($handle, 0, ",");
            while (($row = fgetcsv($handle, 0, ",")) !== false) {
                if (count($row) === count($header)) {
                    $assoc = array_combine($header, $row);

                    foreach ($assoc as $col => $val) {
                        if (is_numeric($val)) {
                            if (in_array(strtolower($col), ['marketcap', 'avgvolume', 'averagevolume'])) {
                                $assoc[$col] = $this->abbreviateNumber($val);
                            } else {
                                $assoc[$col] = number_format((float)$val, 2, '.', '');
                            }
                        }
                    }

                    $tickerKey = null;
                    foreach (['ticker', 'symbol'] as $k) {
                        if (isset($assoc[$k])) {
                            $tickerKey = $k;
                            break;
                        }
                    }

                    $assoc['hasLink'] = $tickerKey ? in_array($assoc[$tickerKey], $existingTickers) : false;
                    $rows[] = $assoc;
                }
            }
            fclose($handle);
        }

        return ['header' => $header, 'rows' => $rows];
    }

    /**
     * Helper format angka besar
     */
    private function abbreviateNumber($num, $precision = 2)
    {
        $num = (float)$num;
        if ($num >= 1_000_000_000_000) return round($num / 1_000_000_000_000, $precision) . 'T';
        if ($num >= 1_000_000_000)     return round($num / 1_000_000_000, $precision) . 'B';
        if ($num >= 1_000_000)         return round($num / 1_000_000, $precision) . 'M';
        if ($num >= 1_000)             return round($num / 1_000, $precision) . 'K';
        return number_format($num, $precision);
    }
}
