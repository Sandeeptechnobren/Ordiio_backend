<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\OrdiioUser;
use App\Models\Licensed_track;
use App\Models\ordiio_license_categories;
use App\Models\ordiio_license_purchases;
use App\Models\OrdioCheckoutSession;
use App\Models\ordiio_track_download_project_details;
use App\Models\Ordiio_usage_events;//Ordiio_usage_events
use App\Models\Ordiio_transaction;
use App\Models\OrdiioSubscription;
use Stripe\Stripe;
use Stripe\Webhook;
use Stripe\Event;
use Stripe\Checkout\Session;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Services\SonicSearchService;
class OrdiioController extends Controller
{
public function registerUser(Request $request)
{
    DB::beginTransaction();
    try {
        $validated = $request->validate([
            'first_name' => 'required|string',
            'last_name'  => 'required|string',
            'email'      => 'required|email|unique:users,email',
            'password'   => 'required|string|min:8'
        ]);

        $is_registered = OrdiioUser::where('email', $validated['email'])->exists();
        if ($is_registered) {
            return response()->json([
                'status'  => 201,
                'message' => 'Email already exists'
            ]);
        }

        $user = OrdiioUser::create([
            'first_name'        => $validated['first_name'],
            'last_name'         => $validated['last_name'],
            'email'             => $validated['email'],
            'password'          => Hash::make($validated['password']),
            'verification_token'=> Str::random(40)
        ]);

        $verificationLink = url('api/verify-account/' . $user->verification_token);

        Http::post('https://apiadmin.schoolexl.com/index.php/api/v2/ordiio/account_activation', [
            'link'  => $verificationLink,
            'email' => $user->email,
            'name'  => $user->first_name
        ]);

        DB::commit();

        return response()->json([
            'status'  => 201,
            'message' => 'User registered successfully. Activation email sent.',
            'data'    => $user
        ], 201);

    } catch (Exception $e) {
        DB::rollBack();
        return response()->json([
            'status'  => 500,
            'message' => 'Unable to register',
            'error'   => $e->getMessage()
        ], 500);
    }
}
// public function verifyAccount($token)
//     {
//         $user = OrdiioUser::where('verification_token', $token)->first();

//         if (!$user) {
//             return response()->json([
//                 'status' => false,
//                 'message' => 'Invalid verification link'
//             ]);
//         }

//         $user->email_verified_at = now();
//         $user->verification_token = null;
//         $user->save();

//         return response()->json([
//             'status' => true,
//             'message' => 'Account verified successfully'
//         ]);
//     }
public function verifyAccount($token)
{
    $user = OrdiioUser::where('verification_token', $token)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid verification link'
            ]);
        }

    $user->email_verified_at = now();
    $user->verification_token = null;
    $user->save(); 
    return redirect()->away('https://app.ordiio.com/email-verified');
}

public function loginUser(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'password' => 'required|string'
    ]);
    $user = OrdiioUser::select(
        'id',
        'first_name',
        'last_name',
        'email',
        'password',
        'created_at',
        'is_subscriber',
        'company_type',
        'type',
        'email_verified_at'
    )->where('email', $request->email)->first();
    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json([
            'status'  => 401,
            'message' => 'Invalid credentials'
        ], 401);
    }
    if (!$user->email_verified_at) {
        return response()->json([
            'status'  => 403,
            'message' => 'Please verify your email before logging in.'
        ], 403);
    }
    $is_licensed = ordiio_license_purchases::where('customer_id', $user->id)
        ->where('status', 'complete')
        ->exists();
    $token = $user->createToken('auth_token')->plainTextToken;
    return response()->json([
        'status'       => 200,
        'message'      => 'Login successful',
        'access_token' => $token,
        'token_type'   => 'Bearer',
        'user'         => $user,
        'is_subscriber'=> $user->is_subscriber,
        'member_since' => $user->created_at->year,
        'company_type' => $user->company_type,
    ]);
}

public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);
        $status = Password::sendResetLink(
            $request->only('email')
        );
        if ($status === Password::RESET_LINK_SENT) {
            return response()->json([
                'status'  => 200,
                'message' => 'Password reset link sent to your email'
            ]);
        }
        return response()->json([
            'status'  => 500,
            'message' => 'Unable to send reset link'
        ], 500);
    }
    

public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'status'  => 200,
            'message' => 'Logged out successfully'
        ]);
    }
public function verifyToken(Request $request)
    {
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['message' => 'Token missing'], 401);
        }
        $fullToken = str_replace('Bearer ', '', $authHeader);
        if (!str_contains($fullToken, '|')) {
            return response()->json(['message' => 'Malformed token'], 401);
        }
        [$id, $plainToken] = explode('|', $fullToken, 2);
        $tokenRecord = PersonalAccessToken::find($id);
        if (
            $tokenRecord &&
            hash_equals($tokenRecord->token, hash('sha256', $plainToken)) 
        ) {
            return response()->json([
                'message' => 'Token is valid',
                'user_id' => $tokenRecord->tokenable_id,
                'user_type' => $tokenRecord->tokenable_type,
            ]);
        }
        return response()->json(['message' => 'Invalid token'], 401);
    }
