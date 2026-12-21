<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Filament\Resources\AlbumResource\Pages\CreateAlbum;
use App\Models\Album;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class ErrorPagesAndAlbumSubmitTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prüft, dass die deutsche 403-Fehlerseite mit Schul-Branding, klaren Links und ohne Inline-JS gerendert wird.
     */
    public function test_error_403_page_renders_german_school_branding_and_ctas(): void
    {
        $this->withoutVite();

        Route::get('/_test/errors/403', static function (): never {
            abort(403);
        });

        $response = $this->get('/_test/errors/403');

        $response->assertForbidden();
        $response->assertSee('Fehler 403');
        $response->assertSee('Zugriff verweigert');
        $response->assertSee('/images/logo.png', false);
        $response->assertSee('Zur Startseite');
        $response->assertSee('Zur Verwaltung');
        $response->assertSee('href="/admin"', false);
        $response->assertDontSee('<script', false);
        $response->assertDontSee('onclick=', false);
        $response->assertDontSee('Forbidden');
    }

    /**
     * Prüft, dass bei abgelaufenem CSRF-Token (HTTP 419) eine verständliche deutsche Seite
     * mit Hinweis auf die 120-Minuten-Sitzungsdauer und Login-Link gerendert wird.
     */
    public function test_error_419_renders_german_session_expired_page_on_token_mismatch(): void
    {
        $this->withoutVite();

        Route::get('/_test/admin/errors/419', static function (): never {
            throw new TokenMismatchException('CSRF token mismatch.');
        });

        $response = $this->get('/_test/admin/errors/419');

        $response->assertStatus(419);
        $response->assertSee('Fehler 419');
        $response->assertSee('Sitzung abgelaufen');
        $response->assertSee('120 Minuten');
        $response->assertSee('/images/logo.png', false);
        $response->assertSee('Erneut anmelden');
        $response->assertSee('href="/admin/login"', false);
        $response->assertSee('Seite neu laden');
        $response->assertDontSee('<script', false);
        $response->assertDontSee('onclick=', false);
        $response->assertDontSee('Page Expired');
        $response->assertDontSee('CSRF token mismatch.');
    }

    /**
     * Prüft, dass JSON-/AJAX-Anfragen bei einem 419-Sitzungsablauf eine deutsche Meldung erhalten.
     */
    public function test_error_419_returns_german_json_message_for_ajax_requests(): void
    {
        Route::post('/_test/admin/errors/419-json', static function (): never {
            throw new TokenMismatchException('CSRF token mismatch.');
        });

        $response = $this->postJson('/_test/admin/errors/419-json');

        $response->assertStatus(419);
        $message = (string) $response->json('message');
        $this->assertStringContainsString('Sitzung ist abgelaufen', $message);
        $this->assertStringNotContainsString('CSRF token mismatch', $message);
    }

    /**
     * Prüft, dass die deutsche 429-Rate-Limit-Seite mit Schul-Branding und ohne Inline-JS gerendert wird.
     */
    public function test_error_429_page_renders_german_rate_limit_notice(): void
    {
        $this->withoutVite();

        Route::get('/_test/errors/429', static function (): never {
            abort(429);
        });

        $response = $this->get('/_test/errors/429');

        $response->assertStatus(429);
        $response->assertSee('Fehler 429');
        $response->assertSee('Zu viele Anfragen');
        $response->assertSee('/images/logo.png', false);
        $response->assertSee('Zur Startseite');
        $response->assertSee('Erneut versuchen');
        $response->assertDontSee('<script', false);
        $response->assertDontSee('onclick=', false);
        $response->assertDontSee('Too Many Requests');
    }

    /**
     * Prüft, dass die Erstellen-Schaltfläche beim Fotoalbum während des Hochladens deaktiviert wird.
     */
    public function test_create_album_submit_action_disables_button_while_submitting(): void
    {
        $schulleitung = User::factory()->schulleitung()->create();

        $response = $this->actingAs($schulleitung)->get('/admin/albums/create');

        $response->assertOk();
        $response->assertSee('wire:loading.attr="disabled"', false);
        $response->assertSee('wire:target="create,createAnother"', false);
    }

    /**
     * Prüft, dass ein paralleler Doppel-Klick auf „Erstellen“ bei aktiver Sperre kein zweites Album anlegt.
     */
    public function test_create_album_blocks_concurrent_duplicate_submit_while_lock_is_held(): void
    {
        $schulleitung = User::factory()->schulleitung()->create();
        $this->actingAs($schulleitung);

        $lock = Cache::lock('album-create:'.$schulleitung->id.':sommerfest-2026', 60);
        $this->assertTrue($lock->get());

        try {
            Livewire::test(CreateAlbum::class)
                ->fillForm([
                    'title' => 'Sommerfest 2026',
                    'slug' => 'sommerfest-2026',
                    'event_date' => '2026-07-10',
                    'class_name' => 'Alle Klassen',
                    'consent_confirmed' => true,
                    'status' => PublishStatus::Published->value,
                ])
                ->call('create');

            $this->assertSame(0, Album::query()->where('slug', 'sommerfest-2026')->count());
        } finally {
            $lock->release();
        }
    }

    /**
     * Prüft, dass das zweimalige Absenden desselben Album-Slugs keine Duplikate in der Datenbank erzeugt.
     */
    public function test_create_album_submitting_same_slug_twice_does_not_create_duplicate_records(): void
    {
        $schulleitung = User::factory()->schulleitung()->create();
        $this->actingAs($schulleitung);

        $payload = [
            'title' => 'Projektwoche 2026',
            'slug' => 'projektwoche-2026',
            'event_date' => '2026-05-15',
            'class_name' => 'Klasse 3a',
            'consent_confirmed' => true,
            'status' => PublishStatus::Published->value,
        ];

        Livewire::test(CreateAlbum::class)
            ->fillForm($payload)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(1, Album::query()->where('slug', 'projektwoche-2026')->count());

        Livewire::test(CreateAlbum::class)
            ->fillForm($payload)
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);

        $this->assertSame(1, Album::query()->where('slug', 'projektwoche-2026')->count());
    }
}
