<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\InsiderServiceInterface;

class InsiderController extends Controller
{
    protected InsiderServiceInterface $service;

    public function __construct(InsiderServiceInterface $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $data = $this->service->getInsiderOverview();
        return view('insider.index', compact('data'));
    }
}
