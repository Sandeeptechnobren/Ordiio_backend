<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Models\OrdiioUser;
use WorkOS\SSO;
use WorkOS\WorkOS;

class WorkOSController extends Controller
{
    public function __construct()
    {
        WorkOS::setApiKey(env('WORKOS_API_KEY'));
    }

    public function getAuthorizationUrl()
    {
        // $state = Str::random(40);
        $state = encrypt(Str::random(40));
        session(['workos_state' => $state]);

        $authorizationUrl = (new SSO())->getAuthorizationUrl(
            null,
            env('WORKOS_REDIRECT_URL'),
            $state,
            null,
            null,
            env('WORKOS_ORGANISATIONID')
        );

        return response()->json([
            'url' => $authorizationUrl
        ]);
    }

    // public function handleCallback(Request $request)
    // {
    //     try {
    //         if (!$request->code || !$request->state) {
    //             return redirect('https://app.ordiio.com/signin?error=missing_params');
    //         }

    //         // if ($request->state !== session('workos_state')) {
    //         //     return redirect('https://app.ordiio.com/signin?error=invalid_state');
    //         // }
    //         try {
    //                 decrypt($request->state);
    //             } catch (\Exception $e) {
    //                 return redirect('https://app.ordiio.com/signin?error=invalid_state');
    //             }

    //         $profileAndToken = (new SSO())->getProfileAndToken(
    //             $request->code,
    //             env('WORKOS_REDIRECT_URL')
    //         );

    //         $profile = $profileAndToken->profile;

    //         $user = OrdiioUser::updateOrCreate(
    //             ['email' => $profile->email],
    //             [
    //                 'name' => trim($profile->firstName . ' ' . $profile->lastName),
    //                 'workos_id' => $profile->id,
    //                 'is_subscriber'=> 1,
    //                 'password' => Hash::make(Str::random(32)),
    //                 'company_type'=>'Enterprise',
    //                 'type' => 'user'
    //             ]
    //         );

    //         $token = $user->createToken('sso')->plainTextToken;

    //         return redirect()->away(
    //             'https://app.ordiio.com/sso/callback?token=' . urlencode($token)
    //         );
    //     } catch (\Throwable $e) {
    //         \Log::error('WorkOS SSO Error', [
    //             'message' => $e->getMessage()
    //         ]);

    //         return redirect('https://app.ordiio.com/signin?error=sso_failed');
    //     }
    // }
    public function handleCallback(Request $request)
{
    try {
        if (!$request->code || !$request->state) {
            return redirect('https://app.ordiio.com/signin?error=missing_params');
        }

        try {
            decrypt($request->state);
        } catch (\Exception $e) {
            return redirect('https://app.ordiio.com/signin?error=invalid_state');
        }

        $profileAndToken = (new SSO())->getProfileAndToken(
            $request->code,
            env('WORKOS_REDIRECT_URL')
        );

        $profile = $profileAndToken->profile;

        $user = OrdiioUser::updateOrCreate(
            ['email' => $profile->email],
            [
                'name'            => trim($profile->firstName . ' ' . $profile->lastName),
                'workos_id'       => $profile->id,
                'is_subscriber'   => 1,
                'company_type'    => 'Enterprise',
                'type'            => 'user',
                'password'        => Hash::make(Str::random(32)),
            ]
        );

        $token = $user->createToken('auth_token')->plainTextToken;

        $userPayload = [
            'id'             => $user->id,
            'name'           => $user->name,
            'email'          => $user->email,
            'type'           => $user->type,
            'company_type'   => $user->company_type,
            'is_subscriber'  => $user->is_subscriber,
            'created_at'     => $user->created_at,
            'updated_at'     => $user->updated_at,
        ];

        return redirect()->away(
            'https://app.ordiio.com/sso/callback?' . http_build_query([
                'token' => $token,
                'user'  => base64_encode(json_encode($userPayload)),
            ])
        );

    } catch (\Throwable $e) {
        \Log::error('WorkOS SSO Error', [
            'message' => $e->getMessage(),
        ]);

        return redirect('https://app.ordiio.com/signin?error=sso_failed');
    }
}

}
