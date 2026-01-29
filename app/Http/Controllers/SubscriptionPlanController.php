<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Stripe\Stripe;
use App\Models\Membership;
use Illuminate\Support\Str;
use App\Models\StripPayment;
use Illuminate\Http\Request;
use Stripe\Checkout\Session;
use App\Models\MembershipPlan;
use App\Models\MembershipPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\Member\SubscriptionPlan\Store;

class SubscriptionPlanController extends Controller
{
    /**
     * Construct method to set middleware for permission "Subscription Plan".
     * The middleware is set only for the index, create, and store methods.
     */
    public function __construct()
    {
        $this->middleware('permission:show-subscription-plan',      ['only' => ['index']]);
        $this->middleware('permission:create-subscription-plan',    ['only' => ['create','store']]);
        $this->middleware('permission:change-subscription-plan',    ['only' => ['change','changePlan']]);
    }

    /**
     * Show the list of subscription plans for the current user.
     * Only one subscription plan can be active at a time.
     * The active plan is determined by the latest payment date.
     * If the user has a subscription plan which has expired,
     * the user can change to a new plan.
     * The "Changed" status is used to indicate that the user
     * has changed their subscription plan.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $memberId = auth()->user()->memberProfile->id ?? null;
        $results = Membership::with([
                    'payment' => fn($q) => $q->latest(),
                    'plans'
                ])
                ->where('member_id', $memberId)
                ->orderByDesc(
                    MembershipPayment::select('created_at')
                        ->whereColumn('membership_id', 'memberships.id')
                        ->latest()
                        ->limit(1)
                )
                ->get();
        $plan = $results->first(function ($item) {
            return $item->status === 'Active' && $item->expiry_date >= today()->toDateString() || $item->status === 'Changed';
        });
            return view('subscription_plan.index',compact('results','plan'));
    }

    /**
     * Display the form for creating a new subscription plan.
     *
     * Retrieves a list of available membership plans and passes it to the
     * subscription plan creation view for selection.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $membership = MembershipPlan::whereIsFree(0)->orderBy('plan_order', 'asc')
                            ->get()
                            ->mapWithKeys(function ($item) {
                                return [$item->id => $item->plan_name . ' - ' . subscriptionPaymentSettings()['CURRENCY_SYMBOL'] . $item->price * $item->qty . " / $item->qty $item->duration"];
                            })->prepend('Select Plan', '');
            return view('subscription_plan.create',compact('membership'));
    }

    /**
     * Create a new subscription plan.
     *
     * Creates a new subscription plan using the incoming request data.
     * The request data is validated using the Store request class.
     * The subscription plan is created as inactive and a payment request is created.
     * The payment request is created using the stripe checkout session.
     * The stripe session is created and the payment request is saved with the stripe session id.
     * The response is redirected to the subscription plan index route with a success message.
     * If an error occurs while creating the subscription plan, the response is redirected to the subscription plan index route with an error message.
     * @param Store $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Store $request)
    {
        DB::beginTransaction();
        try {
            Stripe::setApiKey(paymentSettings()['STRIPE_SECRET']);
            $memberId   = auth()->user()->memberProfile->id ?? null;
            $membership = Membership::create([
                'member_id'   => $memberId,
                'plan_id'     => $request->plan_id,
                'start_date'  => $request->start_date,
                'expiry_date' => $request->expiry_date,
                'status'      => 'Inactive',
            ]);
    
            $payment = MembershipPayment::create([
                'membership_id'     => $membership->id,
                'plan_id'           => $membership->plans->id,
                'payment_id'        => Str::uuid(),
                'transaction_id'    => Str::uuid(),
                'status'            => 'Unpaid',
                'amount'            => $membership->plans->price * $membership->plans->qty,
            ]);
            
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => "Subscription Plan - " . $membership->plans->plan_name,
                        ],
                        'unit_amount' => ($membership->plans->price * $membership->plans->qty) * 100,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'client_reference_id' => $payment->payment_id,
                'success_url' => route('payment.subscription.pay.success', $payment->id),
                'cancel_url' => route('subscription.plan.index'),
            ]);

                StripPayment::create([
                    'membership_payment_id' => $payment->id,
                    'stripe_session_id'     => $session->id,
                    'status'                => $session->payment_status,
                    'amount_total'          => $session->amount_total / 100,
                    'currency'              => $session->currency,
                    'checkout_url'          => $session->url,
                    'stripe_created_at'     => Carbon::createFromTimestamp($session->created),
                    'stripe_expires_at'     => Carbon::createFromTimestamp($session->expires_at),
                ]);
                    DB::commit();
                        return redirect()->route('subscription.plan.index')->with('success', __('Subscription Plan created successfully.'));
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Creating Subscription Plan: " . $th->getMessage());
                return redirect()->route('subscription.plan.index')->with('error', __('Subscription Plan created failed.'));
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function change($id)
    {
        $membership = Membership::findOrFail($id);
        $plans = MembershipPlan::whereIsFree(0)->orderBy('plan_order', 'asc')
                                    ->get()
                                    ->mapWithKeys(function ($item) {
                                        return [$item->id => $item->plan_name . ' - ' . subscriptionPaymentSettings()['CURRENCY_SYMBOL'] . $item->price * $item->qty . " / $item->qty $item->duration"];
                        })->prepend('Select Plan', '');
            return view('subscription_plan.change', compact('membership', 'plans', 'id'));
    }

    /**
     * Change the subscription plan for a membership.
     *
     * Validates the new plan ID and updates the current active membership status to 'Changed'.
     * Creates a new membership with the new plan as 'Inactive' and initiates an unpaid payment request.
     * Utilizes Stripe to create a payment session for the new plan.
     * Commits the transaction upon success or rolls back on failure.
     *
     * @param \Illuminate\Http\Request $request The incoming request containing the new plan ID.
     * @param int $id The ID of the current active membership to be changed.
     * @return \Illuminate\Http\RedirectResponse Redirects to the subscription plan index with a status message.
     */
    public function changePlan(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $setting = paymentSettings();
            
            $request->validate([
                'new_plan_id' => 'required|exists:membership_plans,id',
            ]);
    
            $currentMembership = Membership::whereId($id)
                                        ->where('status', 'Active')
                                        ->latest()
                                        ->first();
    
            if ($currentMembership) {
                $currentMembership->update(['status' => 'Changed']);
            }
    
            Stripe::setApiKey($setting["STRIPE_SECRET"]);
            $newMembership = Membership::create([
                'member_id'   => $currentMembership->member_id,
                'plan_id'     => $request->new_plan_id,
                'start_date'  => $request->start_date,
                'expiry_date' => $request->expiry_date,
                'status'      => 'Inactive',
            ]);
    
            $payment = MembershipPayment::create([
                'membership_id'  => $newMembership->id,
                'plan_id'        => $request->new_plan_id,
                'payment_id'     => Str::uuid(),
                'transaction_id' => Str::uuid(),
                'status'         => 'Unpaid',
                'amount'         => $newMembership->plans->price * $newMembership->plans->qty,
            ]);
    
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => "Subscription Plan - " . $newMembership->plans->plan_name,
                        ],
                        'unit_amount' => ($newMembership->plans->price * $newMembership->plans->qty) * 100,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'client_reference_id' => $payment->payment_id,
                'success_url' => route('payment.subscription.pay.success', $payment->id),
                'cancel_url' => route('subscription.plan.index'),
            ]);
    
            StripPayment::create([
                'membership_payment_id' => $payment->id,
                'stripe_session_id'     => $session->id,
                'status'                => $session->payment_status,
                'amount_total'          => $session->amount_total / 100,
                'currency'              => $session->currency,
                'checkout_url'          => $session->url,
                'stripe_created_at'     => Carbon::createFromTimestamp($session->created),
                'stripe_expires_at'     => Carbon::createFromTimestamp($session->expires_at),
            ]);
            DB::commit();
                return redirect()->route('subscription.plan.index')->with('success', __('Subscription Plan changed successfully.'));
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error Changing Subscription Plan: " . $th->getMessage());
                return redirect()->route('subscription.plan.index')->with('error', __('Subscription Plan changed failed.'));
        }
    }
}
