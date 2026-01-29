<?php

namespace App\Http\Controllers\Website;

use App\Models\Page;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class PageController extends Controller
{
    public function custom($slug)
    {
         try {            
            $page = Page::where('slug', $slug)->firstOrFail();
                return view('website.page.custom.index', compact('page'));
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'Page not found.');
        }
    }
}
