<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\LargeCompanyServiceInterface;
use Illuminate\Http\Request;

class LargeCompanyController extends Controller
{
    protected LargeCompanyServiceInterface $service;

    public function __construct(LargeCompanyServiceInterface $service)
    {
        $this->service = $service;
    }

    /**
     * Display the largest companies table
     */
    public function index(Request $request)
    {
        $limit = (int)$request->query('limit', 100);
        $companies = $this->service->getLargestCompanies($limit);

        // if AJAX/JSON requested return json
        if ($request->wantsJson()) {
            return response()->json(['count' => count($companies), 'data' => $companies]);
        }

        return view('large_companies.index', compact('companies'));
    }

    /**
     * Show single company page
     */
    public function show($symbol, Request $request)
    {
        $detail = $this->service->getCompanyDetail($symbol);
        if (!$detail) {
            abort(404, "Company {$symbol} not found");
        }

        if ($request->wantsJson()) {
            return response()->json($detail);
        }

        return view('large_companies.show', compact('detail'));
    }
}
