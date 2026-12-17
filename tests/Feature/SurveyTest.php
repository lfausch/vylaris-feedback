<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Survey;
use App\Services\Spreadsheet;
use App\Services\Surveys;
use Tests\TestCase;

class SurveyTest extends TestCase
{
    private function survey(array $data = [], $project = null): Survey
    {
        $project ??= $this->project();
        $survey = Surveys::create($project->id, 'Zufriedenheit', true);
        $survey->update($data + ['status' => 'active']);

        return $survey->load('questions', 'project.organization');
    }

    /** @return \Symfony\Component\Mime\Email[] */
    private function sent(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()->map(fn ($m) => $m->getOriginalMessage())->all();
    }

    private function answers(Survey $s, int $stars = 5): array
    {
        $id = fn (string $type) => 'q'.$s->questions->firstWhere('type', $type)->id;

        return [$id('stars') => $stars, $id('textarea') => 'Schneller antworten', $id('yesno') => 'yes'];
    }

    public function test_admin_builds_a_survey_and_sees_every_page(): void
    {
        $p = $this->project();
        $this->actingAs($this->member($p, 'manager'));
        $this->post(route('admin.surveys.store', $p), ['title' => 'Kunden', 'template' => 1])->assertRedirect();
        $s = Survey::first();
        $first = $s->questions()->first();
        $this->post(route('admin.surveys.questions.store', [$p, $s->id]), ['type' => 'single'])->assertSessionHasNoErrors();
        $choice = $s->questions()->get()->last();
        $this->assertCount(2, $choice->options);
        $url = route('admin.surveys.questions.update', [$p, $s->id, $choice->id]);
        $this->putJson($url, ['type' => 'single', 'label' => 'Farbe', 'options' => ['Rot']])->assertStatus(422);
        $this->putJson($url, ['type' => 'single', 'label' => 'Farbe', 'options' => ['Rot', 'Blau', '']])->assertOk();
        $this->assertSame(['Rot', 'Blau'], $choice->fresh()->options);
        $this->post(route('admin.surveys.questions.duplicate', [$p, $s->id, $choice->id]))->assertRedirect();
        $this->assertSame(2, $s->questions()->where('label', 'Farbe')->count());
        $this->post(route('admin.surveys.questions.store', [$p, $s->id]), ['type' => 'text']);
        $new = $s->questions()->get()->last();
        $this->put(route('admin.surveys.questions.update', [$p, $s->id, $new->id]), ['type' => 'text', 'label' => 'Warum', 'condition_question_id' => $first->id, 'condition_op' => 'gte', 'condition_value' => '4'])->assertSessionHasNoErrors();
        $this->assertSame($first->id, $new->fresh()->condition_question_id);
        foreach (range(1, 12) as $i) {
            $this->post(route('admin.surveys.questions.move', [$p, $s->id, $new->id]), ['direction' => 'up']);
        }
        $this->assertNull($new->fresh()->condition_question_id, 'Bedingung auf eine spätere Frage muss entfallen.');
        $this->put(route('admin.surveys.update', [$p, $s->id]), ['public_link' => 1])->assertSessionHasNoErrors();
        $this->put(route('admin.surveys.update', [$p, $s->id]), ['title' => 'Kunden'])->assertSessionHasNoErrors();
        $this->assertTrue($s->fresh()->public_link, 'Teilformulare dürfen andere Einstellungen nicht zurücksetzen.');
        $this->post(route('admin.surveys.status', [$p, $s->id]), ['status' => 'active'])->assertSessionHasNoErrors();
        $this->get(route('admin.surveys.preview', [$p, $s->id]))->assertOk()->assertSee(__('Vorschau: Antworten werden nicht gespeichert.'));
        Surveys::respond($s->fresh()->load('questions', 'project.organization'), $this->answers($s->fresh()->load('questions')), null);
        foreach (['admin.surveys.edit', 'admin.surveys.invitations', 'admin.surveys.results'] as $route) {
            $this->get(route($route, [$p, $s->id]))->assertOk();
        }
        $this->get(route('admin.surveys', $p))->assertOk();
        $this->assertStringContainsString('zufrieden', $this->get(route('admin.surveys.export', [$p, $s->id, 'csv']))->assertOk()->getContent());
        $this->assertStringStartsWith('PK', $this->get(route('admin.surveys.export', [$p, $s->id, 'xlsx']))->assertOk()->getContent());
    }

