<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PersonalData;
use App\Services\Surveys;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_start_page_leads_to_login_or_dashboard(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($this->user())->get('/')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->get('/account')->assertOk();
        $this->actingAs($this->admin());
        foreach (['/integrations', '/system', '/system/users', '/system/settings', '/system/audit', '/system/updates'] as $page) {
            $this->get('/admin'.$page)->assertOk();
        }
    }

    public function test_every_user_manages_surveys_but_only_admins_manage_the_installation(): void
    {
        $survey = Surveys::create('Gemeinsam', false);
        $this->actingAs($this->user());
        $this->get(route('admin.surveys.edit', $survey->id))->assertOk();
        foreach (['/integrations', '/system/users', '/system/settings'] as $page) {
            $this->get('/admin'.$page)->assertForbidden();
        }
        $this->post(route('admin.system.users.store'), ['name' => 'X', 'email' => 'x@example.test', 'admin' => 1])->assertForbidden();
        $this->post(route('admin.tokens.store'), ['name' => 't'])->assertForbidden();
    }

    public function test_admin_adds_and_blocks_users(): void
    {
        Mail::shouldReceive('raw')->once();
        $this->actingAs($this->admin());
        $this->post(route('admin.system.users.store'), ['name' => 'Xenia', 'email' => 'X@example.test'])->assertSessionHasNoErrors();
        $user = User::where('email', 'x@example.test')->firstOrFail();
        $this->assertFalse($user->is_superadmin);
        $this->post(route('admin.system.users.store'), ['name' => 'Doppelt', 'email' => 'x@example.test'])->assertSessionHasErrors('email');
        $this->post(route('admin.system.users.action', [$user, 'block']))->assertSessionHasNoErrors();
        $this->actingAs($user->fresh())->get('/admin')->assertRedirect('/login');
    }

    public function test_account_export_and_anonymization(): void
    {
        $user = $this->user();
        $this->assertSame($user->email, PersonalData::export($user)['account']['email']);
        PersonalData::anonymize($user);
        $this->assertNotNull($user->fresh()->anonymized_at);
        $this->assertNotNull($user->fresh()->blocked_at);
    }
}
