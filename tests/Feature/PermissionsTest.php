<?php

namespace Tests\Feature;

use App\Models\FeedbackVote;
use App\Support\Access;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    public function test_roles_get_their_permissions_and_overrides_apply(): void
    {
        $p = $this->project();
        $reader = $this->member($p, 'reader');
        $dev = $this->member($p, 'developer');
        $this->assertFalse(Access::can($reader, $p, 'feedback.create'));
        $this->assertTrue(Access::can($this->user(), $p, 'feedback.create'));
        $this->assertFalse(Access::can($dev, $p, 'feedback.delete'));
        $p->rolePermissions()->create(['role' => 'developer', 'permission' => 'feedback.delete', 'allowed' => true]);
        $this->assertTrue(Access::can($dev, $p, 'feedback.delete'));
    }

    public function test_admin_actions_require_permission(): void
    {
        $p = $this->project();
        $f = $this->feedback($p);
        $this->actingAs($this->member($p, 'developer'));
        $this->delete("/admin/p/{$p->slug}/feedback/{$f->number}")->assertForbidden();
        $this->get("/admin/p/{$p->slug}/settings")->assertForbidden();
        $this->post("/admin/p/{$p->slug}/webhooks", [])->assertForbidden();
        $this->post("/admin/p/{$p->slug}/members", ['email' => 'x@example.test', 'role' => 'admin'])->assertForbidden();
        $this->actingAs($this->member($p, 'member'))->get("/admin/p/{$p->slug}")->assertNotFound();
    }

    public function test_manager_cannot_change_permission_matrix(): void
    {
        $p = $this->project();
        $this->actingAs($this->member($p, 'manager'))->put("/admin/p/{$p->slug}/permissions", ['p' => []])->assertForbidden();
    }

    public function test_vote_removal_needs_reason_and_is_audited(): void
    {
        $p = $this->project();
        $f = $this->feedback($p);
        $vote = FeedbackVote::where('feedback_id', $f->id)->first();
        $this->actingAs($this->member($p))->post("/admin/p/{$p->slug}/feedback/{$f->number}/vote-remove", ['vote' => $vote->id])->assertSessionHasErrors('reason');
        $this->post("/admin/p/{$p->slug}/feedback/{$f->number}/vote-remove", ['vote' => $vote->id, 'reason' => 'Missbrauch'])->assertRedirect();
        $this->assertSame(0, $f->fresh()->votes_count);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vote.removed']);
        $this->assertDatabaseHas('feedback_history', ['field' => 'vote_removed', 'reason' => 'Missbrauch']);
    }

    public function test_blocked_users_are_logged_out(): void
    {
        $user = $this->user();
        $user->forceFill(['blocked_at' => now()])->save();
        $this->actingAs($user)->get('/account')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_account_export_and_anonymization(): void
    {
        $p = $this->project();
        $user = $this->user();
        $f = $this->feedback($p, $user);
        $email = $user->email;
        $this->actingAs($user)->get('/account/export')->assertOk()->assertJsonPath('account.email', $email);
        $this->delete('/account', ['confirm' => $email])->assertRedirect('/');
        $this->assertDatabaseMissing('users', ['email' => $email]);
        $this->assertDatabaseHas('feedback', ['id' => $f->id]);
    }
}
