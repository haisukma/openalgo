<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Interfaces\EtfMarketServiceInterface;

class EtfMarketController extends Controller
{
    protected EtfMarketServiceInterface $service;

    /**
     * Kolom yang diizinkan untuk sorting
     */
    protected array $allowedSorts = [
        'price',
        'change_pct',
        'volume',
    ];

    public function __construct(EtfMarketServiceInterface $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
{
    $type    = $request->query('type', 'gainers');
    $search  = trim($request->query('search', ''));
    $sort    = $request->query('sort', 'change_pct');
    $dir     = strtolower($request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
    $perPage = (int) $request->query('per_page', 20);

    // validasi kolom sort
    $allowedSorts = ['price', 'change_pct', 'volume'];
    if (!in_array($sort, $allowedSorts, true)) {
        $sort = 'change_pct';
    }

    $data = $this->service->getMarketData(
        $type,
        $search,
        $sort,
        $dir,
        $perPage
    );

    return view('etfmarket.index', compact('type', 'data'));
}
}
