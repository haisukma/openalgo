<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Interfaces\CompanyEarningsServiceInterface;

class CompanyEarningsController extends Controller
{
    public function __construct(private readonly CompanyEarningsServiceInterface $svc) {}

    public function show(string $symbol)
    {
        $symbol = strtoupper($symbol);
        abort_unless(preg_match('/^[A-Z.\-]{1,10}$/', $symbol), 404);

        $data = $this->svc->getEarningsPageData($symbol);
        return view('alphavantage.company_earning.show', $data + [
            'activeTab' => 'earnings', // <-- aktifkan tab earnings
        ]);
    }
}