    public function test_surveys_are_private_to_their_project_and_permission(): void
    {
        $s = $this->survey();
        $other = $this->project();
        $this->actingAs($this->member($other, 'admin'));
        $this->get(route('admin.surveys.results', [$other, $s->id]))->assertNotFound();
        $this->get(route('admin.surveys.results', [$s->project, $s->id]))->assertNotFound();
        $this->actingAs($this->member($s->project, 'viewer'));
        $this->get(route('admin.surveys', $s->project))->assertOk()->assertDontSee(__('Neue Umfrage'));
        $this->get(route('admin.surveys.results', [$s->project, $s->id]))->assertOk();
        $this->get(route('admin.surveys.edit', [$s->project, $s->id]))->assertForbidden();
        $this->post(route('admin.surveys.store', $s->project), ['title' => 'x'])->assertForbidden();
    }

    public function test_invitation_mail_answer_alert_and_single_use(): void
    {
        $s = $this->survey(['alert_email' => 'chef@example.test']);
        $s->project->organization->update(['survey_sender_name' => 'Firma XY']);
        $s = $s->fresh()->load('questions', 'project.organization');
        $invitation = Surveys::invite($s, 'Anna@Example.test', 'Anna', 'T-1');
        $this->assertTrue(Surveys::deliver($invitation));
        $this->assertFalse(Surveys::deliver($invitation->fresh()), 'Nie doppelt senden.');
        $mail = $this->sent()[0];
        $this->assertSame('Firma XY', $mail->getFrom()[0]->getName());
        $this->assertStringContainsString(route('survey.invited', $invitation->token), $mail->getHtmlBody());
        $this->assertStringContainsString(route('survey.optout', $invitation->token), $mail->getTextBody());
        $this->assertStringContainsString('Anna', $mail->getTextBody());
        $this->assertSame('recent', Surveys::invite($s, 'anna@example.test'));

        $url = route('survey.invited', $invitation->token);
        $this->get($url)->assertOk()->assertSee('Firma XY');
        $this->post($url, [])->assertSessionHasErrors();
        $this->post($url, $this->answers($s, 1))->assertRedirect($url);
        $this->post($url, $this->answers($s, 5));
        $this->assertSame(1, $s->responses()->count());
        $response = $s->responses()->first();
        $this->assertTrue($response->low);
        $this->assertSame($invitation->id, $response->invitation_id);
        $this->assertCount(2, $this->sent(), 'Einladung und Alarm');
    }

