<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\IndicesIndexServiceInterface;

class IndicesIndexController extends Controller
{
    protected $service;

    public function __construct(IndicesIndexServiceInterface $service)
    {
        $this->service = $service;
        // ✅ EXPLICIT: Hanya apply auth ke method tertentu, kecuali index
        $this->middleware('auth')->except(['index']);
    }

    public function index()
    {
        $result = $this->service->fetchIndices();
        return response()->json($result['data'], $result['status']);
    }
}
