<?php

namespace App\Http\Controllers;

use Stripe\Stripe;
use Stripe\Webhook;
use Illuminate\Http\Request;
use App\Models\MembershipPlan;
use App\Models\MembershipPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;

class WebhookStripeController extends Controller
{
    public function checkout(Request $request)
    {
        $setting    = paymentSettings();

        Stripe::setApiKey($setting["STRIPE_SECRET"]);
        $payload    = $request->getContent();
        $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

        try {
            $event = Webhook::constructEvent(
                $payload,
                $sig_header,
                $setting["STRIPE_WEBHOOK_SECRET"]
            );

            Log::info('Webhook event received', ['type' => $event->type]);
            
        } catch (\UnexpectedValueException $e) {
            Log::error('Invalid payload', ['error' => $e->getMessage()]);
            return response('Invalid payload', 400);
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            Log::error('Invalid signature', ['error' => $e->getMessage()]);
            return response('Invalid signature', 400);
        }

        switch ($event->type) {
            case 'checkout.session.completed':

                DB::beginTransaction();
                try {

                    $session = $event->data->object;
                    $payment = MembershipPayment::wherePaymentId($session->client_reference_id)->first();
                    if ($payment) {
                        $payment->update([
                            'payment_date'   => now(),
                            'payment_method' => 'Online Payment Card',
                            'status'         => 'Paid',
                            'notes'          => 'Stripe - Payment successfully done',
                        ]);
    
                        $payment->membership()->update(['status' => 'Active']);
                        $payment->stripe()->update(['status' => 'paid']);
                    }
    
                    $plan       = MembershipPlan::whereId($payment->plan_id)->with('role')->first();
                    $account    = $payment->membership->members->user;
                    $account->assignRole($plan->role->name);
                    app(PermissionRegistrar::class)->forgetCachedPermissions();

                    DB::commit();
                } catch (\Throwable $th) {
                    DB::rollBack();
                    Log::error('Error processing checkout session', ['error' => $th->getMessage()]);
                    return response('Error processing checkout session', 500);
                }

                break;

            case 'checkout.session.expired':
                $session = $event->data->object;

                Log::warning('Checkout session expired', ['session' => $session]);

                $payment = MembershipPayment::wherePaymentId($session->client_reference_id)->first();
                if ($payment && $payment->status !== 'Paid') {
                    $payment->update([
                        'status' => 'Expired',
                        'notes'  => 'Stripe - Session expired before payment completed',
                    ]);
                }
                break;

            case 'payment_intent.canceled':
                $intent = $event->data->object;

                Log::warning('Payment intent canceled', ['intent' => $intent]);

                $payment = MembershipPayment::wherePaymentId($intent->metadata->client_reference_id ?? null)->first();
                if ($payment && $payment->status !== 'Paid') {
                    $payment->update([
                        'status' => 'Canceled',
                        'notes'  => 'Stripe - Payment was canceled or expired',
                    ]);
                }
                break;
        }
            return response()->json(['status' => 'success']);
    }
}
