<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Interfaces\TechnicalAnalysisScreenerServiceInterface;

class TechnicalAnalysisScreenerController extends Controller
{
    protected TechnicalAnalysisScreenerServiceInterface $service;

    public function __construct(TechnicalAnalysisScreenerServiceInterface $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        // ambil list sectors & technical scores
        $sectors = \App\Models\MdSymbol::distinct('sector')->pluck('sector')->toArray();
        $technicalScores = ['Buy','Strong Buy','Sell','Strong Sell','Neutral']; // contoh
        return view('tas.index', compact('sectors','technicalScores'));
    }

    public function datatables(Request $request)
    {
        return response()->json($this->service->dataTables($request));
    }
}
