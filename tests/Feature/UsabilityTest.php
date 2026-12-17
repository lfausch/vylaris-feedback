<?php

namespace Tests\Feature;

use App\Models\LoginToken;
use App\Support\Labels;
use Tests\TestCase;

class UsabilityTest extends TestCase
{
    public function test_login_returns_to_where_the_visitor_came_from(): void
    {
        $p = $this->project();
        $f = $this->feedback($p);
        auth()->logout();
        $target = "/p/{$p->slug}/f/{$f->number}";
        $this->get('/login?next='.urlencode($target))->assertOk();
        $this->assertSame(url($target), session('url.intended'));
        LoginToken::create(['email' => 'a@example.test', 'token_hash' => hash('sha256', 't'), 'code_hash' => hash('sha256', '123456'), 'expires_at' => now()->addMinutes(5)]);
        $this->post('/login/link/t')->assertRedirect($target);
    }

    public function test_login_never_redirects_to_foreign_sites(): void
    {
        foreach (['https://evil.example', '//evil.example', '/\\evil.example', 'javascript:alert(1)'] as $next) {
            $this->flushSession();
            $this->get('/login?next='.urlencode($next))->assertOk();
            $this->assertNull(session('url.intended'), $next);
        }
        $this->flushSession();
        $this->get('/login', ['referer' => 'https://evil.example/x'])->assertOk();
        $this->assertNull(session('url.intended'));
    }

    public function test_board_filters_can_be_reset_and_preselect_the_board(): void
    {
        $p = $this->project();
        $board = $p->boards()->get()->last();
        $this->get("/p/{$p->slug}?q=nichtsda")->assertOk()->assertSee('Filter zurücksetzen')->assertDontSee('Mach den ersten Vorschlag.');
        $this->actingAs($this->user())->get("/p/{$p->slug}/new?board={$board->id}")->assertOk()->assertSee('value="'.$board->id.'" selected', false);
    }

    public function test_bulk_changes_stay_inside_the_project(): void
    {
        $p = $this->project();
        $other = $this->project('private');
        $a = $this->feedback($p);
        $b = $this->feedback($p);
        $foreign = $this->feedback($other);
        $done = $p->statuses()->where('is_done', true)->first();
        $this->actingAs($this->member($p))->post("/admin/p/{$p->slug}/feedback/bulk", ['numbers' => [$a->number, $b->number], 'status_id' => $done->id, 'archive' => 1])->assertSessionHasNoErrors();
        foreach ([$a, $b] as $item) {
            $this->assertSame($done->id, $item->fresh()->status_id);
            $this->assertNotNull($item->fresh()->archived_at);
        }
        $this->assertSame($foreign->status_id, $foreign->fresh()->status_id);
        $this->post("/admin/p/{$p->slug}/feedback/bulk", ['numbers' => [$a->number], 'status_id' => $other->statuses()->first()->id])->assertSessionHasErrors('status_id');
        $this->post("/admin/p/{$other->slug}/feedback/bulk", ['numbers' => [1], 'archive' => 1])->assertNotFound();
    }

    public function test_bulk_changes_need_permission(): void
    {
        $p = $this->project();
        $f = $this->feedback($p);
        $p->rolePermissions()->create(['role' => 'developer', 'permission' => 'feedback.moderate', 'allowed' => false]);
        $this->actingAs($this->member($p, 'developer'))->post("/admin/p/{$p->slug}/feedback/bulk", ['numbers' => [$f->number], 'archive' => 1])->assertForbidden();
        $this->assertNull($f->fresh()->archived_at);
    }

    public function test_activity_is_readable(): void
    {
        app()->setLocale('de');
        $this->assertSame('Feedback: geändert', Labels::audit('feedback.updated'));
        $this->assertSame('x.unbekannt', Labels::audit('x.unbekannt'));
    }
}
