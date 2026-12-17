<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Survey;
use App\Services\Spreadsheet;
use App\Services\Surveys;
use Illuminate\Support\Facades\Mail;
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
        $this->post(route('admin.surveys.questions.store', [$p, $s->id]), ['type' => 'single', 'label' => 'Farbe', 'options' => 'Rot'])->assertSessionHasErrors('options');
        $this->post(route('admin.surveys.questions.store', [$p, $s->id]), ['type' => 'text', 'label' => 'Warum', 'condition_question_id' => $first->id, 'condition_op' => 'gte', 'condition_value' => '4'])->assertSessionHasNoErrors();
        $new = $s->questions()->get()->last();
        $this->assertSame($first->id, $new->condition_question_id);
        foreach (range(1, 10) as $i) {
            $this->post(route('admin.surveys.questions.move', [$p, $s->id, $new->id]), ['direction' => 'up']);
        }
        $this->assertNull($new->fresh()->condition_question_id, 'Bedingung auf eine spätere Frage muss entfallen.');
        $this->put(route('admin.surveys.update', [$p, $s->id]), ['title' => 'Kunden', 'status' => 'active', 'public_link' => 1, 'mail_subject' => 'S', 'mail_body' => 'B', 'cooldown_days' => 30, 'alert_stars' => 2, 'alert_nps' => 6])->assertSessionHasNoErrors();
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
        Mail::shouldReceive('raw')->twice();
        $invitation = Surveys::invite($s, 'Anna@Example.test', 'Anna', 'T-1');
        $this->assertNotNull($invitation->fresh()->sent_at);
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
    }

    public function test_hidden_questions_are_discarded_and_anonymous_answers_stay_unlinked(): void
    {
        Mail::shouldReceive('raw');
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
        Mail::shouldReceive('raw')->once();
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
        Mail::shouldReceive('raw')->once();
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
    }

    public function test_csv_neutralises_formulas(): void
    {
        $this->assertStringContainsString("'=1+1", Spreadsheet::csv([['=1+1']]));
    }
}
