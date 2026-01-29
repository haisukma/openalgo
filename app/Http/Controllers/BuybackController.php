<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\BuybackServiceInterface;
use Illuminate\Http\Request;

class BuybackController extends Controller
{
    // Inject BuybackServiceInterface menggunakan constructor injection
    public function __construct(private readonly BuybackServiceInterface $buybackService)
    {}

    public function index()
    {
        // Dapatkan data buyback dari service
        $data = $this->buybackService->getBuybackData();

        // Kembalikan data ke view
        return view('stockbuyback.index', compact('data'));
    }
}
