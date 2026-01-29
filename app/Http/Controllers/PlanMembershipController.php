<?php

namespace App\Http\Controllers;

use App\Models\Feature;
use App\Models\Permissions;
use Illuminate\Http\Request;
use App\Models\MembershipPlan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use App\Models\MembershipPlanDetail;
use Spatie\Permission\Models\Permission;
use App\Http\Requests\Admin\PlanMembership\PlanStore;
use App\Http\Requests\Admin\PlanMembership\PlanUpdate;
use App\Http\Requests\Admin\PlanMembership\FeatureStore;
use App\Http\Requests\Admin\PlanMembership\FeatureUpdate;

class PlanMembershipController extends Controller
{
    /**
     * Set middleware for permission "show-plan-membership".
     * The middleware is set only for the index, create, and store methods.                
     * The middleware is set only for the edit and update methods.
     * The middleware is set only for the destroy method.
     */
    public function __construct()
    {
        $this->middleware('permission:show-plan-membership',    ['only' => ['index','detailFeature']]);
        $this->middleware('permission:create-plan-membership',  ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-plan-membership',    ['only' => ['edit','update']]);
        $this->middleware('permission:delete-plan-membership',  ['only' => ['destroy']]);
    }

    /**
     * This function will return a view with all membership plans.
     * The view will use the compact function to display the membership plans.
     * The membership plans are ordered by the plan_order in ascending order.
     */
    public function index()
    {
        $results = MembershipPlan::orderby('plan_order','asc')->get();
            return view('plan-membership.index',compact('results'));
    }

    /**
     * This function will return a view with a form for creating a new membership plan.
     * The form will validate the membership plan details according to the rules defined in the PlanStore request class.
     * The form will create a new membership plan and redirect to the membership plan index route with a success message.
     * If an error occurs while creating the membership plan, the form will redirect to the membership plan index route with an error message.
     */
    public function create()
    {
        $permissionList = Permissions::whereIsFeatured(1)->with(['module' => function ($query) {
            $query->where('is_active', 1);
        }])
        ->whereHas('module', function ($query) {
            $query->where('is_active', 1);
        })
        ->select('permissions.*', DB::raw('COUNT(module_id) OVER (PARTITION BY module_id) as module_count'))
        ->orderByDesc('module_count')
        ->whereIsActiveFeature(1)
        ->get();
            return view('plan-membership.create',compact('permissionList'));
    }

    /**
     * Create a new membership plan.
     *
     * This function will create a new membership plan using the incoming request data.
     * The request data is validated using the Store request class.
     * The membership plan is created as inactive and a payment request is created.
     * The payment request is created using the stripe checkout session.
     * The stripe session is created and the payment request is saved with the stripe session id.
     * The response is redirected to the membership plan index route with a success message.
     * If an error occurs while creating the membership plan, the response is redirected to the membership plan index route with an error message.
     *
     * @param PlanStore $request The incoming request containing the membership plan details.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(PlanStore $request)
    {
        DB::beginTransaction();
        try {
            $MembershipPlanRole                 = new Role();
            $MembershipPlanRole->name           = $request->plan_name;
            $MembershipPlanRole->guard_name     = 'web';
            $MembershipPlanRole->is_featured    = 1;
            $MembershipPlanRole->save();

            $MembershipPlan = MembershipPlan::create([
            'plan_id'           => time(),
            'role_id'           => $MembershipPlanRole->id,
            'plan_name'         => $request->plan_name,
            'plan_order'        => $request->plan_order,
            'is_free'           => $request->type_plan,
            'percent_discount'  => $request->percent_discount ?? 0,
            'billing_frequency' => $request->duration ?? 'monthly',
            'price_discount'    => $request->price_discount ?? 0,
            'price'             => $request->price ?? 0,
            'duration'          => $request->duration,
            'qty'               => $request->qty,
            'plan_description'  => $request->plan_description,
            ]);

                    if ($request->has('user_permission') && is_array($request->user_permission)) {
                        $permissions = Permission::whereIsFeatured(1)->whereIn('id', $request->user_permission)->pluck('id')->toArray();
                        $MembershipPlanRole->syncPermissions($permissions);
                    }
            
            $features = Feature::select('id', 'permission_id')->whereIsActive(1)->latest()->get();
            foreach ($features as $feature) {
                $status = in_array($feature->permission_id, $request->user_permission ?? []) ? 1 : 0;
                $MembershipPlan->MembershipPlanDetail()->createMany([
                    [
                        'feature_id'    => $MembershipPlan->membership_plan_id,
                        'feature_id'    => $feature->id,
                        'status'        => $status,
                    ]
                ]);
            }

            DB::commit();
                return redirect()->route('admin.plan.membership.index')->with('success', 'Plan membership created successfully');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Creating Plan Membership: " . $th->getMessage());
                return redirect()->route('admin.plan.membership.index')->with('danger', 'Failed to create plan membership. Please try again.');
        }
    }

    /**
     * Edit a membership plan
     *
     * This function will retrieve a membership plan by ID and return a view with the membership plan details.
     * The view will use the compact function to display the membership plan details.
     * @param int $id The ID of the membership plan to be edited.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function edit($id)
    {
        $permissionList     = Permissions::whereIsFeatured(1)
            ->with(['module' => function ($query) {
                $query->where('is_active', 1);
            }])
            ->whereHas('module', function ($query) {
                $query->where('is_active', 1);
            })
            ->select('permissions.*', DB::raw('COUNT(module_id) OVER (PARTITION BY module_id) as module_count'))
            ->whereIsActiveFeature(1)
            ->orderByDesc('module_count')
            ->get();

        $result             = MembershipPlan::whereId($id)->firstOrFail();
        $role               = Role::whereId($result->role_id)->first();

        $assignPermission   = $role ? $role->permissions->pluck('id')->toArray() : [];

        return view('plan-membership.edit', compact('result', 'permissionList', 'role', 'assignPermission'));
    }

    /**
     * Update a membership plan
     *
     * This function will update a membership plan with the given ID using the validated data from the PlanUpdate request.
     * It will update the membership plan details and return a redirect to the membership plan index with a success message.
     * If the update fails, it will return a redirect to the membership plan index with a danger message.
     *
     * @param \App\Http\Requests\Admin\PlanMembership\PlanUpdate $request The validated request data.
     * @param int $id The ID of the membership plan to be updated.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(PlanUpdate $request, $id)
    {
        DB::beginTransaction();
        try {
            $MembershipPlan = MembershipPlan::whereId($id)->firstOrFail();
            $MembershipPlan->update([
                'plan_name'         => $request->plan_name,
                'plan_order'        => $request->plan_order,
                'is_free'           => $request->type_plan,
                'percent_discount'  => $request->percent_discount ?? 0,
                'price_discount'    => $request->price_discount ?? 0,
                'price'             => $request->price ?? 0,
                'duration'          => $request->duration,
                'qty'               => $request->qty,
                'plan_description'  => $request->plan_description,
            ]);

            $MembershipPlan->MembershipPlanDetail()->delete();
            $features = Feature::whereIsActive(1)
                ->pluck('permission_id', 'id')
                ->toArray();

            foreach ($features as $feature_id => $permission_id) {
                $status = in_array($permission_id, $request->user_permission ?? []) ? 1 : 0;
                $MembershipPlan->MembershipPlanDetail()->updateOrCreate(
                    [
                        'membership_plan_id' => $MembershipPlan->membership_plan_id,
                        'feature_id'         => $feature_id,
                    ],
                    [
                        'status' => $status,
                    ]
                );
            }

            $userRole                   = Role::whereId($MembershipPlan->role_id)->firstOrFail();
            $userRole->name             = $request->plan_name;
            $userRole->save();

            $userRole->syncPermissions($request->user_permission);
            DB::commit();
                return redirect()->route('admin.plan.membership.index')->with('success', 'Plan membership updated successfully');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Updating Plan Membership: " . $th->getMessage());
            return redirect()->route('admin.plan.membership.index')->with('danger', 'Failed to update plan membership. Please try again.');
        }
    }

    /**
     * Delete a membership plan
     *
     * This function will delete a membership plan with the given ID.
     * It will delete the membership plan and return a redirect to the membership plan index with a success message.
     * If the deletion fails, it will return a redirect to the membership plan index with a danger message.
     *
     * @param int $id The ID of the membership plan to be deleted.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        try {
            MembershipPlan::whereId($id)->delete();
                return redirect()->route('admin.plan.membership.index')->with('success', 'Plan membership deleted successfully');
        } catch (\Throwable $th) {
            Log::error("Error Deleting Plan Membership: " . $th->getMessage());
            return redirect()->route('admin.plan.membership.index')->with('danger', 'Failed to delete plan membership. Please try again.');
        }
    }

    /**
     * Show the detail feature view for the given membership plan ID.
     *
     * Retrieves the membership plan with the given ID, including its membership plan details,
     * and returns the view for the detail feature.
     *
     * @param int $id The ID of the membership plan to show the detail feature for.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function detailFeature($id)
    {
        $result = MembershipPlan::with([
                    'MembershipPlanDetail.features' => function ($query) {
                        $query->where('is_active', true);
                    }
                ])->whereId($id)->firstOrFail();
            return view('plan-membership.detail-feature.detail',compact('result','id'));
    }
}
