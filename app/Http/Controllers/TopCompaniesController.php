<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Interfaces\TopCompaniesServiceInterface;

class TopCompaniesController extends Controller
{
    protected $service;

    public function __construct(TopCompaniesServiceInterface $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $type = $request->query('type', 'marketcap');
        $allowed = ['marketcap','earnings','revenue','dividend_yield','employees'];
        if (!in_array($type, $allowed)) $type = 'marketcap';

        $result = $this->service->getTopCompanies($type);
        return response()->json(['by_'.$type => $result]);
    }
}
