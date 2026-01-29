<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\AirtableServiceInterface;

class AirtableController extends Controller
{
    protected $airtableService;

    public function __construct(AirtableServiceInterface $airtableService)
    {
        $this->airtableService = $airtableService;
    }

    public function index()
    {
        $trades = $this->airtableService->getTrades();
        return view('airtable.index', compact('trades'));
    }
}