public function getUserData(Request $request)
{
    $userData=OrdiioUser::select('email','first_name','last_name')->get();
    return response()->json([
        'User Data'=>$userData
    ]);
}
public function create_license_category(Request $request)
{
    $validated = $request->validate([
        '*.name' => 'required|string|max:100',
        '*.description' => 'required|string',
        '*.allowed_usage' => 'nullable|array',
        '*.restrictions' => 'nullable|string',
        '*.price_model' => 'required|in:pay_per_track,subscription,custom',
    ]);
    $inserted = [];
    foreach ($validated as $licenseData) {
        $inserted[] = ordiio_license_categories::create($licenseData);
    }
    return response()->json([
        'message' => 'License categories created successfully.',
        'data' => $inserted
    ], 201);
} 
    
public function get_license_category(Request $request){
    $client_id=Auth::user()->id;
    $client_exists=OrdiioUser::where('id',$client_id)->exists(); 
    if(!$client_exists){
        return response()->json([
            'status'=>200,
            'message'=>'Please login!'
        ]);
    }
    $license_details = ordiio_license_categories::select('id','name', 'description')->get();

    return response()->json([
        'status'  => 200,
        'message' => 'License list fetched successfully',
        'data'    => $license_details
    ]);
}

public function isSubscriber(Request $request){
    $user_id = Auth::user()->id;
    $is_subscriber = OrdiioUser::where('id', $user_id)->value('is_subscriber');
    return response()->json([
        'status'=>200,
        'isSubscriber'=>$is_subscriber,
        'message'=>'Subscription status fetched successfully'
    ]);
}
public function isdownloadable(Request $request){
    $validated=$request->validate([
        'track_id'=>'required',
    ]);
    $user_id = Auth::user()->id;
    $is_downloadable=0;
    $is_subscriber = OrdiioUser::where('id', $user_id)->value('is_subscriber');
    if($is_subscriber){
        $is_downloadable=1;
    }
    $is_licensed=ordiio_license_purchases::where('customer_id',$user_id)->where('track_id',$validated['track_id'])->where('status',['paid','manual'])->exists();
    if($is_licensed){
        $is_downloadable=1;
    }
    return response()->json([
        'status'=>200,
        'is_downloadable'=>$is_downloadable,
        'message'=>'Subscription status fetched successfully'
    ]);
}

public function make_as_subscriber(Request $request){
    $user_id=Auth::user()->id;
    $validated = $request->validate([
        "email"      => "required|email",
        "valid_from" => "required|date",
        "valid_to"   => "required|date|after_or_equal:valid_from",
    ]);
    $user = OrdiioUser::where('email', $validated['email'])
    ->where('id',$user_id)
    ->first();
    if (!$user) {
        return response()->json([
            'status'  => 404,
            'message' => 'User not found',
        ], 404);
    }
    if($user->is_subscriber==1){
        return response()->json([
            'status'  => 201,
            'message' => 'The following User is already a subscriber.',
        ], 404);
    }
    $user->is_subscriber = 1;
    $user->valid_from    = $validated['valid_from'];
    $user->valid_to      = $validated['valid_to'];
    $user->save();
    return response()->json([
        'status'  => 200,
        'message' => 'The user is now a Subscriber',
    ]);
}

public function reset_password(Request $request)
{
    $user = Auth::user();
    $validated = $request->validate([
        'current_password' => 'required',
        'new_password'     => 'required', 
    ]);
    if (!Hash::check($validated['current_password'], $user->password)) {
        return response()->json(['error' => 'Current password is incorrect'], 400);
    }
    $user->password = Hash::make($validated['new_password']);
    $user->save();

    return response()->json(['message' => 'Password updated successfully']);
}

public function update_company_type(Request $request)
    {
    $user_id=Auth::user()->id;
    $validated=$request->validate([
        'company_type'=>'required',
    ]);
    $user = OrdiioUser::findOrFail($user_id);
    $user->company_type = $validated['company_type'];
    $user->save();
    return response()->json([
        'status'=>200,
        'message'=>'Company type updated Successfully!'
    ]);
    }

