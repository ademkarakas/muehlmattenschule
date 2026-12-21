<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\LegacyRedirect;
use App\Models\Page;
use App\Models\Post;
use Database\Seeders\LegacyRedirectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegacyRedirectTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prüft mindestens 50 reale WordPress-Alt-URLs aus allen 5 Mustern (/?p=ID, /?page_id=ID,
     * /YYYY/MM/slug/, /YYYY/MM/DD/slug/, /category/<slug>/, /wp-content/uploads/..., alte Seiten-Slugs)
     * auf HTTP 301 mit exakt erwartetem Location-Header.
     */
    public function test_at_least_fifty_real_legacy_wordpress_urls_redirect_with_301_and_exact_location(): void
    {
        $categories = [
            'alle-beitraege' => 'Alle Beiträge',
            'elterninfos' => 'Elterninfos',
            'ferienkalender' => 'Ferienkalender',
            'klasse-4a' => 'Klasse 4a',
            'klasse-4b' => 'Klasse 4b',
            'konzept-didaktik' => 'Konzept & Didaktik',
            'schulfeste-feiern' => 'Schulfeste & Feiern',
            'schulleben' => 'Schulleben',
            'sport' => 'Sport & Wettbewerbe',
        ];

        $categoryModels = [];
        foreach ($categories as $slug => $name) {
            $categoryModels[$slug] = Category::factory()->create([
                'name' => $name,
                'slug' => $slug,
            ]);
        }

        $seededPosts = [
            ['slug' => 'ausflug-der-4-klassen-zur-gruenholzwerkstatt-auf-dem-mundenhof', 'published_at' => '2025-02-22 21:26:41', 'cat' => 'klasse-4a'],
            ['slug' => 'elterninfo-vom-17-07-2024-im-sj23-24', 'published_at' => '2024-07-18 21:01:00', 'cat' => 'elterninfos'],
            ['slug' => 'ferienplan-schuljahr-24-25', 'published_at' => '2024-07-18 20:55:00', 'cat' => 'ferienkalender'],
            ['slug' => '25-jaehriges-dienstjubilaeum-diana-blum', 'published_at' => '2024-04-23 12:00:00', 'cat' => 'schulleben'],
            ['slug' => 'der-vorstand-des-foerdervereins-stellt-sich-vor', 'published_at' => '2024-04-23 11:00:00', 'cat' => 'schulleben'],
            ['slug' => 'fyj-stelle-sport-und-schule-fuer-das-schuljahr-24-25', 'published_at' => '2024-03-17 10:00:00', 'cat' => 'sport'],
            ['slug' => 'weihnachtliche-muehlmattenschule', 'published_at' => '2023-12-19 10:00:00', 'cat' => 'schulfeste-feiern'],
            ['slug' => 'adventsbasteln-am-12-12-2023-die-bilder', 'published_at' => '2023-12-12 10:00:00', 'cat' => 'schulleben'],
        ];

        $postModels = [];
        foreach ($seededPosts as $item) {
            $postModels[] = Post::factory()->create([
                'slug' => $item['slug'],
                'category_id' => $categoryModels[$item['cat']]->id,
                'status' => PublishStatus::Published,
                'published_at' => $item['published_at'],
            ]);
        }

        $pageModels = [
            Page::query()->create(['title' => 'Schulportrait', 'slug' => 'schulportrait', 'section' => 'unsere-schule', 'menu_order' => 1, 'content' => [], 'status' => PublishStatus::Published]),
            Page::query()->create(['title' => 'Kollegium', 'slug' => 'kollegium', 'section' => 'unsere-schule', 'menu_order' => 2, 'content' => [], 'status' => PublishStatus::Published]),
            Page::query()->create(['title' => 'Schulkindbetreuung', 'slug' => 'schulkindbetreuung', 'section' => 'angebote', 'menu_order' => 1, 'content' => [], 'status' => PublishStatus::Published]),
            Page::query()->create(['title' => 'Leitbild', 'slug' => 'leitbild', 'section' => 'konzepte-projekte', 'menu_order' => 1, 'content' => [], 'status' => PublishStatus::Published]),
        ];

        $this->seed(LegacyRedirectSeeder::class);

        $cases = [
            // 1. WordPress ?p=ID & ?page_id=ID (10 Fälle)
            '/?p='.$postModels[0]->id => '/aktuelles/ausflug-der-4-klassen-zur-gruenholzwerkstatt-auf-dem-mundenhof',
            '/?p='.$postModels[1]->id => '/aktuelles/elterninfo-vom-17-07-2024-im-sj23-24',
            '/?p='.$postModels[2]->id => '/aktuelles/ferienplan-schuljahr-24-25',
            '/?p='.$postModels[3]->id => '/aktuelles/25-jaehriges-dienstjubilaeum-diana-blum',
            '/?p='.$postModels[4]->id => '/aktuelles/der-vorstand-des-foerdervereins-stellt-sich-vor',
            '/?p='.$postModels[5]->id => '/aktuelles/fyj-stelle-sport-und-schule-fuer-das-schuljahr-24-25',
            '/?page_id='.$pageModels[0]->id => '/unsere-schule/schulportrait',
            '/?page_id='.$pageModels[1]->id => '/unsere-schule/kollegium',
            '/?page_id='.$pageModels[2]->id => '/angebote/schulkindbetreuung',
            '/?page_id='.$pageModels[3]->id => '/konzepte-projekte/leitbild',

            // 2. WordPress Datums-Permalinks /YYYY/MM/slug/ und /YYYY/MM/DD/slug/ (14 Fälle)
            '/2025/02/ausflug-der-4-klassen-zur-gruenholzwerkstatt-auf-dem-mundenhof/' => '/aktuelles/ausflug-der-4-klassen-zur-gruenholzwerkstatt-auf-dem-mundenhof',
            '/2025/02/22/ausflug-der-4-klassen-zur-gruenholzwerkstatt-auf-dem-mundenhof/' => '/aktuelles/ausflug-der-4-klassen-zur-gruenholzwerkstatt-auf-dem-mundenhof',
            '/2024/07/elterninfo-vom-17-07-2024-im-sj23-24/' => '/aktuelles/elterninfo-vom-17-07-2024-im-sj23-24',
            '/2024/07/18/elterninfo-vom-17-07-2024-im-sj23-24/' => '/aktuelles/elterninfo-vom-17-07-2024-im-sj23-24',
            '/2024/07/ferienplan-schuljahr-24-25/' => '/aktuelles/ferienplan-schuljahr-24-25',
            '/2024/07/18/ferienplan-schuljahr-24-25' => '/aktuelles/ferienplan-schuljahr-24-25',
            '/2024/04/25-jaehriges-dienstjubilaeum-diana-blum/' => '/aktuelles/25-jaehriges-dienstjubilaeum-diana-blum',
            '/2024/04/23/25-jaehriges-dienstjubilaeum-diana-blum/' => '/aktuelles/25-jaehriges-dienstjubilaeum-diana-blum',
            '/2024/04/der-vorstand-des-foerdervereins-stellt-sich-vor/' => '/aktuelles/der-vorstand-des-foerdervereins-stellt-sich-vor',
            '/2024/03/fyj-stelle-sport-und-schule-fuer-das-schuljahr-24-25/' => '/aktuelles/fyj-stelle-sport-und-schule-fuer-das-schuljahr-24-25',
            '/2023/12/weihnachtliche-muehlmattenschule/' => '/aktuelles/weihnachtliche-muehlmattenschule',
            '/2023/12/19/weihnachtliche-muehlmattenschule/' => '/aktuelles/weihnachtliche-muehlmattenschule',
            '/2023/12/adventsbasteln-am-12-12-2023-die-bilder/' => '/aktuelles/adventsbasteln-am-12-12-2023-die-bilder',
            '/2023/10/transfer-von-sprachbildung-lese-und-schreibfoerderung-biss-transfer/' => '/aktuelles/transfer-von-sprachbildung-lese-und-schreibfoerderung-biss-transfer',

            // 3. WordPress Kategorie-Archive /category/<slug>/ (10 Fälle)
            '/category/alle-beitraege/' => '/aktuelles',
            '/category/elterninfos/' => '/aktuelles?kategorie=elterninfos',
            '/category/ferienkalender/' => '/aktuelles?kategorie=ferienkalender',
            '/category/klasse-4a/' => '/aktuelles?kategorie=klasse-4a',
            '/category/klasse-4b/' => '/aktuelles?kategorie=klasse-4b',
            '/category/konzept-didaktik/' => '/aktuelles?kategorie=konzept-didaktik',
            '/category/schulfeste-feiern/' => '/aktuelles?kategorie=schulfeste-feiern',
            '/category/schulleben/' => '/aktuelles?kategorie=schulleben',
            '/category/sport/' => '/aktuelles?kategorie=sport',
            '/category/elterninfos/page/2/' => '/aktuelles?kategorie=elterninfos',

            // 4. WordPress /wp-content/uploads/... PDFs & Dateien (12 Fälle)
            '/wp-content/uploads/2015/08/Ferienplan-15-16.pdf' => '/files/school/2015-08-Ferienplan-15-16.pdf',
            '/wp-content/uploads/2016/07/Ferienplan-1617.pdf' => '/files/school/2016-07-Ferienplan-1617.pdf',
            '/wp-content/uploads/2017/09/Ferienplan17-18.pdf' => '/files/school/2017-09-Ferienplan17-18.pdf',
            '/wp-content/uploads/2018/07/Ferienplan-1819.pdf' => '/files/school/2018-07-Ferienplan-1819.pdf',
            '/wp-content/uploads/2019/07/FerienplanSJ1920.pdf' => '/files/school/2019-07-FerienplanSJ1920.pdf',
            '/wp-content/uploads/2020/07/Ferienplan-2020-21.pdf' => '/files/school/2020-07-Ferienplan-2020-21.pdf',
            '/wp-content/uploads/2022/07/Ferienplan-22-23.pdf' => '/files/school/2022-07-Ferienplan-22-23.pdf',
            '/wp-content/uploads/2023/07/Ferienplan-2023-24.pdf' => '/files/school/2023-07-Ferienplan-2023-24.pdf',
            '/wp-content/uploads/2024/07/Ferienplan-2024-25.pdf' => '/files/school/Ferienplan-2024-25.pdf',
            '/wp-content/uploads/2023/07/Beitrittserklaerung-Foerderverein-MMS.pdf' => '/files/school/Beitrittserklaerung-Foerderverein-MMS.pdf',
            '/wp-content/uploads/2014/09/leitbild.jpg' => '/images/school/leitbild-schema.jpg',
            '/wp-content/uploads/2019/01/nicht-mehr-vorhandener-elternbrief.pdf' => '/downloads',

            // 5. Alte Top-Level- und verschachtelte Seiten-Slugs (20 Fälle)
            '/unsere-schule/' => '/unsere-schule/schulportrait',
            '/schulportrait/' => '/unsere-schule/schulportrait',
            '/schulleitung-und-verwaltung/' => '/unsere-schule/schulleitung-und-verwaltung',
            '/kollegium/' => '/unsere-schule/kollegium',
            '/unsere-klassen/' => '/unsere-schule/unsere-klassen',
            '/schulsozialarbeit/' => '/unsere-schule/schulsozialarbeit',
            '/elternbeirat/' => '/unsere-schule/elternbeirat',
            '/unsere-schule/elternbeirat/aufgaben-des-elternbeirats/' => '/unsere-schule/aufgaben-des-elternbeirats',
            '/unsere-schule/elternbeirat/aktivitaeten/' => '/unsere-schule/aktivitaeten-des-elternbeirats',
            '/foerderverein/' => '/unsere-schule/foerderverein',
            '/unsere-schule/foerderverein/crosslauf/' => '/unsere-schule/crosslauf',
            '/hochschulpartnerschule/' => '/unsere-schule/hochschulpartnerschule',
            '/schulkindbetreuung/' => '/angebote/schulkindbetreuung',
            '/betreuung/' => '/angebote/schulkindbetreuung',
            '/arbeitsgemeinschaften/' => '/angebote/arbeitsgemeinschaften',
            '/lesepatenschaften/' => '/angebote/lesepatenschaften',
            '/angebote/der-bibfit-lesekompass-fuer-die-1-und-2-grundschulklasse/' => '/angebote/bibfit',
            '/konzepte-projekte/patenschaft-zimbabwe/' => '/konzepte-projekte/patenschaft-simbabwe',
            '/konzepte-projekte/leitbild-2/' => '/konzepte-projekte/leitbild',
            '/leitbild-2/' => '/konzepte-projekte/leitbild',
            '/elternbriefe/' => '/downloads',
        ];

        $this->assertGreaterThanOrEqual(50, count($cases));

        foreach ($cases as $legacyUrl => $expectedTarget) {
            $response = $this->get($legacyUrl);
            $response->assertStatus(301);
            $response->assertRedirect($expectedTarget);
        }
    }

    /**
     * Stellt sicher, dass reguläre Routen weiterhin HTTP 200 und unbekannte Pfade HTTP 404 liefern.
     */
    public function test_normal_routes_return_200_and_unknown_paths_return_404(): void
    {
        Page::query()->create([
            'title' => 'Schulportrait',
            'slug' => 'schulportrait',
            'section' => 'unsere-schule',
            'menu_order' => 1,
            'content' => [],
            'status' => PublishStatus::Published,
        ]);

        $this->seed(LegacyRedirectSeeder::class);

        $this->get('/')->assertOk();
        $this->get('/aktuelles')->assertOk();
        $this->get('/termine')->assertOk();
        $this->get('/galerie')->assertOk();
        $this->get('/downloads')->assertOk();
        $this->get('/kontakt')->assertOk();
        $this->get('/impressum')->assertOk();
        $this->get('/datenschutz')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/unsere-schule/schulportrait')->assertOk();
        $this->get('/admin/login')->assertOk();

        // Unbekannte Pfade und nicht-PDF-Dateien unter wp-content/uploads liefern regulär 404
        $this->get('/komplett-unbekannter-pfad-xyz')->assertNotFound();
        $this->get('/2024/05/dieser-beitrag-existiert-nicht')->assertNotFound();
        $this->get('/wp-content/uploads/2024/01/nicht-existent.txt')->assertNotFound();
    }

    /**
     * Prüft, dass der Trefferzähler (hits) bei DB-Weiterleitungen inkrementiert wird
     * und LegacyRedirectSeeder idempotent arbeitet.
     */
    public function test_seeder_is_idempotent_and_redirect_hits_are_counted(): void
    {
        $this->seed(LegacyRedirectSeeder::class);
        $initialCount = LegacyRedirect::query()->count();

        $this->assertGreaterThan(500, $initialCount);

        $this->seed(LegacyRedirectSeeder::class);
        $this->assertSame($initialCount, LegacyRedirect::query()->count());

        $redirect = LegacyRedirect::findBySource('/schulportrait');
        $this->assertNotNull($redirect);
        $this->assertSame(0, $redirect->hits);

        $this->get('/schulportrait/')
            ->assertStatus(301)
            ->assertRedirect('/unsere-schule/schulportrait');

        $redirect->refresh();
        $this->assertSame(1, $redirect->hits);
    }

    /**
     * Prüft, dass LegacyRedirectMiddleware auf regulären Routen keine zusätzlichen DB-Abfragen ausführt.
     */
    public function test_middleware_adds_zero_queries_to_normal_routes(): void
    {
        $this->seed(LegacyRedirectSeeder::class);

        // Cache aufwärmen
        $this->get('/kontakt')->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/kontakt')->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        foreach ($queries as $query) {
            $this->assertStringNotContainsString(
                'legacy_redirects',
                (string) ($query['query'] ?? ''),
                'Reguläre Routen dürfen keine Abfrage gegen legacy_redirects ausführen.',
            );
        }
    }
}
