<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Permissions;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\Admin\Features\Store;
use App\Http\Requests\Admin\Features\Update;

class PlanMembershipDetailController extends Controller
{
    
    /**
     * The constructor method is used to set up the middleware 
     * for the feature detail controller
     * 
     * @return void
     */
    public function __construct()
    {
        $this->middleware('permission:manage-features-detail', ['only' => ['index']]);
        $this->middleware('permission:create-features-detail', ['only' => ['create','store']]);
        $this->middleware('permission:edit-features-detail', ['only' => ['edit','update']]);
        $this->middleware('permission:delete-features-detail', ['only' => ['destroy']]);
    }

    /**
     * Get all the features with their corresponding modules
     * 
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
            $results = auth()->user()->hasRole('root') ? Permissions::whereIsFeatured(1)->with('module')->latest()->get() : Permissions::whereIsFeatured(1)->whereIsOnlyRoot(0)->with('module')->latest()->get();
                return view('plan-membership-detail.index',compact('results'));
    }

    /**
     * Create a new feature with its corresponding module
     * 
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $userRoles  = Role::pluck('name', 'id');
        $query      = Module::select('id', 'module_name')
                            ->where('is_active', 1)
                            ->where('is_featured', 1);
            if (!auth()->user()->hasRole('root')) {
                $query->whereIsOnlyRoot(0);
            }
                $modules = $query->latest()->get()->mapWithKeys(fn($item) => [$item->id => $item->module_name]);
                $modules->prepend('Select Category Feature', '');
                    return view('plan-membership-detail.create', compact('userRoles', 'modules'));
    }

    /**
     * Store a newly created feature in the database
     * 
     * @param Store $request
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function store(Store $request)
    {
        DB::beginTransaction();
        try {
            $feature_name = ucwords(str_replace('-', ' ', $request->feature_name));

            $userPermission                     = new Permissions();
            $userPermission->module_id          = $request->category_feature;
            $userPermission->permission         = ucwords(str_replace('-', ' ', $feature_name));
            $userPermission->name               = Str::slug($request->feature_name);
            $userPermission->is_featured        = 1;
            $userPermission->is_active_feature  = $request->has('is_active_feature') ? 1 : 0;
            $userPermission->save();

            $userPermission->features()->create([
                'feature_name'  => $feature_name,
                'is_active'     => $request->has('is_active') ? 1 : 0
            ]);

            if (!empty($request->user_roles)) {
                foreach ($request->user_roles as $userRole) {
                    $role           = Role::find($userRole);
                    $permissionArr  = auth()->user()->hasRole('root') ? Permissions::whereIsFeatured(1)->where('name', Str::slug($request->feature_name))->first() : Permissions::whereIsFeatured(1)->whereIsOnlyRoot(0)->where('name', Str::slug($request->feature_name))->first();
                    $role->givePermissionTo($permissionArr);
                }
            }
            DB::commit();
                return redirect()->route('admin.feature.detail.index')->with('success', 'Feature added successfully');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Adding Feature: " . $th->getMessage());
                return redirect()->route('admin.feature.detail.index')->with('danger', 'Failed to add feature. Please try again.');   
        }
    }

    /**
     * Edit the specified feature
     * 
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $result         = auth()->user()->hasRole('root') ? Permissions::with('features')->whereIsFeatured(1)->with('module')->findOrFail($id) : Permissions::with('features')->whereIsFeatured(1)->whereIsOnlyRoot(0)->with('module')->findOrFail($id);
        $userRoles      = Role::get()->pluck('name','id');
        $assignRoles    = $result->roles;
        $assignRoles    = $assignRoles->pluck('id')->toArray();
        $modules        = Module::select('id', 'module_name')
                            ->where('is_active', 1)
                            ->where('is_featured', 1)
                            ->latest()
                            ->get()
                            ->mapWithKeys(function ($item) {
                                return [$item->id => $item->module_name];
                            });
            return view('plan-membership-detail.edit',compact('modules','result','userRoles','assignRoles','id'));
    }

    /**
     * Update the specified feature in the database
     * 
     * @param Update $request
     * @param int $id
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function update(Update $request, $id)
    {
        DB::beginTransaction();
        try {
                $feature_name = ucwords(str_replace('-', ' ', $request->feature_name));

                $userPermission                     = auth()->user()->hasRole('root') ? Permissions::whereIsFeatured(1)->findOrFail($id) : Permissions::whereIsFeatured(1)->whereIsOnlyRoot(0)->findOrFail($id);
                $userPermission->module_id          = $request->category_feature;
                $userPermission->permission         = $feature_name;
                $userPermission->name               = Str::slug($request->feature_name);
                $userPermission->is_featured        = 1;
                $userPermission->is_active_feature  = $request->has('is_active_feature') ? 1 : 0;
                $userPermission->save();

                $userPermission->features()->updateOrCreate(
                    [
                        'permission_id' => $userPermission->id
                    ],
                    [
                        'feature_name'     => $feature_name,
                        'is_active'       => $request->has('is_active') ? 1 : 0
                    ]
                );

                $roles = $request->input('user_roles', []);
                $userPermission->roles()->sync($roles);
                    DB::commit();
                    return redirect()->route('admin.feature.detail.index')->with('success', 'Feature updated successfully');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Updating Feature: " . $th->getMessage());
            return redirect()->route('admin.feature.detail.index')->with('danger', 'Failed to update feature. Please try again.');   
        }
    }

    /**
     * Delete the specified feature from the database
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function destroy($id)
    {
        try {
                $result = auth()->user()->hasRole('root') ? Permissions::whereIsFeatured(1)->whereId($id)->firstOrFail() : Permissions::whereIsFeatured(1)->whereIsOnlyRoot(0)->whereId($id)->firstOrFail();
                $result->delete();
                    return redirect()->route('admin.feature.detail.index')->with('success', 'Feature deleted successfully');
        } catch (\Throwable $th) {
            Log::error("Error Deleting Feature: " . $th->getMessage());
                return redirect()->route('admin.feature.detail.index')->with('danger', 'Failed to delete feature. Please try again.');   
        }
    }
}
