<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class JsonInflationService
{
    protected $jsonFilePath;

    public function __construct($jsonFilePath = null)
    {
        // Gunakan path default jika tidak disediakan
        $this->jsonFilePath = $jsonFilePath ?? 
            '/var/www/stockanalysis.baliproject.co.id/storage/app/public/inflation_rate.json';
    }

    public function getAllInflationData()
    {
        if (!file_exists($this->jsonFilePath)) {
            throw new \Exception("JSON file not found: {$this->jsonFilePath}");
        }

        $jsonContent = file_get_contents($this->jsonFilePath);
        $data = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception("Invalid JSON format: " . json_last_error_msg());
        }

        return $data;
    }

    public function getLatestInflationData($limit = 10)
    {
        $data = $this->getAllInflationData();
        
        // Urutkan berdasarkan date descending
        usort($data, function($a, $b) {
            return strtotime($b['date']) <=> strtotime($a['date']);
        });

        return array_slice($data, 0, $limit);
    }

    public function getHistoricalChartData($months = 12)
    {
        $data = $this->getLatestInflationData($months);
        
        $labels = [];
        $values = [];
        $formattedValues = [];

        foreach ($data as $item) {
            $labels[] = Carbon::parse($item['date'])->format('M y');
            $values[] = (float) $item['value'];
            $formattedValues[] = number_format((float) $item['value'], 2) . '%';
        }

        // Reverse untuk chronological order (old to new)
        $labels = array_reverse($labels);
        $values = array_reverse($values);
        $formattedValues = array_reverse($formattedValues);

        return [
            'labels' => $labels,
            'values' => $values,
            'formatted_values' => $formattedValues
        ];
    }

    public function getHistoricalTableData($limit = 36)
    {
        $data = $this->getAllInflationData();
        
        // Urutkan berdasarkan date descending
        usort($data, function($a, $b) {
            return strtotime($b['date']) <=> strtotime($a['date']);
        });

        $formattedData = [];
        foreach (array_slice($data, 0, $limit) as $item) {
            $formattedData[] = [
                'date' => Carbon::parse($item['date'])->format('M d, Y'),
                'value' => number_format((float) $item['value'], 2) . '%',
                'raw_value' => (float) $item['value'],
                'original_date' => $item['date']
            ];
        }

        return $formattedData;
    }

    public function getCurrentInflationRate()
    {
        $latest = $this->getLatestInflationData(1);
        
        if (empty($latest)) {
            return null;
        }

        $latest = $latest[0];
        return [
            'value' => (float) $latest['value'],
            'formatted' => number_format((float) $latest['value'], 2) . '%',
            'date' => Carbon::parse($latest['date'])->format('F Y'),
            'original_date' => $latest['date']
        ];
    }

    public function getRelatedIndicators()
    {
        // Static data dari gambar Anda
        return [
            ['name' => 'Federal Funds Rate', 'value' => '3.88%'],
            ['name' => 'Real GDP Growth', 'value' => '4.30%'],
            ['name' => 'Unemployment Rate', 'value' => '4.60%'],
            ['name' => 'US 10 Year Gov. Bond', 'value' => '4.17%'],
            ['name' => 'Bank Prime Rate', 'value' => '6.75%'],
            ['name' => 'Discount Rate', 'value' => '3.75%'],
            ['name' => 'Retail Sales', 'value' => '0.09%'],
        ];
    }

    public function getYearlyComparison()
    {
        $data = $this->getAllInflationData();
        
        // Filter hanya data bulan Januari (annual data)
        $yearlyData = [];
        foreach ($data as $item) {
            $date = Carbon::parse($item['date']);
            if ($date->month == 1) { // Bulan Januari
                $yearlyData[] = [
                    'year' => $date->format('Y'),
                    'value' => (float) $item['value'],
                    'formatted_value' => number_format((float) $item['value'], 2) . '%'
                ];
            }
        }

        // Urutkan berdasarkan tahun descending
        usort($yearlyData, function($a, $b) {
            return $b['year'] <=> $a['year'];
        });

        return $yearlyData;
    }

    public function updateJsonFile($newData)
    {
        // Update file JSON dengan data baru
        $jsonString = json_encode($newData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        if (file_put_contents($this->jsonFilePath, $jsonString) === false) {
            throw new \Exception("Failed to write to JSON file");
        }

        return true;
    }

    public function addInflationData($date, $value)
    {
        $data = $this->getAllInflationData();
        
        // Cek jika data sudah ada
        foreach ($data as &$item) {
            if ($item['date'] === $date) {
                $item['value'] = (string) $value;
                $this->updateJsonFile($data);
                return ['status' => 'updated', 'date' => $date];
            }
        }
        
        // Tambah data baru
        $data[] = [
            'date' => $date,
            'value' => (string) $value
        ];
        
        $this->updateJsonFile($data);
        return ['status' => 'added', 'date' => $date];
    }
}