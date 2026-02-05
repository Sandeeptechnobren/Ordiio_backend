<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Illuminate\Support\Str;
use App\Traits\ApiResponse;
use App\Models\ordiio_license_categories;
use App\Services\Ordiio\SourceAudioApiService;
use App\Services\SourceAudioService;
use App\Models\ordiio_license_purchases;
use App\Models\OrdiioTransaction;

class OrdiioLicenseController extends Controller
{
    use ApiResponse;
    protected $trackService;
    protected $sourceAudio;

public function __construct(SourceAudioApiService $trackService,SourceAudioService $sourceAudio)
    {
        $this->trackService = $trackService;
        $this->sourceAudio = $sourceAudio;
    }
public function createCheckout(Request $request)
{
    $customer = Auth::user();
    if ($customer->is_subscriber != 0) {
        return ApiResponse::fail('You already have a license. Try upgrading it.');
    }
    $validated = $request->validate([
        'name'          => 'required|string',
        'region'        => 'required|string',
        'track_id'      => 'required',
        'project_title' => 'nullable|string'
    ]);
    $license = ordiio_license_categories::where('name', $validated['name'])->where('region', $validated['region'])->first();
    if (!$license) {
        return ApiResponse::fail('Invalid license category selected.');
    }
    $reference = 'ORDIIO_' . uniqid();
    $purchase = ordiio_license_purchases::create([
        'uuid'                => (string) Str::uuid(),
        'customer_id'         => $customer->id,
        'license_category_id' => $license->id,
        'track_id'            => $validated['track_id'],
        'amount'              => $license->license_cost,
        'currency'            => $license->currency,
        'status'              => 'pending',
        'payment_reference'   => $reference,
        'project_title'       => $validated['project_title'] ?? null,
        'meta'                => [
            'license_name' => $license->name,
            'region'       => $license->region,
            'duration'     => $license->duration
        ]
    ]);
    Stripe::setApiKey(env('ORDIIO_STRIPE_SECRET_KEY'));
    $session = Session::create([
        'mode' => 'payment',
        'line_items' => [[
            'price'    => $license->stripe_price_id,
            'quantity' => 1
        ]],
        'customer_email' => $customer->email, 
        'metadata' => [
            'purchase_uuid' => $purchase->uuid,
            'reference_id'  => $reference,
            'customer_id'   => $customer->id
        ],
        'success_url' => route('license.payment.success.page') . '?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url'  => route('license.payment.cancel.page'),
    ]);
    $purchase->update([
        'stripe_session_id' => $session->id
    ]);
    OrdiioTransaction::create([
        'reference_id'      => $reference,
        'customer_id'       => $customer->id,
        'type'              => 'license',
        'amount'            => $license->license_cost,
        'currency'          => $license->currency,
        'stripe_session_id' => $session->id,
        'status'            => 'pending'
    ]);
    return ApiResponse::success([
        'checkout_url' => $session->url,
        'session_id'   => $session->id,
        'uuid'         => $purchase->uuid
    ], 'License purchase created successfully');
}


public function paymentSuccess(Request $request)
    {
        $sessionId = $request->query('session_id');
        if (!$sessionId) {
            return ApiResponse::fail('Missing session_id');
        }
        Stripe::setApiKey(env('ORDIIO_STRIPE_SECRET_KEY'));
        $session = Session::retrieve($sessionId);
        $reference = $session->metadata->reference_id ?? null;
        if (!$reference) {
            return ApiResponse::fail('Missing reference in session metadata');
        }
        $purchase = ordiio_license_purchases::where('payment_reference', $reference)->first();
        if (!$purchase) {
            return ApiResponse::fail('Purchase not found');
        }
        $ordiio_license_id = 'ORDIIO' . strtoupper(Str::random(10));
        if ($purchase->status !== 'paid') {
            $purchase->update([
                'status'                => 'paid',
                'stripe_session_id'     => $sessionId,
                'stripe_payment_intent' => $session->payment_intent,
                'ordiio_license_id'  => $ordiio_license_id
            ]);
            OrdiioTransaction::where('reference_id', $reference)
                ->update(['status' => 'complete']);
        }
        return view('payments_ordiio.license_success');
    }
public function paymentCancel(Request $request)
    {
        return ApiResponse::success(null, 'Payment cancelled');
    }
public function webhook(Request $request)
    {
        $payload = $request->getContent();
        $sig     = $request->header('Stripe-Signature');
        $secret  = env('ORDIIO_STRIPE_WEBHOOK_SECRET');
        try {
            $event = \Stripe\Webhook::constructEvent(
                $payload,
                $sig,
                $secret
            );
        } catch (\Exception $e) {
            return response('Invalid payload', 400);
        }
        if ($event->type === 'checkout.session.completed') {
            $session   = $event->data->object;
            $reference = $session->metadata->reference_id ?? null;
            if ($reference) {
                $purchase = ordiio_license_purchases::where('payment_reference', $reference)->first();
                if ($purchase && $purchase->status !== 'complete') {
                    $purchase->update([
                        'status'                => 'complete',
                        'stripe_session_id'     => $session->id,
                        'stripe_payment_intent' => $session->payment_intent
                    ]);

                    OrdiioTransaction::where('reference_id', $reference)
                        ->update(['status' => 'complete']);
                }
            }
        }
        if ($event->type === 'payment_intent.payment_failed') {
            $intent    = $event->data->object;
            $metadata  = $intent->metadata ?? [];
            $reference = $metadata['reference_id'] ?? null;
            if ($reference) {
                ordiio_license_purchases::where('payment_reference', $reference)->update(['status' => 'failed']);
                OrdiioTransaction::where('reference_id', $reference)->update(['status' => 'failed']);
            }
        }
        return response('ok');
    }
public function listPurchases(Request $request)
    {
        $perPage = (int) $request->query('perPage', 15);
        $query = ordiio_license_purchases::with('category', 'customer')
            ->orderBy('created_at', 'desc');
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->query('customer_id'));
        }
        return ApiResponse::success($query->paginate($perPage));
    }
