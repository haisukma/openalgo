<?php
namespace App\Http\Controllers;

use App\Services\Interfaces\ScreenerServiceInterface;

class ScreenerController extends Controller
{
    protected ScreenerServiceInterface $service;

    public function __construct(ScreenerServiceInterface $service)
    {
        $this->service = $service;
    }

    // Method ini akan langsung load data dan kirim ke view
    public function index()
    {
        // Ambil data stocks dari service
        $stocks = $this->service->getFilteredStocks(0);

        // Kirim data ke view blade
        return view('screener.index', compact('stocks'));
    }
}
