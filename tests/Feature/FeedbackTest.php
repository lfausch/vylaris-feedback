<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Notifications\ProjectNotification;
use App\Services\Comments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    private function payload($project, array $extra = []): array
    {
        return $extra + ['title' => 'Export als CSV', 'body' => 'Ich möchte Daten exportieren.', 'type' => 'feature', 'board_id' => $project->boards()->first()->id];
    }

    public function test_submit_feedback_with_numbering(): void
    {
        $p = $this->project();
        $this->actingAs($this->user());
        $this->post("/p/{$p->slug}/new", $this->payload($p))->assertRedirect("/p/{$p->slug}/f/1");
        $this->post("/p/{$p->slug}/new", $this->payload($p))->assertRedirect("/p/{$p->slug}/f/2");
        $this->get("/p/{$p->slug}/f/1")->assertOk()->assertSee('Export als CSV');
        $this->assertSame(1, Feedback::first()->votes_count);
    }

    public function test_guest_needs_login_unless_allowed_and_is_moderated(): void
    {
        $p = $this->project();
        $this->post("/p/{$p->slug}/new", $this->payload($p))->assertForbidden();
        $open = $this->project('public', ['guest_feedback' => true]);
        $this->post("/p/{$open->slug}/new", $this->payload($open))->assertRedirect("/p/{$open->slug}");
        $this->assertFalse($open->feedback()->first()->approved);
        $this->get("/p/{$open->slug}/f/1")->assertNotFound();
        $this->post("/p/{$open->slug}/new", $this->payload($open, ['website' => 'spam']))->assertSessionHasErrors('website');
    }

    public function test_voting_toggles_and_is_unique(): void
    {
        $p = $this->project();
        $f = $this->feedback($p);
        $url = "/p/{$p->slug}/f/{$f->number}/vote";
        $this->postJson($url)->assertUnauthorized();
        $this->actingAs($this->user());
        $this->postJson($url)->assertExactJson(['voted' => true, 'count' => 2]);
        $this->postJson($url)->assertExactJson(['voted' => false, 'count' => 1]);
    }

    public function test_anonymous_voting_when_enabled_counts_once(): void
    {
        $p = $this->project('public', ['anonymous_voting' => true]);
        $f = $this->feedback($p);
        auth()->logout();
        $url = "/p/{$p->slug}/f/{$f->number}/vote";
        $this->postJson($url)->assertJson(['voted' => true, 'count' => 2]);
        $this->postJson($url)->assertJson(['voted' => false, 'count' => 1]);
    }

    public function test_closed_feedback_is_locked(): void
    {
        $p = $this->project();
        $f = $this->feedback($p);
        $f->update(['status_id' => $p->statuses()->where('is_done', true)->value('id')]);
        $this->actingAs($this->user())->postJson("/p/{$p->slug}/f/{$f->number}/vote")->assertForbidden();
    }

    public function test_comments_replies_edit_history_and_notifications(): void
    {
        Notification::fake();
        $p = $this->project();
        $author = $this->user();
        $f = $this->feedback($p, $author);
        $team = $this->member($p, 'developer');
        $this->actingAs($team)->post("/p/{$p->slug}/f/{$f->number}/comments", ['body' => "Danke @{$author->username}!"])->assertRedirect();
        $comment = $f->comments()->first();
        $this->assertTrue($comment->is_official);
        Notification::assertSentTo($author, ProjectNotification::class, fn ($n) => $n->event === 'mention');

        $this->put("/p/{$p->slug}/comments/{$comment->id}", ['body' => 'Geändert'])->assertRedirect();
        $this->assertDatabaseHas('comment_revisions', ['comment_id' => $comment->id]);
        $this->actingAs($author)->put("/p/{$p->slug}/comments/{$comment->id}", ['body' => 'Fremd'])->assertForbidden();
        $this->post("/p/{$p->slug}/f/{$f->number}/comments", ['body' => 'Antwort', 'parent_id' => $comment->id, 'internal' => 1]);
        $reply = $f->comments()->where('parent_id', $comment->id)->first();
        $this->assertFalse($reply->is_internal);
        $this->assertSame(2, $f->fresh()->comments_count);
        $this->get("/p/{$p->slug}/f/{$f->number}")->assertOk()->assertSee('Geändert')->assertSee('Antwort');
    }

    public function test_status_change_is_logged_and_notified(): void
    {
        Notification::fake();
        $p = $this->project();
        $author = $this->user();
        $f = $this->feedback($p, $author);
        $status = $p->statuses()->where('is_done', true)->first();
        $this->actingAs($this->member($p))->put("/admin/p/{$p->slug}/feedback/{$f->number}", [
            'title' => $f->title, 'body' => $f->body, 'type' => 'feature', 'board_id' => $f->board_id, 'status_id' => $status->id, 'reason' => 'Fertig gebaut', 'tags' => 'ui, design',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($f->fresh()->completed_at);
        $this->assertDatabaseHas('feedback_history', ['field' => 'status', 'reason' => 'Fertig gebaut']);
        $this->assertSame(2, $f->tags()->count());
        Notification::assertSentTo($author, ProjectNotification::class, fn ($n) => $n->event === 'status_changed');
    }

    public function test_merge_moves_votes_and_comments(): void
    {
        $p = $this->project();
        $a = $this->feedback($p);
        $b = $this->feedback($p);
        $admin = $this->member($p);
        Comments::create($a, $admin, 'zum Duplikat');
        $this->actingAs($admin)->post("/admin/p/{$p->slug}/feedback/{$a->number}/merge", ['target' => $b->number])->assertRedirect();
        $this->assertSame(2, $b->fresh()->votes_count);
        $this->assertSame(1, $b->fresh()->comments_count);
        $this->get("/p/{$p->slug}/f/{$a->number}")->assertRedirect("/p/{$p->slug}/f/{$b->number}");
    }

    public function test_uploads_are_checked_by_content_and_protected(): void
    {
        Storage::fake('local');
        $p = $this->project('private');
        $admin = $this->member($p);
        $this->actingAs($admin);
        // Echte Datei, damit der MIME-Typ aus dem Inhalt erkannt wird.
        file_put_contents($path = tempnam(sys_get_temp_dir(), 'vf'), '<?php echo 1;');
        $evil = new UploadedFile($path, 'bild.png', null, null, true);
        $this->post("/p/{$p->slug}/new", $this->payload($p, ['attachments' => [$evil]]))->assertSessionHasErrors('attachments');
        $html = UploadedFile::fake()->createWithContent('x.html', '<script></script>');
        $this->post("/p/{$p->slug}/new", $this->payload($p, ['attachments' => [$html]]))->assertSessionHasErrors('attachments');
        $this->post("/p/{$p->slug}/new", $this->payload($p, ['attachments' => [UploadedFile::fake()->image('ok.png')]]))->assertSessionHasNoErrors();
        $file = $p->attachments()->first();
        $this->get("/p/{$p->slug}/attachments/{$file->id}")->assertOk();
        $this->actingAs($this->user())->get("/p/{$p->slug}/attachments/{$file->id}")->assertNotFound();
        $other = $this->project();
        $this->get("/p/{$other->slug}/attachments/{$file->id}")->assertNotFound();
    }

    public function test_markdown_is_sanitized(): void
    {
        $p = $this->project();
        $f = $this->feedback($p, null, ['body' => '<script>alert(1)</script> [x](javascript:alert(2)) <img src=x onerror=alert(3)>']);
        $html = $this->get("/p/{$p->slug}/f/{$f->number}")->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('href="javascript', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
    }

    public function test_search_and_similar(): void
    {
        $p = $this->project();
        $this->feedback($p);
        auth()->logout();
        $this->get('/search?q=dunkler')->assertOk()->assertSee('Dunkler Modus');
        $this->get('/search?q=%25%25')->assertOk();
        $this->getJson("/p/{$p->slug}/similar?q=dunkles+Modus")->assertJsonPath('0.title', 'Dunkler Modus');
    }
}
