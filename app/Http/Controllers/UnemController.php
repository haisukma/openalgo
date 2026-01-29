<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\UnemServiceInterface;

class UnemController extends Controller
{
    protected UnemServiceInterface $service;

    public function __construct(UnemServiceInterface $service)
    {
        $this->service = $service;
    }

    /**
     * Endpoint JSON API
     */
    public function index()
    {
        $data = $this->service->getDataWithStats();
        return response()->json($data);
    }

    /**
     * Endpoint Blade view / dashboard
     */
    public function chart()
    {
        $data = $this->service->getDataWithStats();

        // Ambil data terakhir untuk card
        $latest = end($data);
        $unrate = $latest['UNRATE'] ?? null;

        // Ambil 60 data terakhir untuk chart
        $chartData = array_slice($data, -60);
        $labels = array_column($chartData, 'observation_date');
        $values = array_column($chartData, 'UNRATE');

        // Ambil 12 data terakhir untuk tabel
        $tableData = array_slice($data, -12);

        // Render Blade view
        return view('unem.unemployment', compact('unrate', 'labels', 'values', 'tableData'));
    }
}
