<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Organization;
use App\Services\Comments;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    public function test_private_project_is_invisible_to_guests_and_strangers(): void
    {
        $project = $this->project('private');
        $f = $this->feedback($project, $this->member($project));
        auth()->logout();
        foreach (["/p/{$project->slug}", "/p/{$project->slug}/f/{$f->number}", "/p/{$project->slug}/roadmap", "/p/{$project->slug}/changelog", "/p/{$project->slug}/changelog.rss", "/embed/{$project->slug}/feedback", "/api/public/{$project->slug}/feedback"] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->actingAs($this->user())->get("/p/{$project->slug}")->assertNotFound();
        $this->get('/search?q=Dunkler')->assertOk()->assertDontSee('dunklen Modus');
        $this->get('/')->assertDontSee($project->name);
    }

    public function test_project_admin_cannot_reach_other_tenants(): void
    {
        $mine = $this->project();
        $other = $this->project('private');
        $admin = $this->member($mine);
        $foreign = $this->feedback($other, $this->member($other));
        $comment = Comments::create($foreign, $this->member($other), 'geheim');

        $this->actingAs($admin);
        $base = "/admin/p/{$other->slug}";
        foreach (['', '/feedback', "/feedback/{$foreign->number}", '/settings', '/members', '/integrations', '/audit', '/stats', '/changelog', '/roadmap'] as $path) {
            $this->get($base.$path)->assertNotFound();
        }
        $this->get("/admin/organizations/{$other->organization_id}")->assertNotFound();
        $this->post("/admin/organizations/{$other->organization_id}/members", ['email' => $admin->email, 'role' => 'admin'])->assertNotFound();
        $this->get('/admin/system/users')->assertForbidden();

        // IDs fremder Mandanten über das eigene Projekt einschleusen.
        $this->post("/admin/p/{$mine->slug}/comments/{$comment->id}/visibility")->assertNotFound();
        $this->put("/p/{$mine->slug}/comments/{$comment->id}", ['body' => 'übernommen'])->assertNotFound();
        $this->delete("/p/{$mine->slug}/comments/{$comment->id}")->assertNotFound();
        $status = $other->statuses()->first();
        $this->put("/admin/p/{$mine->slug}/taxonomy/statuses/{$status->id}", ['name' => 'x', 'color' => '#000000', 'position' => 1])->assertNotFound();
        $this->delete("/admin/p/{$mine->slug}/members/{$other->members()->first()->id}")->assertNotFound();
        $this->assertSame('geheim', Comment::find($comment->id)->body);
    }

    public function test_foreign_references_are_rejected_on_save(): void
    {
        $mine = $this->project();
        $other = $this->project('private');
        $foreign = $this->feedback($other);
        $admin = $this->member($mine);
        $f = $this->feedback($mine, $admin);

        $this->actingAs($admin)->put("/admin/p/{$mine->slug}/feedback/{$f->number}", [
            'title' => $f->title, 'body' => $f->body, 'type' => 'feature', 'board_id' => $other->boards()->first()->id, 'status_id' => $other->statuses()->first()->id,
        ])->assertSessionHasErrors(['board_id', 'status_id']);

        $this->post("/admin/p/{$mine->slug}/roadmap", ['title' => 'X', 'roadmap_column_id' => $mine->roadmapColumns()->first()->id, 'visibility' => 'public', 'feedback' => [$foreign->id, $f->id]])->assertRedirect();
        $this->assertSame([$f->id], $mine->roadmapItems()->first()->feedback()->pluck('feedback.id')->all());
    }

    public function test_organization_admin_manages_only_own_organization(): void
    {
        $org = Organization::create(['name' => 'A', 'slug' => 'a']);
        $user = $this->user();
        $org->members()->create(['user_id' => $user->id, 'role' => 'admin']);
        $own = $this->project('private', [], $org);
        $other = $this->project('private');
        $this->actingAs($user)->get("/admin/p/{$own->slug}/settings")->assertOk();
        $this->get("/admin/p/{$other->slug}/settings")->assertNotFound();
        $this->get('/admin')->assertOk()->assertSee($own->name)->assertDontSee($other->name);
    }

    public function test_internal_content_stays_internal(): void
    {
        $project = $this->project();
        $admin = $this->member($project);
        $visitor = $this->user();
        $f = $this->feedback($project, $visitor);
        $this->actingAs($admin);
        Comments::create($f, $admin, 'INTERNE-NOTIZ', null, true);
        $project->boards()->create(['name' => 'Intern', 'slug' => 'intern', 'visibility' => 'private']);
        $hidden = $this->feedback($project, $admin, ['title' => 'VERSTECKTES Thema', 'board_id' => $project->boards()->where('slug', 'intern')->value('id')]);
        $item = $project->roadmapItems()->create(['title' => 'GEHEIMPLAN', 'visibility' => 'private', 'roadmap_column_id' => $project->roadmapColumns()->first()->id]);
        $item->feedback()->attach($f);

        foreach ([null, $visitor] as $who) {
            $who ? $this->actingAs($who) : auth()->logout();
            $this->get("/p/{$project->slug}/f/{$f->number}")->assertOk()->assertDontSee('INTERNE-NOTIZ')->assertDontSee('GEHEIMPLAN');
            $this->get("/p/{$project->slug}")->assertDontSee('VERSTECKTES');
            $this->get("/p/{$project->slug}/f/{$hidden->number}")->assertNotFound();
            $this->get("/p/{$project->slug}/roadmap")->assertDontSee('GEHEIMPLAN');
            $this->get('/search?q=INTERNE')->assertDontSee('INTERNE-NOTIZ');
            $this->getJson("/p/{$project->slug}/similar?q=VERSTECKTES")->assertExactJson([]);
        }
        $this->assertSame(0, $f->fresh()->comments_count);
        $this->actingAs($admin)->get("/p/{$project->slug}/f/{$f->number}")->assertSee('INTERNE-NOTIZ');
    }
}
