<?php

namespace App\Http\Controllers\Website;

use App\Models\FAQ;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class FaqController extends Controller
{
    public function index()
    {
        $results = FAQ::whereEnabled(1)->latest()->get();
            return view('website.page.faq.index', compact('results'));
    }
}
