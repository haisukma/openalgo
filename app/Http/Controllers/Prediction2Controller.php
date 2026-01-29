<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Interfaces\Prediction2ServiceInterface;

class Prediction2Controller extends Controller
{
    protected Prediction2ServiceInterface $service;

    public function __construct(Prediction2ServiceInterface $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        // Halaman awal tanpa hasil prediksi
        return view('airecommended.prediksi2');
    }

    public function predict(Request $request)
{
    $validated = $request->validate([
        'symbol' => 'required|string|max:10',
        'window_size' => 'nullable|numeric|min:5|max:200',
        'train_split_size' => 'nullable|numeric|min:0.1|max:0.9',
        'num_epoch' => 'nullable|numeric|min:5|max:200',
    ]);

    $symbol = strtoupper($validated['symbol']);
    $windowSize = $validated['window_size'] ?? 20;
    $trainSplit = $validated['train_split_size'] ?? 0.8;
    $epochs = $validated['num_epoch'] ?? 50;

    try {
        $result = $this->service->predict($symbol, $windowSize, $trainSplit, $epochs);

        // Decode jika masih string JSON
        if (is_string($result)) {
            $result = json_decode($result, true);
        }

        // ✅ STRUCTURE YANG COCOK DENGAN FASTAPI
        $viewData = $result['data'] ?? $result; // Ambil 'data' jika ada, else langsung $result
        //dd($viewData);
        return view('airecommended.prediksi2', [
            'result' => $viewData, // Data yang sudah sesuai
            'symbol' => $symbol,
            'window_size' => $windowSize,
            'train_split_size' => $trainSplit,
            'num_epoch' => $epochs,
        ]);

    } catch (\Exception $e) {
        return back()->withErrors(['error' => 'Prediction failed: ' . $e->getMessage()])->withInput();
    }
}
}