public function licenseDropdown()
    {
        return ApiResponse::success(
            ordiio_license_categories::select('id', 'name', 'region', 'stripe_price_id')->get()
        );
    }
public function get_license_category(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'status'  => 401,
                'message' => 'Please login!'
            ]);
        }
        $license_details = ordiio_license_categories::selectRaw('MIN(id) as id,name,MIN(description) as description')->groupBy('name')->get();
        return response()->json([
            'status'  => 200,
            'message' => 'License list fetched successfully',
            'data'    => $license_details
        ]);
    }
public function licenseSuccessPage(Request $request)
    {
        return view('payments_ordiio.license_success');
    }
public function licenseCancelPage(Request $request)
    {
        return view('payments_ordiio.license_cancel');
    }
public function licensedTracks(Request $request)
{
    $user = Auth::user();

    $licensed_tracks = ordiio_license_purchases::where('customer_id', $user->id)
        ->where('status', 'manual') 
        ->get();
    $tracks_with_details = $licensed_tracks->map(function ($item) {
        $trackDetails = $this->trackService->individualTrackData($item->track_id);

        return [
            'license' => $item,
            'track'   => $trackDetails
        ];
    });

    return response()->json([
        'status'  => 'Success',
        'message' => 'Licensed Tracks fetched successfully',
        'data'    => $tracks_with_details
    ]);
}
public function purchasedTracks(Request $request)
{
    $user = Auth::user();

    $licensed_tracks = ordiio_license_purchases::where('customer_id', $user->id)
        ->where('status', 'paid') 
        ->get();
    $tracks_with_details = $licensed_tracks->map(function ($item) {
        $trackDetails = $this->trackService->individualTrackData($item->track_id);

        return [
            'license' => $item,
            'track'   => $trackDetails
        ];
    });

    return response()->json([
        'status'  => 'Success',
        'message' => 'Licensed Tracks fetched successfully',
        'data'    => $tracks_with_details
    ]);
}

}