// public function download_track(Request $request)
//     {
//         $user = Auth::user();
//         $validated = $request->validate([
//             'project_title' => 'required|string',
//             'project_type'  => 'required|string',
//             'track_id'      => 'required|integer',
//         ]);
//         $isSubscriber = $user->is_subscriber == 1;
//         $plan_type=OrdiioSubscription::where('customer_email',$user->email)->get('subscription_type');
//         if ($isSubscriber) {
//             do {
//                 $licenseId = 'ORDIIO' . strtoupper(Str::random(10));
//             } while (ordiio_license_purchases::where('ordiio_license_id', $licenseId)->exists());
//             ordiio_license_purchases::create([
//                 'customer_id'        => $user->id,
//                 'track_id'           => $validated['track_id'],
//                 'project_title'      => $validated['project_title'],
//                 'project_type'       => $validated['project_type'],
//                 'status'             => 'manual',
//                 'payment_reference'  => $licenseId,
//                 'ordiio_license_id'  => $licenseId,
//             ]);
//             $usage_events=Ordiio_usage_events::create([
//                     'track_id'=>$validated['track_id'],
//                     'user_id' =>$user->id,
//                     'event_type'=>'download',
//                     'plan_type'=>$plan_type,
//                     'project_id' => $validated['project_title'],
//                 ]);
//                 dd($usage_events);
//             return response()->json([
//                 'status'  => 200,
//                 'message' => 'Track download allowed. License generated for subscriber.'
//             ]);
//         }
//         $licenseExists = ordiio_license_purchases::where([
//             'customer_id' => $user->id,
//             'track_id'    => $validated['track_id'],
//             'status'      => 'paid',
//         ])
//         ->whereNotNull('stripe_session_id')
//         ->exists();
//         $plan_type = $license?->licenseCategory?->category_key ?? 'license';
        
//         if (!$licenseExists) {
//             return response()->json([
//                 'status'  => 403,
//                 'message' => 'You must purchase a license to download this track.'
//             ]);
//         }
//         $usage_events=Ordiio_usage_events::create([
//             'track_id'=>$validated['track_id'],
//             'user_id' =>$user->id,
//             'event_type'=>'download',
//             'plan_type'=>$plan_type,
//             'project_id' => $validated['project_title'],
//         ]);
//         return response()->json([
//             'status'  => 200,
//             'message' => 'Track download allowed.'
//         ]);
//     }
public function download_track(Request $request)
{
    $user = Auth::user();

    $validated = $request->validate([
        'project_title' => 'required|string',
        'project_type'  => 'required|string',
        'track_id'      => 'required|integer',
    ]);

    $isSubscriber = $user->is_subscriber == 1;

    if ($isSubscriber) {

        $subscription = OrdiioSubscription::where('customer_email', $user->email)->first();
        $planType = $subscription?->subscription_type ?? 'creator';
        $planType = strtolower($planType);

        do {
            $licenseId = 'ORDIIO' . strtoupper(Str::random(10));
        } while (ordiio_license_purchases::where('ordiio_license_id', $licenseId)->exists());

        $license = ordiio_license_purchases::create([
            'customer_id'       => $user->id,
            'track_id'          => $validated['track_id'],
            'project_title'     => $validated['project_title'],
            'project_type'      => $validated['project_type'],
            'status'            => 'manual',
            'payment_reference' => $licenseId,
            'ordiio_license_id' => $licenseId,
        ]);

        Ordiio_usage_events::create([
            'track_id'   => $validated['track_id'],
            'user_id'    => $user->id,
            'event_type' => 'download',
            'plan_type'  => $planType,
            'project_id' => $license->id,
        ]);

        return response()->json([
            'status'  => 200,
            'message' => 'Track download allowed. License generated for subscriber.'
        ]);
    }

    $license = ordiio_license_purchases::where([
        'customer_id' => $user->id,
        'track_id'    => $validated['track_id'],
        'status'      => 'paid',
    ])
    ->whereNotNull('stripe_session_id')
    ->first();

    if (!$license) {
        return response()->json([
            'status'  => 403,
            'message' => 'You must purchase a license to download this track.'
        ]);
    }

    $planType = $license->licenseCategory?->category_key ?? 'license';
    $planType = strtolower($planType);

    Ordiio_usage_events::create([
        'track_id'   => $validated['track_id'],
        'user_id'    => $user->id,
        'event_type' => 'download',
        'plan_type'  => $planType,
        'project_id' => $license->id,
    ]);

    return response()->json([
        'status'  => 200,
        'message' => 'Track download allowed.'
    ]);
}



public function sonicSearch(Request $request, SonicSearchService $sonicSearch)
    {
        $trackId = $request->input('track_search');
        $searchId = $request->input('search_id');
        $results = $sonicSearch->search($trackId, $searchId);
        return response()->json($results);
    }

public function get_playlists_album_track(Request $request)
    {
    $apiKey  = env('SOURCEAUDIO_API_KEY');
    $finalUrl = "https://ordiio.sourceaudio.com/api/playlists/getPublished";
    $process = Http::withHeaders([
        'Authorization' => "Bearer {$apiKey}",
    ])->post($finalUrl);
    $playlists = $process->json();
    $playlist = collect($playlists)->firstWhere('id', 1885697);
    
    $finalUrl = "https://ordiio.sourceaudio.com/api/playlists/getById";

    $process1 = Http::asForm()->withHeaders([
        'Authorization' => "Bearer {$apiKey}",
    ])->post($finalUrl, [
        'playlist_id' => $playlist['id'],
    ]);

    $playlists1 = $process1->json();
    
    $albumId = $request->album_id;
    $tracks = array_filter($playlists1['tracks'], function ($track) use ($albumId) {
            return $track['Album ID'] == $albumId;
    });

        $tracks = array_values($tracks);
    return response()->json(['status'=> 200, 'message'=> 'Album Track fetched successfully','tracks' => $tracks]);
    }
    


}

