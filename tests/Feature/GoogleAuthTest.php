<?php

namespace Tests\Feature;

use App\Models\OrdiioUser;
use App\Services\GoogleIdTokenVerifierService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Tests for the Google OAuth sign-in flow (GoogleAuthController).
 *
 * NOTE: This class deliberately does NOT use the RefreshDatabase trait.
 * A pre-existing migration in database/migrations/2025_07_12_061606_space_iq.php
 * uses the legacy `class space_iq extends Migration` named-class syntax,
 * which PHP fatal-errors ("Cannot redeclare class space_iq") when PHPUnit
 * re-includes the file across multiple tests. See docs/CODEBASE_AUDIT.md
 * §4 (snake_case naming drift). Until that migration is converted to the
 * modern anonymous-class form, no DB-using test can use RefreshDatabase.
 *
 * As a workaround, this class manually creates the minimal schema (just
 * `ordiio_users` and `personal_access_tokens`) in setUp() against the
 * in-memory SQLite configured in phpunit.xml.
 */
class GoogleAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Override config so the suite never reaches Google with real (or empty) creds.
        Config::set('services.google.client_id', 'test-client-id.apps.googleusercontent.com');
        Config::set('services.google.client_secret', 'test-client-secret');
        Config::set('services.google.redirect_uri', 'https://api.example.test/api/google/callback');
        Config::set('services.google.frontend_callback', 'https://app.example.test/auth/callback/google');

        // Build only the tables this class touches — skipping the broken migration runner.
        Schema::create('ordiio_users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('tokenable_type');
            $table->unsignedBigInteger('tokenable_id');
            $table->index(['tokenable_type', 'tokenable_id']);
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('ordiio_users');
        parent::tearDown();
    }

    public function test_google_login_returns_authorization_url(): void
    {
        $response = $this->getJson('/api/google/login');

        $response->assertOk();
        $response->assertJsonStructure(['url']);

        $url = $response->json('url');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
        $this->assertStringContainsString('client_id=test-client-id', $url);
        $this->assertStringContainsString('response_type=code', $url);
        $this->assertStringContainsString('scope=openid+email+profile', $url);
        $this->assertStringContainsString('state=', $url);
    }

    public function test_google_callback_rejects_missing_state(): void
    {
        $response = $this->get('/api/google/callback?code=fake-code');

        $response->assertRedirect();
        $this->assertStringContainsString('error=invalid_state', $response->headers->get('Location'));
    }

    public function test_google_callback_rejects_garbage_state(): void
    {
        $response = $this->get('/api/google/callback?code=fake-code&state=this-is-not-encrypted');

        $response->assertRedirect();
        $this->assertStringContainsString('error=invalid_state', $response->headers->get('Location'));
    }

    public function test_google_callback_rejects_expired_state(): void
    {
        $expiredState = encrypt(Str::random(40) . '|' . (time() - 100));

        $response = $this->get('/api/google/callback?code=fake-code&state=' . urlencode($expiredState));

        $response->assertRedirect();
        $this->assertStringContainsString('error=invalid_state', $response->headers->get('Location'));
    }

    public function test_google_callback_forwards_user_cancellation(): void
    {
        $response = $this->get('/api/google/callback?error=access_denied&state=' . urlencode($this->validState()));

        $response->assertRedirect();
        $this->assertStringContainsString('error=access_denied', $response->headers->get('Location'));
    }

    public function test_google_callback_creates_new_ordiio_user(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['id_token' => 'fake-id-token'], 200),
        ]);

        $this->mock(GoogleIdTokenVerifierService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->with('fake-id-token')
                ->andReturn([
                    'email'          => 'newuser@example.com',
                    'email_verified' => true,
                    'given_name'     => 'New',
                    'family_name'    => 'User',
                    'sub'            => 'google-uid-123',
                ]);
        });

        $this->assertDatabaseMissing('ordiio_users', ['email' => 'newuser@example.com']);

        $response = $this->get('/api/google/callback?code=fake-code&state=' . urlencode($this->validState()));

        $this->assertDatabaseHas('ordiio_users', [
            'email'      => 'newuser@example.com',
            'first_name' => 'New',
            'last_name'  => 'User',
        ]);

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringContainsString('app.example.test/auth/callback/google', $location);
        $this->assertStringContainsString('token=', $location);
        $this->assertStringNotContainsString('error=', $location);
    }

    public function test_google_callback_finds_existing_ordiio_user_no_duplicate(): void
    {
        $existing = OrdiioUser::create([
            'first_name' => 'Existing',
            'last_name'  => 'User',
            'email'      => 'existing@example.com',
            'password'   => Hash::make('whatever'),
        ]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['id_token' => 'fake-id-token'], 200),
        ]);

        $this->mock(GoogleIdTokenVerifierService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->andReturn([
                    'email'          => 'existing@example.com',
                    'email_verified' => true,
                    'given_name'     => 'Existing',
                    'family_name'    => 'User',
                ]);
        });

        $response = $this->get('/api/google/callback?code=fake-code&state=' . urlencode($this->validState()));

        $this->assertEquals(
            1,
            OrdiioUser::where('email', 'existing@example.com')->count(),
            'firstOrCreate must not duplicate an existing user'
        );
        $this->assertEquals(
            $existing->id,
            OrdiioUser::where('email', 'existing@example.com')->first()->id,
            'The same OrdiioUser row should be returned'
        );

        $response->assertRedirect();
        $this->assertStringContainsString('token=', $response->headers->get('Location'));
    }

    public function test_google_callback_rejects_unverified_email(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['id_token' => 'fake-id-token'], 200),
        ]);

        $this->mock(GoogleIdTokenVerifierService::class, function ($mock) {
            $mock->shouldReceive('verify')
                ->once()
                ->andReturn([
                    'email'          => 'unverified@example.com',
                    'email_verified' => false,
                ]);
        });

        $response = $this->get('/api/google/callback?code=fake-code&state=' . urlencode($this->validState()));

        $this->assertDatabaseMissing('ordiio_users', ['email' => 'unverified@example.com']);

        $response->assertRedirect();
        $this->assertStringContainsString('error=email_not_verified', $response->headers->get('Location'));
    }

    public function test_google_callback_rejects_invalid_id_token(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['id_token' => 'fake-id-token'], 200),
        ]);

        $this->mock(GoogleIdTokenVerifierService::class, function ($mock) {
            $mock->shouldReceive('verify')->once()->andReturn(null);
        });

        $response = $this->get('/api/google/callback?code=fake-code&state=' . urlencode($this->validState()));

        $response->assertRedirect();
        $this->assertStringContainsString('error=invalid_id_token', $response->headers->get('Location'));
    }

    public function test_google_callback_handles_token_endpoint_failure(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400),
        ]);

        $response = $this->get('/api/google/callback?code=fake-code&state=' . urlencode($this->validState()));

        $response->assertRedirect();
        $this->assertStringContainsString('error=token_exchange_failed', $response->headers->get('Location'));
    }

    /**
     * Build a fresh, valid state token (10-min expiry) for callback tests.
     */
    private function validState(): string
    {
        return encrypt(Str::random(40) . '|' . (time() + 600));
    }
}
