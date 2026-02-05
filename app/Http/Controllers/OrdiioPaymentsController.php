<?php
namespace App\Http\Controllers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Illuminate\Support\Str;
use App\Traits\ApiResponse;
use App\Models\OrdiioSubscription;
use App\Models\OrdiioUser;

class OrdiioPaymentsController extends Controller
{
    use ApiResponse;

    // private $priceMap = [
    //     'commercial' => [
    //         'africa' => ['yearly' => 'price_1S7wqHPHX6P7B0mlYXWsmTFd'],
    //         'general' => ['yearly' => 'price_1S7wpgPHX6P7B0mlW17SOvZM']
    //     ],
    //     'creator' => [
    //         'general' => [
    //             'monthly' => 'price_1S7wl5PHX6P7B0mlAf2tf0W8',
    //             'yearly'  => 'price_1S7wmPPHX6P7B0mlwgwoij7x'
    //         ],
    //         'africa' => [
    //             'monthly' => 'price_1S7wnDPHX6P7B0mlLjCgfPKv',
    //             'yearly'  => 'price_1S7wniPHX6P7B0mlYhH6FaA6'
    //         ]
    //     ]
    // ];
    private $priceMap = [
        'commercial' => [
            'africa' => ['yearly' => 'price_1S016cPHX6P7B0mlucT1yfCw'],
            'general' => ['yearly' => 'price_1Ryj68PHX6P7B0mlBiFbtlgE']
        ],
        'creator' => [
            'general' => [
                'monthly' => 'price_1S00zoPHX6P7B0mlE5hR8I9P',
                'yearly'  => 'price_1S00zoPHX6P7B0ml5H7xfKJT'
            ],
            'africa' => [
                'monthly' => 'price_1RydxgPHX6P7B0mlKxb5ZYPt',
                'yearly'  => 'price_1S00mUPHX6P7B0mlfHmUCRbP'
            ]
        ]
    ];
    // public function createCheckout(Request $request)
    // {
    //     $user = Auth::user();

    //     $data = $request->validate([
    //         'subscription_type' => 'required|string',
    //         'validity' => 'required|string',
    //         'region' => 'required|string'
    //     ]);

    //     $subscriptionType = strtolower($data['subscription_type']);
    //     $validity = strtolower($data['validity']);
    //     $region = strtolower($data['region']);

    //     if (!isset($this->priceMap[$subscriptionType][$region][$validity])) {
    //         return self::fail('Price not found for selected option', 422);
    //     }

    //     $priceId = $this->priceMap[$subscriptionType][$region][$validity];

    //     Stripe::setApiKey(env('ORDIIO_STRIPE_SECRET_KEY'));

    //     $session = Session::create([
    //         'mode' => 'subscription',
    //         'line_items' => [[
    //             'price' => $priceId,
    //             'quantity' => 1
    //         ]],
    //         'customer_email' => $user->email,
    //         'metadata' => [
    //             'subscription_type' => $subscriptionType,
    //             'validity' => $validity,
    //             'region' => $region
    //         ],
    //         'success_url' => route('ordiio.payment.success.page') . '?session_id={CHECKOUT_SESSION_ID}',
    //         'cancel_url' => route('ordiio.payment.cancel.page')
    //     ]);

