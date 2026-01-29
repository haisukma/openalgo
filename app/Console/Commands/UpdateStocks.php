<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Stock;
use App\Services\TwelveDataService;

class UpdateStocks extends Command
{
    // Signature dan deskripsi command
    protected $signature = 'update:stocks';
    protected $description = 'Update stock prices from Twelve Data';

    // Handle method akan dijalankan saat command dipanggil
    public function handle(TwelveDataService $service)
    {
        $this->info('Updating stock prices...');

        $stocks = Stock::all();

        foreach ($stocks as $stock) {
            $price = $service->getStockPrice($stock->symbol);

            if ($price) {
                $stock->price = $price;
                $stock->save();
                $this->line("Updated {$stock->symbol} to \${$price}");
            } else {
                $this->error("Failed to fetch price for {$stock->symbol}");
            }
        }

        $this->info('Done.');
    }
}
