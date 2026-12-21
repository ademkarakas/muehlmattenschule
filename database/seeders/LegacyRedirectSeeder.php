<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LegacyRedirect;
use App\Models\Page;
use App\Models\Post;
use App\Support\LegacyRedirectResolver;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class LegacyRedirectSeeder extends Seeder
{
    /**
     * Reservierte Top-Level-Pfade der neuen Website, die niemals von Beitrags-Slugs überschrieben werden dürfen.
     *
     * @var list<string>
     */
    private const RESERVED_ROOT_PATHS = [
        '/',
        '/admin',
        '/aktuelles',
        '/angebote',
        '/datenschutz',
        '/downloads',
        '/galerie',
        '/impressum',
        '/kontakt',
        '/konzepte-projekte',
        '/schulleben',
        '/sitemap.xml',
        '/suche',
        '/termine',
        '/termine.ics',
        '/unsere-schule',
        '/up',
    ];

    /**
     * Befüllt die Tabelle legacy_redirects idempotent mit sämtlichen bekannten WordPress-Alt-URLs:
     * alte Seiten-Slugs, Kategorien, Datums- & Beitrags-Permalinks, ?p=ID / ?page_id=ID sowie /wp-content/uploads/.
     */
    public function run(): void
    {
        $now = now();
        /** @var array<string, array{source_key: string, source_path: string, source_query: string|null, target_path: string, status_code: int, created_at: Carbon, updated_at: Carbon}> $rows */
        $rows = [];

        $addRedirect = static function (string $sourcePath, string $targetPath, ?string $sourceQuery = null, int $statusCode = 301) use (&$rows, $now): void {
            $normalizedPath = LegacyRedirect::normalizePath($sourcePath);
            $normalizedQuery = LegacyRedirect::normalizeQuery($sourceQuery);
            $sourceKey = LegacyRedirect::buildSourceKey($normalizedPath, $normalizedQuery);

            if ($normalizedQuery === null && ! str_contains($targetPath, '?') && LegacyRedirect::normalizePath($targetPath) === $normalizedPath) {
                return;
            }

            $rows[$sourceKey] = [
                'source_key' => $sourceKey,
                'source_path' => $normalizedPath,
                'source_query' => $normalizedQuery,
                'target_path' => $targetPath,
                'status_code' => $statusCode,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        };

        // 1. Alte Seiten-Slugs und verschachtelte WordPress-Seitenpfade
        foreach (LegacyRedirectResolver::STATIC_PAGE_REDIRECTS as $legacyPath => $targetPath) {
            $addRedirect($legacyPath, $targetPath);
        }

        // 2. WordPress-Kategorie-Archive (/category/<slug>)
        $categoryRedirects = [
            '/category/alle-beitraege' => '/aktuelles',
            '/category/elterninfos' => '/aktuelles?kategorie=elterninfos',
            '/category/ferienkalender' => '/aktuelles?kategorie=ferienkalender',
            '/category/klasse-4a' => '/aktuelles?kategorie=klasse-4a',
            '/category/klasse-4b' => '/aktuelles?kategorie=klasse-4b',
            '/category/konzept-didaktik' => '/aktuelles?kategorie=konzept-didaktik',
            '/category/schulfeste-feiern' => '/aktuelles?kategorie=schulfeste-feiern',
            '/category/schulleben' => '/aktuelles?kategorie=schulleben',
            '/category/sport' => '/aktuelles?kategorie=sport',
            '/category/allgemein' => '/aktuelles',
            '/category/uncategorized' => '/aktuelles',
        ];

        foreach ($categoryRedirects as $legacyPath => $targetPath) {
            $addRedirect($legacyPath, $targetPath);
        }

        // 3. Sämtliche 179 WordPress-Beiträge aus wp_posts_verbatim.json (/YYYY/MM/slug, /YYYY/MM/DD/slug, /slug)
        $verbatimPostsPath = __DIR__.'/data/wp_posts_verbatim.json';
        if (is_file($verbatimPostsPath)) {
            /** @var array<int, array<string, mixed>> $verbatimPosts */
            $verbatimPosts = (array) json_decode((string) file_get_contents($verbatimPostsPath), true);

            foreach ($verbatimPosts as $postData) {
                $slug = isset($postData['slug']) && is_string($postData['slug']) ? trim($postData['slug']) : '';
                if ($slug === '') {
                    continue;
                }

                $target = '/aktuelles/'.$slug;
                $publishedAt = isset($postData['published_at']) && is_string($postData['published_at'])
                    ? $postData['published_at']
                    : '';

                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $publishedAt, $dateMatches) === 1) {
                    $year = $dateMatches[1];
                    $month = $dateMatches[2];
                    $day = $dateMatches[3];

                    $addRedirect(sprintf('/%s/%s/%s', $year, $month, $slug), $target);
                    $addRedirect(sprintf('/%s/%s/%s/%s', $year, $month, $day, $slug), $target);
                }

                $rootSlugPath = '/'.strtolower($slug);
                if (! in_array($rootSlugPath, self::RESERVED_ROOT_PATHS, true) && ! isset(LegacyRedirectResolver::STATIC_PAGE_REDIRECTS[$rootSlugPath])) {
                    $addRedirect($rootSlugPath, $target);
                }
            }
        }

        // 4. WordPress-ID-Permalinks (/?p=ID für Beiträge und /?page_id=ID für Seiten)
        Post::query()
            ->published()
            ->orderBy('id')
            ->get(['id', 'slug'])
            ->each(static function (Post $post) use ($addRedirect): void {
                $addRedirect('/', '/aktuelles/'.$post->slug, 'p='.$post->id);
            });

        Page::query()
            ->published()
            ->orderBy('id')
            ->get(['id', 'section', 'slug'])
            ->each(static function (Page $page) use ($addRedirect): void {
                if (is_string($page->section) && $page->section !== '') {
                    $addRedirect('/', '/'.$page->section.'/'.$page->slug, 'page_id='.$page->id);
                }
            });

        // 5. Alte WordPress-Upload-Dateien (/wp-content/uploads/YYYY/MM/Datei.pdf -> /files/school/...)
        $schoolFilesDir = public_path('files/school');
        if (is_dir($schoolFilesDir)) {
            $entries = scandir($schoolFilesDir);
            if (is_array($entries)) {
                foreach ($entries as $filename) {
                    if ($filename === '.' || $filename === '..' || ! is_file($schoolFilesDir.DIRECTORY_SEPARATOR.$filename)) {
                        continue;
                    }

                    if (preg_match('/^(\d{4})-(\d{2})-(.+)$/', $filename, $fileMatches) === 1) {
                        $legacyUploadPath = sprintf('/wp-content/uploads/%s/%s/%s', $fileMatches[1], $fileMatches[2], $fileMatches[3]);
                        $addRedirect($legacyUploadPath, '/files/school/'.$filename);
                    }
                }
            }
        }

        // Bekannte umbenannte PDF-Downloads und Alt-Bilder aus /wp-content/uploads/
        $namedUploadRedirects = [
            '/wp-content/uploads/2024/07/Ferienplan-2024-25.pdf' => '/files/school/Ferienplan-2024-25.pdf',
            '/wp-content/uploads/2023/07/Beitrittserklaerung-Foerderverein-MMS.pdf' => '/files/school/Beitrittserklaerung-Foerderverein-MMS.pdf',
            '/wp-content/uploads/2022/02/Stay-Informed-Elterninfo.pdf' => '/files/school/Stay-Informed-Elterninfo.pdf',
            '/wp-content/uploads/2022/02/Schul-App-Infoblatt.pdf' => '/files/school/2022-02-Schul-App-Infoblatt.pdf',
            '/wp-content/uploads/2022/09/Elternflyer-EU-Schulprogramm.pdf' => '/files/school/Elternflyer-EU-Schulprogramm.pdf',
            '/wp-content/uploads/2018/10/Schulwegeplan-Hochdorf-Karte.pdf' => '/files/school/Schulwegeplan-Hochdorf-Karte.pdf',
            '/wp-content/uploads/2018/10/Schulwegeplan-Hochdorf-Regeln.pdf' => '/files/school/Schulwegeplan-Hochdorf-Regeln.pdf',
            '/wp-content/uploads/2019/10/Gesamtelternbeiratssitzung-Leitfaden.pdf' => '/files/school/Gesamtelternbeiratssitzung-Leitfaden.pdf',
            '/wp-content/uploads/2019/10/Elternbeiratssitzung-Kurzprotokoll.pdf' => '/files/school/Elternbeiratssitzung-Kurzprotokoll.pdf',
            '/wp-content/uploads/2014/09/leitbild.jpg' => '/images/school/leitbild-schema.jpg',
            '/wp-content/uploads/2014/10/bibfit_1.jpg' => '/images/school/bibfit-buecherei.jpg',
            '/wp-content/uploads/2014/10/kinderinrosedale_mitc.jpg' => '/images/school/rosedale-kinder-afrika.jpg',
            '/wp-content/uploads/2014/10/kindertrommelnfuerrosedale.png' => '/images/school/rosedale-trommeln.png',
            '/wp-content/uploads/2014/10/cache_2414322075.jpg' => '/images/school/klassenrat-symbol.jpg',
            '/wp-content/uploads/2014/09/unsere-schule_innen.jpg' => '/images/school/unsere-schule-innen.jpg',
            '/wp-content/uploads/2014/09/unsere-schule_umgegend_mit_c.jpg' => '/images/school/unsere-schule-umgegend.jpg',
            '/wp-content/uploads/2014/09/unsere-schule_gebaeude_mit_c.jpg' => '/images/school/gebaeude-full.jpg',
            '/wp-content/uploads/2014/09/kapitel_angebote.jpg' => '/images/school/2014-09-Kapitel_Angebote.jpg',
            '/wp-content/uploads/2014/09/kapitel_5.png' => '/images/school/2014-09-kapitel_5.png',
        ];

        foreach ($namedUploadRedirects as $legacyUploadPath => $targetPath) {
            $addRedirect($legacyUploadPath, $targetPath);
        }

        foreach (array_chunk(array_values($rows), 200) as $chunk) {
            LegacyRedirect::query()->upsert(
                $chunk,
                ['source_key'],
                ['source_path', 'source_query', 'target_path', 'status_code', 'updated_at'],
            );
        }
    }
}
