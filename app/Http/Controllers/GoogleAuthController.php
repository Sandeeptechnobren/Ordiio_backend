<?php

namespace App\Http\Controllers;

use App\Models\OrdiioUser;
use App\Services\GoogleIdTokenVerifierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Google OAuth 2.0 sign-in for Ordiio music platform users.
 *
 * Flow:
 *   1. Frontend XHRs GET /api/google/login → returns {url} (Google's auth URL with encrypted state)
 *   2. Frontend redirects browser to that url
 *   3. Google redirects browser back to GET /api/google/callback with ?code=...&state=...
 *   4. Controller validates state, exchanges code for ID token, verifies it,
 *      finds-or-creates an OrdiioUser, issues a Sanctum token, and 302s to
 *      the frontend callback with ?token=<sanctum>.
 *
 * State is an encrypted "nonce|expires_at" string, NOT a session value.
 * This works without API session middleware and is robust across the cross-site
 * redirect from accounts.google.com → api.joincroose.com.
 */
class GoogleAuthController extends Controller
{
    public function __construct(
        private GoogleIdTokenVerifierService $idTokenVerifier
    ) {}

    /**
     * GET /api/google/login
     * Returns JSON {url} for the frontend to redirect into.
     */
    public function redirectToGoogle()
    {
        $state = encrypt(Str::random(40) . '|' . (time() + 600));

        $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id'     => config('services.google.client_id'),
            'redirect_uri'  => config('services.google.redirect_uri'),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'access_type'   => 'online',
            'prompt'        => 'select_account',
        ]);

        return response()->json(['url' => $url]);
    }

    /**
     * GET /api/google/callback
     * Receives Google's redirect, completes the OAuth dance, and 302s to the frontend.
     */
    public function handleGoogleCallback(Request $request)
    {
        $frontendCallback = config('services.google.frontend_callback');

        // 1. Validate state (encrypted, time-bound — no session needed).
        if (! $request->state) {
            return $this->failTo($frontendCallback, 'invalid_state');
        }
        try {
            $decoded = decrypt($request->state);
            $parts = explode('|', $decoded, 2);
            if (count($parts) !== 2 || (int) $parts[1] < time()) {
                return $this->failTo($frontendCallback, 'invalid_state');
            }
        } catch (\Throwable $e) {
            return $this->failTo($frontendCallback, 'invalid_state');
        }

        // 2. Forward Google-side errors (e.g. user cancelled at the consent screen).
        if ($request->error) {
            return $this->failTo($frontendCallback, $request->error);
        }

        // 3. Code is required for the token exchange.
        if (! $request->code) {
            return $this->failTo($frontendCallback, 'missing_code');
        }

        // 4. Exchange the authorization code for an ID token at Google's token endpoint.
        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code'          => $request->code,
            'client_id'     => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri'  => config('services.google.redirect_uri'),
            'grant_type'    => 'authorization_code',
        ]);

        if ($tokenResponse->failed()) {
            Log::warning('Google token exchange failed', [
                'status' => $tokenResponse->status(),
                'body'   => $tokenResponse->body(),
            ]);
            return $this->failTo($frontendCallback, 'token_exchange_failed');
        }

        $idToken = $tokenResponse->json('id_token');
        if (! $idToken) {
            return $this->failTo($frontendCallback, 'missing_id_token');
        }

        // 5. Verify the ID token signature and audience using Google's public keys.
        $payload = $this->idTokenVerifier->verify($idToken);
        if (! $payload) {
            return $this->failTo($frontendCallback, 'invalid_id_token');
        }
        if (empty($payload['email_verified'])) {
            return $this->failTo($frontendCallback, 'email_not_verified');
        }

        // 6. Find-or-create the OrdiioUser by email.
        // Note: only fields we know exist in every environment (per the canonical
        // ordiio_users migration) are passed. Existing users keep their type/status/etc.
        $user = OrdiioUser::firstOrCreate(
            ['email' => $payload['email']],
            [
                'first_name'        => $payload['given_name'] ?? '',
                'last_name'         => $payload['family_name'] ?? '',
                'password'          => Hash::make(Str::random(40)),
                'email_verified_at' => now(),
            ]
        );

        // 7. Issue a Sanctum personal access token and redirect to the frontend.
        $token = $user->createToken('google-oauth')->plainTextToken;

        return redirect($frontendCallback . '?token=' . urlencode($token));
    }

    /**
     * Build a 302 redirect back to the frontend with an error code in the query string.
     */
    private function failTo(string $frontendCallback, string $errorCode)
    {
        return redirect($frontendCallback . '?error=' . urlencode($errorCode));
    }
}
