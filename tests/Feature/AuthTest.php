<?php

namespace Tests\Feature;

use App\Models\LoginToken;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthTest extends TestCase
{
    private function token(string $email, string $plain = 'abc', string $code = '123456'): void
    {
        LoginToken::create(['email' => $email, 'token_hash' => hash('sha256', $plain), 'code_hash' => hash('sha256', $code), 'expires_at' => now()->addMinutes(5)]);
    }

    public function test_magic_link_logs_in_only_after_confirmation_and_creates_no_accounts(): void
    {
        Mail::fake();
        $this->post('/login', ['email' => 'fremd@example.test'])->assertRedirect('/login/code');
        $this->assertDatabaseCount('login_tokens', 0);
        $user = $this->user(['email' => 'neu@example.test']);
        $this->post('/login', ['email' => 'neu@example.test']);
        $this->assertDatabaseHas('login_tokens', ['email' => 'neu@example.test']);
        LoginToken::query()->delete();
        $this->token('neu@example.test');
        $this->get('/login/link/abc')->assertOk();
        $this->assertGuest();
        $this->post('/login/link/abc')->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_code_login_locks_after_five_attempts(): void
    {
        $this->token('a@example.test');
        for ($i = 0; $i < 5; $i++) {
            $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class)->post('/login/code', ['email' => 'a@example.test', 'code' => '000000']);
        }
        $this->post('/login/code', ['email' => 'a@example.test', 'code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_password_login(): void
    {
        $user = $this->user(['password' => 'sehr-geheim-123']);
        $this->post('/login/password', ['email' => $user->email, 'password' => 'falsch'])->assertSessionHasErrors('password');
        $this->post('/login/password', ['email' => $user->email, 'password' => 'sehr-geheim-123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    private function oidc(array $claims = [], bool $verified = true): void
    {
        Settings::set('oidc.enabled', '1');
        Settings::set('oidc.issuer', 'https://auth.example.test');
        Settings::set('oidc.client_id', 'vf');
        Settings::set('oidc.client_secret', 's');
        Cache::flush();
        $claims += ['iss' => 'https://auth.example.test', 'aud' => 'vf', 'exp' => time() + 60, 'nonce' => 'n1', 'sub' => 'u1'];
        Http::fake([
            '*/.well-known/openid-configuration' => Http::response(['issuer' => 'https://auth.example.test', 'authorization_endpoint' => 'https://auth.example.test/a', 'token_endpoint' => 'https://auth.example.test/t', 'userinfo_endpoint' => 'https://auth.example.test/u']),
            'https://auth.example.test/t' => Http::response(['access_token' => 'x', 'id_token' => 'h.'.rtrim(strtr(base64_encode(json_encode($claims)), '+/', '-_'), '=').'.s']),
            'https://auth.example.test/u' => Http::response(['sub' => 'u1', 'email' => 'sso@example.test', 'email_verified' => $verified, 'name' => 'SSO Person']),
        ]);
    }

    public function test_oidc_login_needs_an_existing_account(): void
    {
        $this->oidc();
        $this->withSession(['oidc' => ['state' => 's1', 'nonce' => 'n1', 'verifier' => 'v']])->get('/auth/oidc/callback?code=c&state=s1')->assertRedirect('/login');
        $this->assertDatabaseCount('users', 0);
        $this->user(['email' => 'sso@example.test']);
        $this->withSession(['oidc' => ['state' => 's1', 'nonce' => 'n1', 'verifier' => 'v']])->get('/auth/oidc/callback?code=c&state=s1')->assertRedirect('/');
        $this->assertSame('sso@example.test', auth()->user()->email);
    }

    public function test_oidc_rejects_wrong_state_nonce_and_unverified_mail(): void
    {
        $this->oidc();
        $this->withSession(['oidc' => ['state' => 's1', 'nonce' => 'n1', 'verifier' => 'v']])->get('/auth/oidc/callback?code=c&state=bad')->assertRedirect('/login');
        $this->withSession(['oidc' => ['state' => 's1', 'nonce' => 'other', 'verifier' => 'v']])->get('/auth/oidc/callback?code=c&state=s1')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_oidc_does_not_link_unverified_mail(): void
    {
        $this->user(['email' => 'sso@example.test']);
        $this->oidc([], false);
        $this->withSession(['oidc' => ['state' => 's1', 'nonce' => 'n1', 'verifier' => 'v']])->get('/auth/oidc/callback?code=c&state=s1')->assertRedirect('/login');
        $this->assertGuest();
    }
}
