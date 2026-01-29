<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\Admin\CustomPage\Store;
use App\Http\Requests\Admin\CustomPage\Update;

class PageController extends Controller
{
    /**
     * Construct method to set middleware for permission "Page".
     * The middleware is set only for the index, create, and store methods.
     * The middleware is set only for the edit and update methods.
     * The middleware is set only for the show and update methods.
     * The middleware is set only for the delete and update methods.
     * 
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:show-page',   ['only' => ['index']]);
        $this->middleware('permission:create-page', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-page',   ['only' => ['edit', 'update']]);
        $this->middleware('permission:show-page',   ['only' => ['show', 'update']]);
        $this->middleware('permission:delete-page', ['only' => ['destroy    ']]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $Pages = Page::latest()->get();
            return view('Pages.index', compact('Pages'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('Pages.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Store $request)
    {
        try {
            $page               = new Page();
            $page->title        = $request->title;
            $page->slug         = Str::slug($request->title, '-');
            $page->content      = $request->content ?? '';
            $page->enabled      = $request->enabled_page ?? 0;
            $page->parent_id    = NULL;
            $page->save();
                return redirect()->route('pages.index')->with('success', __('Page successfully created.'));   
        } catch (\Throwable $th) {
            Log::error("Error Creating Page: " . $th->getMessage());
            return redirect()->route('pages.index')->with('error', __('Page failed to create.'));
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Page  $page
     * @return \Illuminate\Http\Response
     */
    public function show(Page $page)
    {
        return view('Pages.show', compact('page'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Page  $page
     * @return \Illuminate\Http\Response
     */
    public function edit(Page $page)
    {
        $page = Page::findOrFail($page->id);
            return view('Pages.edit', compact('page'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Page  $page
     * @return \Illuminate\Http\Response
     */
    public function update(Update $request, Page $page)
    {
        try {
            $page->title    = $request->title;
            $page->slug     = Str::slug($request->title, '-');
            $page->content  = $request->content;
            $page->enabled  = $request->has('enabled_page') ? $request->enabled_page : 0;
            $page->save();
                return redirect()->route('pages.index')->with('success', __('Page successfully updated.'));
        } catch (\Throwable $th) {
            Log::error("Error Updating Page: " . $th->getMessage());
                return redirect()->route('pages.index')->with('error', __('Page failed to update.'));
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Page  $page
     * @return \Illuminate\Http\Response
     */
    public function destroy(Page $page)
    {
        try {            
            $page->delete();
                return redirect()->back()->with('success', 'Page successfully deleted.');
        } catch (\Throwable $th) {
            Log::error("Error Deleting Page: " . $th->getMessage());
            return redirect()->back()->with('error', 'Page failed to delete.');
        }
    }

    public function page(Request $request, $slug)
    {
        try {            
            $page = Page::where('slug', $request->slug)->firstOrFail();
                return view('Pages.page', compact('page'));
        } catch (\Throwable $th) {
            Log::error("Error Showing Page: " . $th->getMessage());
                return redirect()->back()->with('error', 'Page not found.');
        }
    }
}