    //     OrdiioSubscription::create([
    //         'uuid' => Str::uuid(),
    //         'subscription_type' => $subscriptionType,
    //         'validity' => $validity,
    //         'region' => $region,
    //         'customer_email' => $user->email,
    //         'stripe_session_id' => $session->id,
    //         'payment_status' => 'pending',
    //         'metadata' => $session->metadata
    //     ]);
    //     return response()->json([
    //         'status'       => 201,
    //         'message'      => 'License purchase created successfully',
    //         'checkout_url' => $session->url,
    //         'session_id'   => $session->id,
    //     ]);
    //     // return self::success([
    //     //     'checkout_url' => $session->url,
    //     //     'session_id' => $session->id
    //     // ], 'Checkout created', 201);
    // }
public function createCheckout(Request $request)
{
    $user = Auth::user();

    $data = $request->validate([
        'subscription_type' => 'required|string',
        'validity'          => 'required|string',
        'region'            => 'required|string',
        'coupon_code'       => 'nullable|string'
    ]);

    $subscriptionType = strtolower($data['subscription_type']);
    $validity         = strtolower($data['validity']);
    $region           = strtolower($data['region']);
    $couponCode       = $data['coupon_code'] ?? null;

    if (!isset($this->priceMap[$subscriptionType][$region][$validity])) {
        return self::fail('Price not found for selected option', 422);
    }

    $priceId = $this->priceMap[$subscriptionType][$region][$validity];

    Stripe::setApiKey(env('ORDIIO_STRIPE_SECRET_KEY'));

    $discounts = [];

    if ($couponCode) {

        try {
            $promotion = \Stripe\PromotionCode::all([
                'code' => $couponCode,
                'active' => true,
                'limit' => 1
            ]);

            if (!empty($promotion->data)) {
                $discounts[] = [
                    'promotion_code' => $promotion->data[0]->id
                ];
            } else {
                return self::fail('Invalid or expired coupon code', 400);
            }

        } catch (\Exception $e) {
            return self::fail('Invalid coupon: ' . $e->getMessage(), 400);
        }
    }

    $sessionData = [
        'mode' => 'subscription',
        'line_items' => [[
            'price'    => $priceId,
            'quantity' => 1
        ]],
        'customer_email' => $user->email,
        'metadata' => [
            'subscription_type' => $subscriptionType,
            'validity'          => $validity,
            'region'            => $region,
            'coupon_code'       => $couponCode
        ],
        'success_url' => route('ordiio.payment.success.page') . '?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url'  => route('ordiio.payment.cancel.page')
    ];

    if (!empty($discounts)) {
        $sessionData['discounts'] = $discounts;
    }

    $session = Session::create($sessionData);

    OrdiioSubscription::create([
        'uuid'              => Str::uuid(),
        'subscription_type' => $subscriptionType,
        'validity'          => $validity,
        'region'            => $region,
        'customer_email'    => $user->email,
        'stripe_session_id' => $session->id,
        'payment_status'    => 'pending',
        'metadata'          => $session->metadata
    ]);

    return response()->json([
        'status'       => 201,
        'message'      => 'License purchase created successfully',
        'checkout_url' => $session->url,
        'session_id'   => $session->id,
    ]);
}

    public function paymentSuccess(Request $request)
    {
        $sessionId = $request->query('session_id');
        if (!$sessionId) return redirect()->route('ordiio.payment.cancel.page');

        Stripe::setApiKey(env('ORDIIO_STRIPE_SECRET_KEY'));

        $session = Session::retrieve($sessionId);

        $purchase = OrdiioSubscription::where('stripe_session_id', $sessionId)->first();
        
        if (!$purchase) return redirect()->route('ordiio.payment.cancel.page');
        $user=OrdiioUser::where('email',$purchase->customer_email)->first();
        if ($user) {
            $user->update([
                'is_subscriber' => 1
            ]);
        }
        $status = $session->payment_status ?? 'pending';

        $purchase->update([
            'payment_status' => $status === 'paid' ? 'paid' : $status,
            'stripe_subscription_id' => $session->subscription ?? null,
            'stripe_payment_intent_id' => $session->payment_intent ?? null
        ]);

        return view('payments_ordiio.ordiio_success'); 
    }

    public function paymentCancel()
    {
        return view('payments_ordiio.ordiio_cancel');
    }


public function subscriptionDetails()
    {
        $user = Auth::user();

        $subscriptions = OrdiioSubscription::where('customer_email', $user->email)
            ->where('payment_status', 'paid')
            ->get()
            ->map(function ($item) {

                $created = Carbon::parse($item->created_at);

                if ($item->validity === 'yearly') {
                    $expiry = $created->copy()->addYear();
                } elseif ($item->validity === 'monthly') {
                    $expiry = $created->copy()->addMonth();
                } else {
                    $expiry = null;
                }

                $item->expiry_date = $expiry ? $expiry->toDateString() : null;
                $item->starts_from = $created->toDateString();

                return $item;
            });

        return ApiResponse::success($subscriptions, 'Subscription details fetched successfully');
    }

}
