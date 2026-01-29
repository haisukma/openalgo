<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\MembershipPayment;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class PaymentSubscriptionController extends Controller
{
    /**
     * Pay a membership payment
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Throwable
     */
    public function pay($id)
    {
        try {
            $result = MembershipPayment::with('stripe')->findOrFail($id);
            Log::info("Payment Info Retrieved: ", ['payment_id' => $id, 'user_id' => auth()->id(), 'payment' => $result]);
                if ($result->stripe && $result->stripe->checkout_url) {
                    return redirect()->away($result->stripe->checkout_url);
                }
                    return redirect()->back()->with('error', 'Checkout URL not found.');
        } catch (ModelNotFoundException $e) {
            return redirect()->back()->with('error', 'Payment not found.');
        } catch (\Throwable $e) {
            Log::error("Error Paying Payment: " . $th->getMessage());
                return redirect()->back()->with('error', 'Something went wrong.');
        }
    }

    /**
     * Success page for a membership payment.
     *
     * If the payment is found, redirects to the subscription plan index with a success message.
     * If the payment is not found, redirects to the subscription plan index with an error message.
     * If the payment is completed or failed, redirects to the subscription plan index with an error message.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Throwable
     */
    public function success($id)
    {
        try {
            $result = MembershipPayment::whereHas('membership.members.user', fn($q) =>
                $q->whereKey(auth()->id())
            )->with('membership.members.user')->find($id);
            if (!$result) {
                Log::error("Error in Payment Info: Payment not found or unauthorized access attempt by user ID: " . auth()->id());
                    return redirect()
                        ->route('subscription.plan.index')
                        ->with('error', 'Payment not found or you do not have permission to access it.');
            }
                if($result->stripe && $result->stripe->status === 'paid') {
                    return redirect()
                        ->route('subscription.plan.index')
                        ->with('success', __("Payment successfully done with invoice $result->invoice_id."));
                }
                    Log::error("Error in Payment Info: Payment not completed or failed for payment ID: " . $id);
                        return redirect()
                            ->route('subscription.plan.index')
                            ->with('error', 'Payment not completed or failed.');   
        } catch (\Throwable $th) {
            Log::error("Error in Payment Info: " . $th->getMessage());
            Log::error("Stack Trace: " . $th);
        }
    }
}
