<?php

namespace Tests\Feature;

use App\Models\WebhookDelivery;
use App\Services\Maintenance;
use App\Services\Webhooks;
use App\Support\SafeUrl;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class IntegrationTest extends TestCase
{
    private function hook($project)
    {
        return $project->webhooks()->create(['url' => 'https://93.184.215.14/hook', 'secret' => 'sec', 'events' => Webhooks::EVENTS]);
    }

    public function test_webhook_is_signed_and_contains_no_personal_or_internal_data(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $p = $this->project();
        $this->hook($p);
        $author = $this->user();
        $this->feedback($p, $author);
        Http::assertSent(function ($request) use ($author) {
            $this->assertSame(Webhooks::signature($request->body(), 'sec', (int) $request->header('X-VF-Timestamp')[0]), $request->header('X-VF-Signature')[0]);
            $this->assertStringNotContainsString($author->email, $request->body());
            $this->assertStringNotContainsString('priority', $request->body());

            return true;
        });
        $this->assertSame('ok', WebhookDelivery::first()->status);
    }

    public function test_webhook_retries_then_fails(): void
    {
        Http::fake(['*' => Http::response('nein', 500)]);
        $p = $this->project();
        $this->hook($p);
        $this->feedback($p);
        $first = WebhookDelivery::where('event', 'feedback.created')->first();
        $this->assertSame(['pending', 1], [$first->status, $first->attempts]);
        for ($i = 0; $i < 6; $i++) {
            $this->travel(3)->hours();
            Maintenance::tick();
        }
        $first->refresh();
        $this->assertSame(['failed', Webhooks::MAX_ATTEMPTS, 500], [$first->status, $first->attempts, $first->response_code]);
    }

    public function test_internal_comments_and_unapproved_feedback_send_no_webhooks(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $p = $this->project('public', ['moderate_feedback' => true]);
        $admin = $this->member($p);
        $f = $this->feedback($p);
        $this->hook($p);
        $this->feedback($p);
        \App\Services\Comments::create($f, $admin, 'intern', null, true);
        Http::assertNothingSent();
    }

    public function test_private_addresses_are_blocked(): void
    {
        foreach (['http://127.0.0.1/x', 'http://10.0.0.5', 'http://169.254.169.254/latest', 'http://[::1]/', 'ftp://example.com', 'http://user:pw@93.184.215.14'] as $url) {
            $this->assertNull(SafeUrl::resolve($url), $url);
        }
        $this->assertNotNull(SafeUrl::resolve('https://93.184.215.14/a'));
        $p = $this->project();
        $this->actingAs($this->member($p))->post("/admin/p/{$p->slug}/webhooks", ['url' => 'http://127.0.0.1/', 'events' => ['feedback.created']])->assertSessionHasErrors('url');
    }

    public function test_api_auth_read_write_and_isolation(): void
    {
        $p = $this->project('private');
        $admin = $this->member($p);
        $this->actingAs($admin)->post("/admin/p/{$p->slug}/tokens", ['name' => 'ci', 'can_write' => 1])->assertSessionHas('secret');
        $write = session('secret');
        $this->post("/admin/p/{$p->slug}/tokens", ['name' => 'ro']);
        $read = session('secret');
        auth()->logout();
        $base = "/api/v1/projects/{$p->slug}";
        $this->getJson("$base/feedback")->assertUnauthorized();
        $this->withToken($read)->postJson("$base/feedback", ['title' => 'Per API', 'body' => 'Inhalt aus der API'])->assertForbidden();
        $this->withToken($write)->postJson("$base/feedback", ['title' => 'Per API', 'body' => 'Inhalt aus der API'])->assertCreated()->assertJsonPath('data.id', 1);
        $this->withToken($read)->getJson("$base/feedback")->assertOk()->assertJsonPath('meta.total', 1);
        $this->withToken($write)->postJson("$base/feedback/1/comments", ['body' => 'Hallo'])->assertCreated();
        $this->withToken($write)->postJson("$base/feedback/1/vote", ['voter' => 'kunde-1'])->assertJsonPath('votes', 2);
        foreach (['', '/1'] as $s) {
            $this->withToken($read)->getJson("$base/feedback$s")->assertOk();
        }
        foreach (['roadmap', 'changelog', 'meta'] as $r) {
            $this->withToken($read)->getJson("$base/$r")->assertOk();
        }
        // Token eines Projekts gilt nirgends sonst.
        $other = $this->project('private');
        $this->withToken($write)->getJson("/api/v1/projects/{$other->slug}/feedback")->assertUnauthorized();
        // Entzogene Mitgliedschaft sperrt den Token.
        $p->members()->delete();
        $this->withToken($write)->getJson("$base/feedback")->assertUnauthorized();
    }

    public function test_public_api_cors_allowlist(): void
    {
        $p = $this->project('public', ['allowed_domains' => ['shop.example.com']]);
        $this->feedback($p);
        $url = "/api/public/{$p->slug}/feedback";
        $this->get($url, ['Origin' => 'https://shop.example.com'])->assertOk()->assertHeader('Access-Control-Allow-Origin', 'https://shop.example.com');
        $this->get($url, ['Origin' => 'https://evil.example'])->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_embed_frame_ancestors_follow_allowlist(): void
    {
        $p = $this->project('public', ['allowed_domains' => ['shop.example.com']]);
        foreach (['feedback', 'roadmap', 'changelog'] as $view) {
            $r = $this->get("/embed/{$p->slug}/{$view}")->assertOk()->assertHeaderMissing('X-Frame-Options');
            $this->assertStringContainsString("frame-ancestors 'self' https://shop.example.com", $r->headers->get('Content-Security-Policy'));
        }
        $this->get("/p/{$p->slug}")->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString("frame-ancestors 'none'", $this->get("/p/{$p->slug}")->headers->get('Content-Security-Policy'));
    }

    public function test_widget_login_submit_and_vote_without_cookies(): void
    {
        Mail::fake();
        $p = $this->project();
        $other = $this->project();
        $f = $this->feedback($p);
        auth()->logout();
        $api = "/embed/{$p->slug}/api";
        $this->getJson("$api/items")->assertOk()->assertJsonPath('items.0.title', $f->title);
        $this->getJson("$api/items/{$f->number}")->assertOk()->assertJsonStructure(['html', 'thread']);
        $this->postJson("$api/items/{$f->number}/vote")->assertUnauthorized();
        $this->post("$api/items/{$f->number}/vote")->assertStatus(415);
        $this->postJson("$api/login", ['email' => 'w@example.test'])->assertOk();
        \App\Models\LoginToken::query()->update(['code_hash' => hash('sha256', '654321')]);
        $token = $this->postJson("$api/verify", ['email' => 'w@example.test', 'code' => '654321'])->assertOk()->json('token');
        $this->withToken($token)->postJson("$api/items/{$f->number}/vote")->assertJson(['voted' => true, 'count' => 2]);
        $this->withToken($token)->postJson("$api/items", ['title' => 'Aus dem Widget', 'body' => 'Text aus dem Widget.', 'type' => 'bug', 'board_id' => $p->boards()->first()->id])->assertCreated();
        // Der Token gilt nur für sein Projekt.
        $this->withToken($token)->getJson("/embed/{$other->slug}/api/items")->assertUnauthorized();
        $this->withToken('kaputt')->getJson("$api/items")->assertUnauthorized();
    }

    public function test_github_hook_requires_signature_and_syncs_status(): void
    {
        $p = $this->project();
        $done = $p->statuses()->where('is_done', true)->value('id');
        $p->integrations()->create(['type' => 'github', 'config' => ['repo' => 'a/b', 'token' => 't', 'webhook_secret' => 'w', 'closed_status_id' => $done]]);
        $f = $this->feedback($p);
        $f->update(['github_url' => 'https://github.com/a/b/issues/1']);
        $body = json_encode(['action' => 'closed', 'repository' => ['full_name' => 'a/b'], 'issue' => ['html_url' => $f->github_url, 'state_reason' => 'completed']]);
        $send = fn (string $sig) => $this->call('POST', "/hooks/github/{$p->slug}", [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_GITHUB_EVENT' => 'issues', 'HTTP_X_HUB_SIGNATURE_256' => $sig], $body);
        $send('sha256=falsch')->assertNotFound();
        $send('sha256='.hash_hmac('sha256', $body, 'w'))->assertNoContent();
        $this->assertSame($done, $f->fresh()->status_id);
    }

    public function test_github_issue_creation_and_release_import(): void
    {
        Http::fake(['api.github.com/repos/a/b/issues' => Http::response(['html_url' => 'https://github.com/a/b/issues/7']),
            'api.github.com/repos/a/b/releases*' => Http::response([['tag_name' => 'v1.0.0', 'name' => 'Erste', 'body' => 'Neu']])]);
        $p = $this->project();
        $p->integrations()->create(['type' => 'github', 'config' => ['repo' => 'a/b', 'token' => 't', 'webhook_secret' => 'w']]);
        $f = $this->feedback($p);
        $this->actingAs($this->member($p))->post("/admin/p/{$p->slug}/feedback/{$f->number}/github")->assertSessionHasNoErrors();
        $this->assertSame('https://github.com/a/b/issues/7', $f->fresh()->github_url);
        $this->post("/admin/p/{$p->slug}/changelog/import");
        $this->post("/admin/p/{$p->slug}/changelog/import");
        $this->assertSame(1, $p->changelogEntries()->where('status', 'draft')->count());
    }

    public function test_cron_url_needs_token(): void
    {
        \App\Support\Settings::set('cron.token', 'geheim');
        $this->get('/cron/falsch')->assertNotFound();
        $this->get('/cron/geheim')->assertOk();
    }
}
