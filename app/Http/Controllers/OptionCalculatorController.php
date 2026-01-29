<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\OptionCalculatorServiceInterface;
use Illuminate\Http\Request;

class OptionCalculatorController extends Controller
{
    protected OptionCalculatorServiceInterface $service;

    public function __construct(OptionCalculatorServiceInterface $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $tickers = $this->service->getTickers();
        return view('options.calculator', [
            'tickers' => $tickers,
            'prices'  => [],
        ]);
    }

    public function calculate(Request $request)
    {
        $request->validate([
            'option_type'   => 'required|in:Call,Put',
            'share_price'   => 'required|numeric',
            'strike_price'  => 'required|numeric',
            'option_price'  => 'required|numeric',
            'contracts'     => 'required|numeric|min:1',
        ]);

        $result = $this->service->calculate($request->all());

        return back()->with([
            'input'  => $request->all(),
            'result' => $result,
        ]);
    }
}