    public function test_admin_sends_immediately_and_sees_why_it_failed(): void
    {
        $s = $this->survey(['status' => 'draft']);
        $p = $s->project;
        $this->actingAs($this->member($p, 'manager'));
        $url = route('admin.surveys.invite', [$p, $s->id]);
        $this->post($url, ['recipients' => 'x@example.test'])->assertSessionHasErrors('recipients');
        $this->post($url, ['recipients' => "Anna Muster <anna@example.test>\nbob@example.test", 'activate' => 1])->assertSessionHasNoErrors();
        $this->assertCount(2, $this->sent());
        $this->assertSame(2, $s->invitations()->whereNotNull('sent_at')->count());
        $this->post(route('admin.surveys.test-mail', [$p, $s->id]))->assertSessionHasNoErrors();
        $this->assertStringStartsWith('[Test] ', $this->sent()[2]->getSubject());

        config(['mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]]);
        app('mail.manager')->forgetMailers();
        $this->post($url, ['recipients' => 'c@example.test'])->assertSessionHasErrors('send');
        $failed = $s->invitations()->where('email', 'c@example.test')->first();
        $this->assertNull($failed->sent_at);
        $this->assertNotEmpty($failed->send_error);
        $this->get(route('admin.surveys.invitations', [$p, $s->id]))->assertOk()->assertSee(__('Wird erneut versucht'));

        config(['mail.default' => 'array']);
        app('mail.manager')->forgetMailers();
        $this->post(route('admin.surveys.invitations.resend', [$p, $s->id, $failed->id]))->assertSessionHasNoErrors();
        $this->assertNotNull($failed->fresh()->sent_at);
    }

    public function test_scheduled_invitations_are_sent_when_due(): void
    {
        $s = $this->survey();
        Surveys::invite($s, 'later@example.test', null, null, now()->addHour());
        Surveys::sendDue();
        $this->assertCount(0, $this->sent());
        $this->travel(2)->hours();
        Surveys::sendDue();
        Surveys::sendDue();
        $this->assertCount(1, $this->sent());
    }

    public function test_first_survey_from_the_start_page_needs_no_setup(): void
    {
        $this->actingAs($this->user(['is_superadmin' => true]));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee(__('Deine Firma'));
        $this->post(route('admin.quick-survey'), ['title' => 'Erste', 'company' => 'Muster IT', 'template' => 1])->assertRedirect();
        $survey = Survey::with('project.organization')->first();
        $this->assertSame('Muster IT', $survey->company());
        $this->post(route('admin.quick-survey'), ['title' => 'Zweite']);
        $this->assertSame(1, \App\Models\Project::count());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Zweite')->assertDontSee(__('Deine Firma'));
    }

    public function test_hidden_questions_are_discarded_and_anonymous_answers_stay_unlinked(): void
    {
        $s = $this->survey(['anonymous' => true]);
        $invitation = Surveys::invite($s, 'a@example.test');
        $this->post(route('survey.invited.submit', $invitation->token), $this->answers($s, 5))->assertSessionHasNoErrors();
        $response = $s->responses()->first();
        $this->assertNull($response->invitation_id);
        $this->assertSame('00:00:00', $response->created_at->format('H:i:s'));
        $this->assertArrayNotHasKey($s->questions[1]->id, $response->answers, 'Ausgeblendete Frage');
        $this->assertStringNotContainsString('a@example.test', json_encode(Surveys::table($s)));
    }

    public function test_public_link_draft_and_optout(): void
    {
        $s = $this->survey();
        $this->get('/s/'.$s->token)->assertNotFound();
        $s->update(['public_link' => true]);
        $this->get('/s/'.$s->token)->assertOk();
        $this->post('/s/'.$s->token, $this->answers($s))->assertSessionHasNoErrors();
        $s->update(['status' => 'draft']);
        $this->get('/s/'.$s->token)->assertNotFound();
        $s->update(['status' => 'active', 'cooldown_days' => 0]);
        $invitation = Surveys::invite($s->fresh()->load('project.organization'), 'b@example.test');
        $this->post(route('survey.optout.store', $invitation->token))->assertRedirect();
        $this->assertSame('optout', Surveys::invite($s, 'B@example.test'));
    }

    public function test_api_invites_only_with_write_token(): void
    {
        $s = $this->survey();
        $user = $this->member($s->project, 'manager');
        foreach (['read' => false, 'write' => true] as $plain => $write) {
            ApiToken::create(['project_id' => $s->project_id, 'user_id' => $user->id, 'name' => $plain, 'token_hash' => hash('sha256', $plain), 'can_write' => $write]);
        }
        $url = "/api/v1/projects/{$s->project->slug}/surveys/{$s->id}/invitations";
        $this->postJson($url, ['email' => 'c@example.test'])->assertUnauthorized();
        $this->withToken('read')->postJson($url, ['email' => 'c@example.test'])->assertForbidden();
        $this->withToken('write')->postJson($url, ['email' => 'c@example.test'])->assertCreated()->assertJsonPath('data.invited', true);
        $this->withToken('write')->postJson($url, ['email' => 'c@example.test'])->assertOk()->assertJsonPath('data.reason', 'recent');
        $this->assertCount(1, $this->sent(), 'Sofortversand nach der Antwort');
    }

    public function test_csv_neutralises_formulas(): void
    {
        $this->assertStringContainsString("'=1+1", Spreadsheet::csv([['=1+1']]));
    }
}
