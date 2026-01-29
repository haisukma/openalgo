<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Interfaces\CompanyDividendServiceInterface;

final class CompanyDividendController extends Controller
{
    public function __construct(
        private readonly CompanyDividendServiceInterface $service
    ) {}

    public function show(Request $request, string $symbol)
    {
        $symbol = strtoupper($symbol);
        abort_unless(preg_match('/^[A-Z0-9.\-]{1,10}$/', $symbol), 404);

        $data = $this->service->getViewData($symbol);

        return view('alphavantage.company_dividend.show', $data + [
            'activeTab' => 'dividends',
        ]);
    }
}
