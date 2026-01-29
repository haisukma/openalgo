<?php

namespace App\Http\Controllers;

use App\Models\FAQ;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\Admin\FAQ\Store;
use App\Http\Requests\Admin\FAQ\Update;

class FAQController extends Controller
{
    /**
     * Set middleware for permission "show-faq", "create-faq", "edit-faq", and "delete-faq".
     * The middleware is set only for the index, create, and store methods.
     * The middleware is set only for the edit and update methods.
     * The middleware is set only for the destroy method.
     */
    public function __construct()
    {
        $this->middleware('permission:show-faq', ['only' => ['index']]);
        $this->middleware('permission:create-faq', ['only' => ['create','store']]);
        $this->middleware('permission:edit-faq', ['only' => ['edit','update']]);
        $this->middleware('permission:delete-faq', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $FAQs = FAQ::latest()->get();
            return view('FAQ.index', compact('FAQs'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('FAQ.create');
    }

    /**
     * Store a newly created FAQ in storage.
     *
     * This function will create a new FAQ and redirect to the FAQ index route with a success message.
     * If the store fails, it will return a redirect to the FAQ index route with an error message.
     *
     * @param  \App\Http\Requests\Admin\FAQ\Store  $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable
     */
    public function store(Store $request)
    {
        try {
            $fAQ = new FAQ();
            $fAQ->question      = $request->question;
            $fAQ->description   = $request->description;
            $fAQ->enabled       = $request->enabled;
            $fAQ->save();
                return redirect()->route('FAQ.index')->with('success', __('FAQ successfully created.'));
        } catch (\Throwable $th) {
            Log::error("Error Creating FAQ: " . $th->getMessage());
            return redirect()->route('FAQ.index')->with('error', __('Failed to create FAQ. Please try again.'));
        }
    }

    public function uploadImage(Request $request)
    {
        $request->validate([
            'faq_background_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048'
        ]);
        try {            
    
            $fields = [
                'faq_background_image' => 'image',
            ];
    
            foreach ($fields as $name => $type) {
                if ($type === 'image' && $request->hasFile($name)) {
                    $path = $request->file($name)->store('settings/faq', 'public');
                    Setting::updateOrCreate(
                        ['name' => $name],
                        ['value' => $path, 'type' => 'faq_settings']
                    );
                }
            }
                return back()->with('success', __('Upload image FAQ updated successfully.'));
        } catch (\Throwable $th) {
            Log::error("Error Upload Image FAQ: " . $th->getMessage());
            return back()->with('error', __('Failed to update upload image FAQ. Please try again.'));
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\FAQ  $fAQ
     * @return \Illuminate\Http\Response
     */
    public function show(FAQ $fAQ)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\FAQ  $fAQ
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $faq = FAQ::findOrfail($id);
            return view('FAQ.edit', compact('faq'));
            
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\FAQ  $fAQ
     * @return \Illuminate\Http\Response
     */
    public function update(Update $request, FAQ $fAQ, $id)
    {
        try {
            $fAQ = FAQ::find($id);
            $fAQ->question      = $request->question;
            $fAQ->description   = $request->description;
            $fAQ->enabled       = $request->has('enabled') ? 1 : 0;
            $fAQ->save();
                return redirect()->route('FAQ.index')->with('success', __('FAQ successfully updated.'));
        } catch (\Throwable $th) {
            Log::error("Error Updating FAQ: " . $th->getMessage());
            return redirect()->route('FAQ.index')->with('error', __('Failed to update FAQ. Please try again.'));
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\FAQ  $fAQ
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $faq = FAQ::findOrFail($id);
                $faq->delete();
                return redirect()->back()->with('success', 'FAQ successfully deleted.');
        } catch (\Throwable $th) {
            Log::error("Error Deleting FAQ: " . $th->getMessage());
            return redirect()->back()->with('error', 'Failed to delete FAQ. Please try again.');
        }
    }
}
