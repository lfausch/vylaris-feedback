<?php

namespace Tests\Feature;

use App\Notifications\ProjectNotification;
use App\Services\Maintenance;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ContentTest extends TestCase
{
    public function test_only_published_changelog_is_public_and_scheduled_goes_live(): void
    {
        Notification::fake();
        $p = $this->project();
        $fan = $this->user();
        $this->actingAs($fan)->post("/p/{$p->slug}/follow");
        $this->actingAs($this->member($p));
        $base = "/admin/p/{$p->slug}/changelog";
        $this->post($base, ['title' => 'ENTWURF', 'body' => 'x', 'category' => 'fix', 'status' => 'draft'])->assertSessionHasNoErrors();
        $this->post($base, ['title' => 'SPAETER', 'body' => 'x', 'category' => 'fix', 'status' => 'scheduled', 'published_at' => now()->addHour()->format('Y-m-d H:i')]);
        auth()->logout();
        $this->get("/p/{$p->slug}/changelog")->assertOk()->assertDontSee('ENTWURF')->assertDontSee('SPAETER');
        $this->get("/p/{$p->slug}/changelog/".$p->changelogEntries()->where('title', 'ENTWURF')->value('id'))->assertNotFound();
        Notification::assertNothingSentTo($fan);
        $this->travel(2)->hours();
        Maintenance::tick();
        $this->get("/p/{$p->slug}/changelog")->assertSee('SPAETER')->assertDontSee('ENTWURF');
        $this->get("/p/{$p->slug}/changelog.rss")->assertOk()->assertSee('SPAETER');
        Notification::assertSentToTimes($fan, ProjectNotification::class, 1);
    }

    public function test_roadmap_views_and_move(): void
    {
        $p = $this->project();
        $admin = $this->member($p);
        $columns = $p->roadmapColumns()->get();
        $this->actingAs($admin)->post("/admin/p/{$p->slug}/roadmap", ['title' => 'Mobile App', 'roadmap_column_id' => $columns[0]->id, 'visibility' => 'public', 'start_date' => '2027-01-01'])->assertSessionHasNoErrors();
        $item = $p->roadmapItems()->first();
        $this->postJson("/admin/p/{$p->slug}/roadmap/{$item->id}/move", ['column' => $columns[1]->id, 'position' => 0])->assertOk();
        $this->assertSame($columns[1]->id, $item->fresh()->roadmap_column_id);
        auth()->logout();
        foreach (['kanban', 'list', 'timeline'] as $view) {
            $this->get("/p/{$p->slug}/roadmap?view={$view}")->assertOk()->assertSee('Mobile App');
        }
    }

    public function test_every_admin_page_renders(): void
    {
        $p = $this->project();
        $root = $this->user(['is_superadmin' => true]);
        $f = $this->feedback($p, $root);
        $this->actingAs($root);
        $p->webhooks()->create(['url' => 'https://example.com', 'secret' => 's', 'events' => ['feedback.created']]);
        $p->integrations()->create(['type' => 'github', 'config' => ['repo' => 'a/b', 'token' => 't', 'webhook_secret' => 'w']]);
        $p->apiTokens()->create(['user_id' => $root->id, 'name' => 'x', 'token_hash' => str_repeat('a', 64)]);
        $p->members()->create(['user_id' => $root->id, 'role' => 'admin']);
        $p->changelogEntries()->create(['title' => 'a', 'body' => 'b', 'status' => 'published', 'published_at' => now()]);
        $p->roadmapItems()->create(['title' => 'r', 'roadmap_column_id' => $p->roadmapColumns()->first()->id]);
        $base = "/admin/p/{$p->slug}";
        $urls = ['/admin', '/admin/organizations', "/admin/organizations/{$p->organization_id}", $base, "$base/stats?scope=all", "$base/audit", "$base/feedback", "$base/feedback/{$f->number}", "$base/moderation",
            "$base/roadmap", "$base/roadmap/create", "$base/roadmap/".$p->roadmapItems()->first()->id, "$base/changelog", "$base/changelog/create", "$base/changelog/".$p->changelogEntries()->first()->id,
            "$base/settings", "$base/taxonomy", "$base/members", "$base/integrations", "$base/widgets", '/admin/system', '/admin/system/users', '/admin/system/settings', '/admin/system/files', '/admin/system/audit', '/admin/system/updates',
            '/account', '/notifications', '/', "/p/{$p->slug}", "/p/{$p->slug}/new", "/p/{$p->slug}/changelog/".$p->changelogEntries()->first()->id];
        foreach (['de', 'en', 'fr', 'it'] as $locale) {
            $root->update(['locale' => $locale]);
            foreach ($urls as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_settings_save_and_secrets_are_encrypted(): void
    {
        $this->actingAs($this->user(['is_superadmin' => true]));
        $this->put('/admin/system/settings/mail', ['mail__host' => 'smtp.example.test', 'mail__port' => 587, 'mail__encryption' => 'tls', 'mail__password' => 'topsecret'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('topsecret', (string) \DB::table('settings')->where('key', 'mail.password')->value('value'));
        $this->assertSame('topsecret', \App\Support\Settings::get('mail.password'));
        $this->put('/admin/system/settings/general', ['app__name' => 'Meins', 'app__accent' => '#112233', 'app__default_locale' => 'de'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Meins');
    }

    public function test_project_can_be_deleted_with_content(): void
    {
        $p = $this->project();
        $this->feedback($p);
        $p->roadmapItems()->create(['title' => 'r', 'roadmap_column_id' => $p->roadmapColumns()->first()->id]);
        $this->actingAs($this->user(['is_superadmin' => true]))->delete("/admin/p/{$p->slug}/settings", ['confirm' => $p->name])->assertRedirect();
        $this->assertDatabaseMissing('projects', ['id' => $p->id]);
        $this->assertDatabaseCount('feedback', 0);
    }
}
