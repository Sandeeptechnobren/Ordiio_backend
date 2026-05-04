<?php

namespace App\Services;

use Google_Client;

/**
 * Thin wrapper around Google_Client::verifyIdToken so that
 * the GoogleAuthController controller can be unit-tested without
 * hitting Google's public-key endpoint.
 */
class GoogleIdTokenVerifierService
{
    /**
     * Verify the signature and audience of a Google ID token.
     *
     * Returns the decoded payload (array with 'email', 'email_verified',
     * 'given_name', 'family_name', 'sub', etc.) on success, or null
     * on any failure (bad signature, wrong audience, expired token).
     */
    public function verify(string $idToken): ?array
    {
        $client = new Google_Client([
            'client_id' => config('services.google.client_id'),
        ]);

        $payload = $client->verifyIdToken($idToken);

        // Google_Client returns false on failure; normalise to null.
        return $payload ?: null;
    }
}
