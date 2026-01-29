<?php

namespace App\Http\Controllers\Website;

use Illuminate\Http\Request;
use App\Models\MembershipPlan;
use App\Http\Controllers\Controller;

class HomeController extends Controller
{
    
    public function index()
    {
        $plans = MembershipPlan::whereHas('MembershipPlanDetail.features', function($q){
                    $q->where('is_active', 1);
                 })
                ->with(['MembershipPlanDetail.features' => function($q){
                    $q->where('is_active', 1);
                }])
                ->orderBy('plan_order', 'asc')
                ->latest()
                ->get();
        return view('website.page.beranda', compact('plans'));
    }
}
