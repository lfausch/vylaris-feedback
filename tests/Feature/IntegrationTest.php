<?php

namespace Tests\Feature;

use App\Models\WebhookDelivery;
use App\Services\Maintenance;
use App\Services\Surveys;
use App\Services\Webhooks;
use App\Support\SafeUrl;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class IntegrationTest extends TestCase
{
    private function setUpSurvey(bool $anonymous = false): array
    {
        $p = $this->project();
        $s = Surveys::create($p->id, 'Zufriedenheit', true);
        $s->update(['status' => 'active', 'anonymous' => $anonymous, 'public_link' => true]);
        $p->webhooks()->create(['url' => 'https://93.184.215.14/hook', 'secret' => 'sec', 'events' => Webhooks::EVENTS]);

        return [$p, $s->fresh(['questions', 'project.organization'])];
    }

    private function answer($survey, int $stars = 4, $invitation = null): void
    {
        $id = fn (string $type) => 'q'.$survey->questions->firstWhere('type', $type)->id;
        Surveys::respond($survey, [$id('stars') => $stars, $id('yesno') => 'yes'], $invitation);
    }

    private function token($project, bool $write = false): string
    {
        $this->actingAs($this->member($project))->post("/admin/p/{$project->slug}/tokens", ['name' => 't', 'can_write' => $write])->assertSessionHas('secret');
        $plain = session('secret');
        auth()->logout();

        return $plain;
    }

    public function test_webhook_is_signed_and_anonymous_answers_carry_no_person(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        Mail::shouldReceive('raw');
        [, $s] = $this->setUpSurvey(true);
        $this->answer($s, 4, Surveys::invite($s, 'geheim@example.test', 'Geheim'));
        Http::assertSent(function ($request) {
            $this->assertSame(Webhooks::signature($request->body(), 'sec', (int) $request->header('X-VF-Timestamp')[0]), $request->header('X-VF-Signature')[0]);
            $this->assertStringNotContainsString('geheim', strtolower($request->body()));
            $this->assertSame('survey.response', $request['event']);

            return true;
        });
        $this->assertSame('ok', WebhookDelivery::first()->status);
    }

    public function test_webhook_retries_then_fails(): void
    {
        Http::fake(['*' => Http::response('nein', 500)]);
        [, $s] = $this->setUpSurvey();
        $this->answer($s);
        for ($i = 0; $i < 6; $i++) {
            $this->travel(3)->hours();
            Maintenance::tick();
        }
        $delivery = WebhookDelivery::first();
        $this->assertSame(['failed', Webhooks::MAX_ATTEMPTS, 500], [$delivery->status, $delivery->attempts, $delivery->response_code]);
    }

    public function test_api_delivers_results_and_stays_inside_the_project(): void
    {
        Http::fake();
        Mail::shouldReceive('raw');
        [$p, $s] = $this->setUpSurvey();
        $this->answer($s, 2, Surveys::invite($s, 'a@example.test', 'Anna', 'T-7'));
        $this->answer($s, 4);
        $token = $this->token($p);
        $base = "/api/v1/projects/{$p->slug}/surveys";
        $this->getJson($base)->assertUnauthorized();
        $this->withToken($token)->getJson($base)->assertOk()->assertJsonPath('data.0.responses', 2);
        $this->withToken($token)->getJson("$base/{$s->id}")->assertOk()->assertJsonCount(6, 'data.questions');
        $this->withToken($token)->getJson("$base/{$s->id}/results")->assertOk()->assertJsonPath('data.questions.0.average', 3)->assertJsonPath('data.poor_ratings', 1);
        $this->withToken($token)->getJson("$base/{$s->id}/responses?reference=T-7")->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.contact.email', 'a@example.test');
        // Empfängerliste nur mit Verwaltungsrecht des Token-Inhabers; der Inhaber ist hier Administrator.
        $this->withToken($token)->getJson("$base/{$s->id}/invitations?reference=T-7")->assertOk()->assertJsonPath('data.0.answered', true);

        [$other, $foreign] = $this->setUpSurvey();
        $this->withToken($token)->getJson("$base/{$foreign->id}/results")->assertNotFound();
        $this->withToken($token)->getJson("/api/v1/projects/{$other->slug}/surveys")->assertUnauthorized();
        $p->members()->update(['role' => 'viewer']);
        $this->withToken($token)->getJson("$base/{$s->id}/invitations")->assertForbidden();
        $p->members()->delete();
        $this->withToken($token)->getJson($base)->assertUnauthorized();
    }

    public function test_private_addresses_are_blocked(): void
    {
        foreach (['http://127.0.0.1/x', 'http://10.0.0.5', 'http://169.254.169.254/latest', 'http://[::1]/', 'ftp://example.com', 'http://user:pw@93.184.215.14'] as $url) {
            $this->assertNull(SafeUrl::resolve($url), $url);
        }
        $p = $this->project();
        $this->actingAs($this->member($p))->post("/admin/p/{$p->slug}/webhooks", ['url' => 'http://127.0.0.1/', 'events' => ['survey.response']])->assertSessionHasErrors('url');
    }

    public function test_pages_cannot_be_framed_and_cron_needs_token(): void
    {
        [, $s] = $this->setUpSurvey();
        $this->get("/s/{$s->token}")->assertHeader('X-Frame-Options', 'DENY');
        \App\Support\Settings::set('cron.token', 'geheim');
        $this->get('/cron/falsch')->assertNotFound();
        $this->get('/cron/geheim')->assertOk();
    }
}
