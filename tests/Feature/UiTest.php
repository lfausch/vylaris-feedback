<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_shows_custom_error_page(): void
    {
        $this->get('/gibt-es-nicht')->assertNotFound()->assertSee('Seite nicht gefunden');
    }

    public function test_dashboard_contains_palette_data_and_ui_strings(): void
    {
        $user = $this->admin();
        $this->actingAs($user)->get('/admin')->assertOk()
            ->assertSee('palette-data', false)
            ->assertSee('id="ui"', false);
    }

    public function test_missing_title_shows_inline_field_error(): void
    {
        $user = $this->admin();
        $this->actingAs($user)->from('/admin')->followingRedirects()
            ->post('/admin/surveys', ['title' => ''])
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('field-error', false);
    }
}
