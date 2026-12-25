<?php

namespace App\Http\Controllers;

use App\Models\PageTemplate;
use App\Models\SubscriptionPlan;
use App\Services\Payments\PaymentProcessor;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentProcessor $payments) {}

    private function customer(Request $request)
    {
        abort_if($request->user()->isAdmin(), 403);
        $workspace = $request->user()->billingWorkspace();
        abort_unless($workspace && $workspace->status === 'active', 403);

        return $request->user();
    }

    public function subscriptionCheckout(Request $request, SubscriptionPlan $plan)
    {
        $user = $this->customer($request);
        $data = $request->validate([
            'provider' => ['required', 'in:stripe,paypal'],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ]);
        $url = $this->payments->subscriptionCheckout($user, $plan, $data['provider'], $data['promo_code'] ?? null);

        return $request->routeIs('api.v1.*')
            ? response()->json(['checkout_url' => $url, 'provider' => $data['provider']])
            : redirect()->away($url);
    }

    public function templateCheckout(Request $request, int $template)
    {
        $user = $this->customer($request);
        $data = $request->validate(['provider' => ['required', 'in:stripe,paypal']]);
        $design = PageTemplate::forCustomer($user)->findOrFail($template);
        $url = $this->payments->templateCheckout($user, $design, $data['provider']);

        return $request->routeIs('api.v1.*')
            ? response()->json(['checkout_url' => $url, 'provider' => $data['provider']])
            : redirect()->away($url);
    }

    /** PayPal redirects here after template order approval; capture it. */
    public function paypalTemplateReturn(Request $request)
    {
        $this->customer($request);
        $token = $request->query('token');
        if ($token) {
            try {
                $this->payments->capturePayPalOrder($token);
            } catch (\Throwable) {
                return to_route('templates.index')->withErrors(['payment' => 'PayPal payment could not be completed.']);
            }
        }

        return to_route('templates.index')->with('saved', 'Payment received. Your template is unlocked.');
    }
}
