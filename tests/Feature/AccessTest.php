<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use App\Services\PersonalData;
use App\Support\Access;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_start_page_leads_to_login_or_dashboard(): void
    {
        $this->get('/')->assertRedirect('/login');
        $p = $this->project();
        $this->actingAs($this->member($p))->get('/')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->get('/account')->assertOk();
        $this->get("/admin/p/{$p->slug}")->assertRedirect("/admin/p/{$p->slug}/surveys");
        foreach (['members', 'integrations', 'settings', 'audit'] as $page) {
            $this->get("/admin/p/{$p->slug}/{$page}")->assertOk();
        }
        $this->get('/admin/organizations')->assertOk();
        $this->actingAs($this->user(['is_superadmin' => true]));
        foreach (['users', 'settings', 'audit', 'updates', ''] as $page) {
            $this->get('/admin/system'.($page ? '/'.$page : ''))->assertOk();
        }
        $this->get("/admin/organizations/{$p->organization_id}")->assertOk();
    }

    public function test_projects_stay_separated(): void
    {
        $mine = $this->project();
        $foreign = $this->project();
        $this->actingAs($this->member($mine));
        $this->get("/admin/p/{$foreign->slug}/surveys")->assertNotFound();
        $this->get("/admin/p/{$foreign->slug}/settings")->assertNotFound();
        $this->get("/admin/organizations/{$foreign->organization_id}")->assertNotFound();
        $this->actingAs($this->user())->get('/admin')->assertForbidden();
    }

    public function test_members_get_a_mail_and_roles_are_limited(): void
    {
        Mail::shouldReceive('raw')->once();
        $p = $this->project();
        $this->actingAs($this->member($p));
        $this->post("/admin/p/{$p->slug}/members", ['email' => 'x@example.test', 'role' => 'viewer'])->assertSessionHasNoErrors();
        $viewer = User::where('email', 'x@example.test')->first();
        $this->assertTrue(Access::can($viewer, $p, 'surveys.results'));
        $this->assertFalse(Access::can($viewer, $p, 'surveys.manage'));
        $this->post("/admin/p/{$p->slug}/members", ['email' => 'y@example.test', 'role' => 'developer'])->assertSessionHasErrors('role');
    }

    public function test_settings_and_project_deletion(): void
    {
        $org = Organization::create(['name' => 'O', 'slug' => 'o']);
        $p = $this->project(organization: $org);
        $this->actingAs($this->user(['is_superadmin' => true]));
        $this->put("/admin/p/{$p->slug}/settings", ['name' => 'Neu', 'slug' => $p->slug, 'accent' => '#112233', 'locale' => 'de'])->assertSessionHasNoErrors();
        $this->delete("/admin/p/{$p->slug}/settings", ['confirm' => 'Neu'])->assertRedirect("/admin/organizations/{$org->id}");
        $this->assertModelMissing($p);
    }

    public function test_account_export_and_anonymization(): void
    {
        $p = $this->project();
        $user = $this->member($p);
        $this->assertSame($p->name, PersonalData::export($user)['projects'][0]['name']);
        PersonalData::anonymize($user);
        $this->assertNotNull($user->fresh()->anonymized_at);
        $this->assertNull(Access::role($user->fresh(), $p));
    }
}
