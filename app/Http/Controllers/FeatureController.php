<?php

namespace App\Http\Controllers;

use Str;
use App\Models\Feature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\Admin\Feature\Store;
use App\Http\Requests\Admin\Feature\Update;

class FeatureController extends Controller
{
    /**
     * Construct method to set middleware for specific functions.
     * The middleware is set only for the index, create, and store methods.
     * The middleware is set only for the edit and update methods.
     * The middleware is set only for the destroy method.
     */
    public function __construct()
    {
        $this->middleware('permission:create membership plan', ['only' => ['index','create', 'store']]);
        $this->middleware('permission:edit membership plan', ['only' => ['edit','update']]);
        $this->middleware('permission:delete membership plan', ['only' => ['destroy']]);
    }

    /**
     * Return a view with all features.
     * The view will use the compact function to display the features.
     * The features are ordered by the created_at in descending order.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $results = Feature::latest()->get();
            return view('feature.index',compact('results'));
    }

    /**
     * Return a view for creating a new feature.
     *
     * This function will return a view with a form for creating a new feature.
     *
     * The form will validate the feature details according to the rules defined in the Store request class.
     * The form will create a new feature and redirect to the feature index route with a success message.
     * If the store fails, it will return a redirect to the feature index route with an error message.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('feature.create');
    }

    /**
     * Create a new feature.
     *
     * This function will create a new feature and redirect to the feature index route with a success message.
     * If the store fails, it will return a redirect to the feature index route with an error message.
     *
     * @param \App\Http\Requests\Admin\Feature\Store $request The validated request data.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Store $request)
    {
        try {
            Feature::create([
                'feature_name' => $request->feature_name,
                'feature_slug' => Str::slug($request->feature_name, '-'),
            ]);
                return redirect()->route('admin.feature.index')->with('success', __('Feature created successfully.'));
        } catch (\Exception $e) {
            Log::error("Error Creating Feature: " . $th->getMessage());
                return redirect()->back()->with('error', __('An error occurred while creating the feature: '));
        }
    }

    /**
     * Return a view for editing a feature.
     *
     * This function will retrieve a feature by ID and return a view with the feature details.
     * The view will use the compact function to display the feature details.
     *
     * @param int $id The ID of the feature to be edited.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function edit($id)
    {
        $result = Feature::findOrFail($id);
            return view('feature.edit',compact('result'));
    }

    /**
     * Update a feature.
     *
     * This function will update a feature with the given ID using the validated data from the Update request.
     * It will update the feature details and return a redirect to the feature index with a success message.
     * If the update fails, it will return a redirect to the feature index with an error message.
     *
     * @param \App\Http\Requests\Admin\Feature\Update $request The validated request data.
     * @param int $id The ID of the feature to be updated.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Update $request, $id)
    {
        try {
            $feature = Feature::findOrFail($id);
            $feature->update([
                'feature_name' => $request->feature_name,
                'feature_slug' => Str::slug($request->feature_name, '-'),
            ]);
                return redirect()->route('admin.feature.index')->with('success', __('Feature updated successfully.'));
        } catch (\Exception $e) {
            Log::error("Error Updating Feature: " . $th->getMessage());
                return redirect()->back()->with('error', __('An error occurred while updating the feature: '));
        }
    }

    /**
     * Delete a feature.
     *
     * This function will delete a feature with the given ID and redirect to the feature index route with a success message.
     * If the deletion fails, it will return a redirect to the feature index route with an error message.
     *
     * @param int $id The ID of the feature to be deleted.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        try {
            $feature = Feature::findOrFail($id);
            $feature->delete();
                return redirect()->route('admin.feature.index')->with('success', __('Feature deleted successfully.'));
        } catch (\Exception $e) {
            Log::error("Error Deleting Feature: " . $th->getMessage());
                return redirect()->back()->with('error', __('An error occurred while deleting the feature: '));
        }
    }
}
