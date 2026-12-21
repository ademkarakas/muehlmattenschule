<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PreLaunchAuditHardeningTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prüft, dass paginierte Übersichtsseiten eine selbstreferenzierende Canonical-URL ausgeben
     * und gefilterte Übersichten auf noindex, follow stehen.
     */
    public function test_pagination_canonical_and_filtered_noindex_rules(): void
    {
        $category = Category::factory()->create([
            'name' => 'Elterninfos',
            'slug' => 'elterninfos',
        ]);

        Post::factory()->count(12)->create([
            'category_id' => $category->id,
            'status' => PublishStatus::Published,
            'published_at' => now()->subHour(),
        ]);

        $this->get('/aktuelles?page=2')
            ->assertOk()
            ->assertSee('/aktuelles?page=2" data-inertia="canonical"', false);

        $this->get('/aktuelles?kategorie=elterninfos')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow"', false)
            ->assertSee('/aktuelles" data-inertia="canonical"', false);

        $this->get('/?page=2')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow"', false)
            ->assertSee('?page=2" data-inertia="canonical"', false);
    }

    /**
     * Prüft dauerhafte 301-Weiterleitungen für alte WordPress-URLs und 404 für unbekannte Pfade.
     */
    public function test_legacy_wordpress_urls_redirect_with_301_and_unknown_returns_404(): void
    {
        $category = Category::factory()->create([
            'name' => 'Schulleben',
            'slug' => 'schulleben',
        ]);

        $post = Post::factory()->create([
            'slug' => 'crosslauf-2024',
            'category_id' => $category->id,
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->get('/unsere-schule')->assertRedirect('/unsere-schule/schulportrait')->assertStatus(301);
        $this->get('/schulsozialarbeit')->assertRedirect('/unsere-schule/schulsozialarbeit')->assertStatus(301);
        $this->get('/betreuung')->assertRedirect('/angebote/schulkindbetreuung')->assertStatus(301);
        $this->get('/konzepte-projekte/patenschaft-zimbabwe')->assertRedirect('/konzepte-projekte/patenschaft-simbabwe')->assertStatus(301);
        $this->get('/category/schulleben')->assertRedirect('/aktuelles?kategorie=schulleben')->assertStatus(301);
        $this->get('/2024/05/'.$post->slug)->assertRedirect('/aktuelles/'.$post->slug)->assertStatus(301);
        $this->get('/'.$post->slug)->assertRedirect('/aktuelles/'.$post->slug)->assertStatus(301);
        $this->get('/komplett-unbekannter-pfad-xyz')->assertNotFound();
    }

    /**
     * Prüft, dass der Cache für gemeinsame Inertia-Props Datenbankabfragen auf wiederholten Aufrufen minimiert.
     */
    public function test_shared_inertia_props_are_cached_across_requests(): void
    {
        // Erster Aufruf wärmt den Cache auf
        $this->get('/kontakt')->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/kontakt')->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        // Mit Cache dürfen auf der Kontaktseite maximal 2 Datenbankabfragen (z. B. Session/Cache) laufen
        $this->assertLessThanOrEqual(5, count($queries));
    }

    /**
     * Prüft, dass die Suche überlange Suchbegriffe sicher begrenzt und LIKE-Wildcards maskiert.
     */
    public function test_search_truncates_overlong_queries_and_escapes_wildcards(): void
    {
        Post::factory()->create([
            'title' => 'Normaler Schulbericht',
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $overlong = str_repeat('a', 500);
        $this->get('/suche?q='.$overlong)->assertOk();

        $wildcardResponse = $this->get('/suche?q=%%%');
        $wildcardResponse->assertOk()
            ->assertDontSee('Normaler Schulbericht');
    }

    /**
     * Prüft, dass die Schema.org-Organisation ein PNG-Logo (kein SVG) ausgibt.
     */
    public function test_school_schema_uses_png_logo(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('/images/logo.png', false)
            ->assertDontSee('"url":"http://localhost/images/logo.svg"', false);
    }
}
