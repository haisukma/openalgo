<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Membership;
use App\Models\Subscription;
use Illuminate\Http\Request;
use App\Models\MembershipPlan;
use App\Models\MembershipPayment;
use Illuminate\Support\Facades\Log;

class MembershipController extends Controller
{
    /**
     * Get duration of a membership plan.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDuration(Request $request)
    {
        $planId = $request->plan_id;
        $plan   = MembershipPlan::where('id', $planId)
                ->pluck('qty')
                ->first();
            return response()->json(['duration' => $plan]);
    }
}
