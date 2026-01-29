<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\EtfServiceInterface;

class EtfController extends Controller
{
    protected $etfService;

    public function __construct(EtfServiceInterface $etfService)
    {
        $this->etfService = $etfService;
    }

    public function showEtfs()
    {
        $data = $this->etfService->getAllEtfs();

        return view('etf.index', [
            'records' => $data['records'],
            'message' => $data['message']
        ]);
    }
}
