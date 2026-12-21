<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeoBestPracticesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prüft, dass die Startseite serverseitig vollständige Meta-Tags, Canonical-URL,
     * Open-Graph-Tags sowie das Schema.org ElementarySchool & WebSite JSON-LD rendert.
     */
    public function test_home_page_renders_server_side_seo_tags_and_school_json_ld(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">', false)
            ->assertSee('<meta name="theme-color" content="#029786">', false)
            ->assertSee('<link rel="manifest" href="/site.webmanifest">', false)
            ->assertSee('<title data-inertia>Mühlmattenschule – Grundschule Freiburg-Hochdorf</title>', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('<meta property="og:locale" content="de_DE"', false)
            ->assertSee('<meta property="og:type" content="website"', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image"', false)
            ->assertSee('"@type":"ElementarySchool"', false)
            ->assertSee('"@type":"WebSite"', false);
    }

    /**
     * Prüft, dass eine Beitrags-Detailseite den Artikel-Titel, die Beschreibung,
     * Open-Graph-Article-Tags, BreadcrumbList und NewsArticle-JSON-LD im HTML enthält.
     */
    public function test_post_detail_page_renders_article_meta_and_news_article_json_ld(): void
    {
        $category = Category::factory()->create([
            'name' => 'Klassenprojekte',
            'slug' => 'klassenprojekte',
        ]);

        $post = Post::factory()->create([
            'title' => 'Besuch auf dem Mundenhof',
            'slug' => 'besuch-auf-dem-mundenhof',
            'excerpt' => 'Die Klasse 2a besuchte gemeinsam den Mundenhof in Freiburg.',
            'body' => '<p>Ausführlicher Bericht über unseren Ausflug.</p>',
            'category_id' => $category->id,
            'class_name' => 'Klasse 2a',
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get('/aktuelles/'.$post->slug);

        $response->assertOk()
            ->assertSee('<title data-inertia>Besuch auf dem Mundenhof – Mühlmattenschule</title>', false)
            ->assertSee('Die Klasse 2a besuchte gemeinsam den Mundenhof in Freiburg.', false)
            ->assertSee('<meta property="og:type" content="article"', false)
            ->assertSee('<meta property="article:published_time"', false)
            ->assertSee('<meta property="article:section" content="Klassenprojekte"', false)
            ->assertSee('"@type":"NewsArticle"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('posts/show')
                ->where('seo.title', 'Besuch auf dem Mundenhof')
                ->where('seo.ogType', 'article')
                ->has('seo.breadcrumbs', 3)
            );
    }

    /**
     * Prüft, dass paginierte Übersichtsseiten rel="prev" und rel="next" Links im HTML-Head ausgeben.
     */
    public function test_paginated_posts_index_outputs_rel_prev_and_next_links(): void
    {
        Post::factory()->count(12)->create([
            'status' => PublishStatus::Published,
            'published_at' => now()->subHour(),
        ]);

        $pageOne = $this->get('/aktuelles');
        $pageOne->assertOk()
            ->assertSee('<link rel="next"', false)
            ->assertDontSee('<link rel="prev"', false);

        $pageTwo = $this->get('/aktuelles?page=2');
        $pageTwo->assertOk()
            ->assertSee('<link rel="prev"', false)
            ->assertSee('<link rel="canonical" href="'.url('/aktuelles?page=2').'"', false)
            ->assertSee('(Seite 2)', false);
    }

    /**
     * Prüft, dass gefilterte Beitragslisten (?kategorie= / ?klasse=) noindex, follow ausgeben
     * und ihr Canonical auf die ungefilterte /aktuelles-Übersicht verweist.
     */
    public function test_filtered_posts_index_sets_noindex_and_unfiltered_canonical(): void
    {
        $category = Category::factory()->create([
            'name' => 'Elterninfos',
            'slug' => 'elterninfos',
        ]);

        Post::factory()->create([
            'category_id' => $category->id,
            'class_name' => 'Klasse 3a',
            'status' => PublishStatus::Published,
            'published_at' => now()->subHour(),
        ]);

        $canonicalUnfiltered = '<link rel="canonical" href="'.url('/aktuelles').'"';

        $this->get('/aktuelles?kategorie=elterninfos')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow"', false)
            ->assertSee($canonicalUnfiltered, false);

        $this->get('/aktuelles?klasse=Klasse+3a')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow"', false)
            ->assertSee($canonicalUnfiltered, false);
    }

    /**
     * Prüft, dass paginierte Startseiten (/?page=2) noindex, follow und ein selbstreferenzierendes Canonical setzen.
     */
    public function test_paginated_home_page_outputs_noindex_follow_and_self_canonical(): void
    {
        Post::factory()->count(10)->create([
            'status' => PublishStatus::Published,
            'published_at' => now()->subHour(),
        ]);

        $this->get('/?page=2')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow"', false)
            ->assertSee('<link rel="canonical" href="'.rtrim(url('/'), '/').'/?page=2"', false);
    }

    /**
     * Prüft, dass die Terminübersicht Schema.org Event-Knoten im JSON-LD erzeugt
     * und die Galerie-Detailseite ImageGallery-JSON-LD ausgibt.
     */
    public function test_events_and_gallery_pages_output_structured_data(): void
    {
        Event::factory()->create([
            'title' => 'Sommerfest auf dem Schulhof',
            'starts_at' => now()->addDays(5),
            'is_published' => true,
        ]);

        $album = Album::factory()->create([
            'title' => 'Einschulung 2026',
            'slug' => 'einschulung-2026',
            'description' => 'Feierliche Einschulung unserer ersten Klassen.',
            'consent_confirmed' => true,
            'status' => PublishStatus::Published,
        ]);

        $this->get('/termine')
            ->assertOk()
            ->assertSee('"@type":"Event"', false)
            ->assertSee('Sommerfest auf dem Schulhof', false);

        $this->get('/galerie/'.$album->slug)
            ->assertOk()
            ->assertSee('"@type":"ImageGallery"', false)
            ->assertSee('Einschulung 2026 – Fotogalerie – Mühlmattenschule', false);
    }

    /**
     * Prüft, dass die XML-Sitemap <loc> und stabile <lastmod>-Werte (ohne now(), changefreq, priority) enthält
     * und Entwürfe sowie nicht freigegebene Alben ausschließt.
     */
    public function test_sitemap_xml_has_stable_lastmod_without_changefreq_priority_and_excludes_drafts(): void
    {
        $publishedPost = Post::factory()->create([
            'slug' => 'veroeffentlichter-beitrag',
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        $draftPost = Post::factory()->create([
            'slug' => 'geheimer-entwurf',
            'status' => PublishStatus::Draft,
        ]);

        Page::query()->create([
            'title' => 'Ganztagsschule',
            'slug' => 'ganztagsschule',
            'section' => 'schulleben',
            'menu_order' => 1,
            'content' => [],
            'status' => PublishStatus::Published,
        ]);

        $firstResponse = $this->get('/sitemap.xml');

        $firstResponse->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<lastmod>', false)
            ->assertDontSee('<changefreq>', false)
            ->assertDontSee('<priority>', false)
            ->assertSee('/aktuelles/'.$publishedPost->slug, false)
            ->assertSee('/schulleben/ganztagsschule', false)
            ->assertDontSee($draftPost->slug, false);

        $firstXml = (string) $firstResponse->getContent();

        $this->travel(3)->days();

        $secondResponse = $this->get('/sitemap.xml');
        $secondResponse->assertOk();
        $secondXml = (string) $secondResponse->getContent();

        $this->assertSame($firstXml, $secondXml);
    }

    /**
     * Prüft, dass das ElementarySchool-JSON-LD ein PNG-Logo (>= 112px, kein SVG) verwendet
     * und Telefonnummer, Adresse (PLZ/Ort) sowie Geo-Koordinaten dynamisch aus den Schuleinstellungen liest.
     */
    public function test_school_schema_uses_png_logo_and_derives_contact_and_geo_from_settings(): void
    {
        Setting::setValue('school', [
            'street' => 'Musterstraße 12',
            'zip_city' => '79111 Freiburg-Hochdorf',
            'phone' => '07665 998877',
            'fax' => '07665 998800',
            'geo_latitude' => 48.1234,
            'geo_longitude' => 7.8765,
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $html = (string) $response->getContent();
        $matched = preg_match(
            '/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s',
            $html,
            $matches
        );

        $this->assertSame(1, $matched);

        /** @var array{'@context': string, '@graph': list<array<string, mixed>>} $decoded */
        $decoded = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('https://schema.org', $decoded['@context']);

        $schoolNodes = array_values(array_filter(
            $decoded['@graph'],
            static fn (array $node): bool => ($node['@type'] ?? null) === 'ElementarySchool'
        ));

        $this->assertCount(1, $schoolNodes);
        $schoolNode = $schoolNodes[0];

        $this->assertStringEndsWith('/images/logo.png', (string) $schoolNode['logo']['url']);
        $this->assertStringNotContainsString('.svg', (string) $schoolNode['logo']['url']);
        $this->assertGreaterThanOrEqual(112, (int) $schoolNode['logo']['width']);
        $this->assertGreaterThanOrEqual(112, (int) $schoolNode['logo']['height']);

        $this->assertSame('+49-7665998877', $schoolNode['telephone']);
        $this->assertSame('+49-7665998800', $schoolNode['faxNumber']);
        $this->assertSame('Musterstraße 12', $schoolNode['address']['streetAddress']);
        $this->assertSame('79111', $schoolNode['address']['postalCode']);
        $this->assertSame('Freiburg-Hochdorf', $schoolNode['address']['addressLocality']);
        $this->assertSame(48.1234, $schoolNode['geo']['latitude']);
        $this->assertSame(7.8765, $schoolNode['geo']['longitude']);
    }

    /**
     * Prüft, dass Nicht-Produktionsumgebungen den HTTP-Header X-Robots-Tag: noindex, nofollow senden
     * und Produktionsumgebungen keinen X-Robots-Tag-Header erzwingen.
     */
    public function test_non_production_environment_sets_x_robots_tag_header_and_production_omits_it(): void
    {
        $nonProdResponse = $this->get('/');
        $nonProdResponse->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $originalEnv = $this->app['env'];

        try {
            $this->app->detectEnvironment(static fn (): string => 'production');

            $prodResponse = $this->get('/');
            $prodResponse->assertOk()
                ->assertHeaderMissing('X-Robots-Tag');
        } finally {
            $this->app->detectEnvironment(static fn (): string => $originalEnv);
        }
    }
}
