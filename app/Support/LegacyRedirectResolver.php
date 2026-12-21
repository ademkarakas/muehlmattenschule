<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Category;
use App\Models\LegacyRedirect;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\Request;

class LegacyRedirectResolver
{
    /**
     * Statische Fallback-Zuordnungen für bekannte WordPress-Seitenpfade,
     * damit Weiterleitungen auch ohne vorheriges Seeding der Redirect-Tabelle funktionieren.
     *
     * @var array<string, string>
     */
    public const STATIC_PAGE_REDIRECTS = [
        '/unsere-schule' => '/unsere-schule/schulportrait',
        '/schulportrait' => '/unsere-schule/schulportrait',
        '/schulleitung-und-verwaltung' => '/unsere-schule/schulleitung-und-verwaltung',
        '/schulleitung' => '/unsere-schule/schulleitung-und-verwaltung',
        '/kollegium' => '/unsere-schule/kollegium',
        '/unsere-klassen' => '/unsere-schule/unsere-klassen',
        '/klassen' => '/unsere-schule/unsere-klassen',
        '/schulsozialarbeit' => '/unsere-schule/schulsozialarbeit',
        '/elternbeirat' => '/unsere-schule/elternbeirat',
        '/aufgaben-des-elternbeirats' => '/unsere-schule/aufgaben-des-elternbeirats',
        '/unsere-schule/elternbeirat/aufgaben-des-elternbeirats' => '/unsere-schule/aufgaben-des-elternbeirats',
        '/aktivitaeten' => '/unsere-schule/aktivitaeten-des-elternbeirats',
        '/aktivitaeten-des-elternbeirats' => '/unsere-schule/aktivitaeten-des-elternbeirats',
        '/unsere-schule/elternbeirat/aktivitaeten' => '/unsere-schule/aktivitaeten-des-elternbeirats',
        '/foerderverein' => '/unsere-schule/foerderverein',
        '/crosslauf' => '/unsere-schule/crosslauf',
        '/unsere-schule/foerderverein/crosslauf' => '/unsere-schule/crosslauf',
        '/hochschulpartnerschule' => '/unsere-schule/hochschulpartnerschule',
        '/unterrichtszeiten' => '/unsere-schule/unterrichtszeiten',
        '/konzepte-projekte' => '/konzepte-projekte/leitbild',
        '/leitbild' => '/konzepte-projekte/leitbild',
        '/leitbild-2' => '/konzepte-projekte/leitbild',
        '/konzepte-projekte/leitbild-2' => '/konzepte-projekte/leitbild',
        '/so-ist-es-bei-uns' => '/konzepte-projekte/so-ist-es-bei-uns',
        '/klassenrat' => '/konzepte-projekte/klassenrat',
        '/patenschaft-simbabwe' => '/konzepte-projekte/patenschaft-simbabwe',
        '/patenschaft-zimbabwe' => '/konzepte-projekte/patenschaft-simbabwe',
        '/konzepte-projekte/patenschaft-zimbabwe' => '/konzepte-projekte/patenschaft-simbabwe',
        '/biss-transfer-und-inklusion' => '/konzepte-projekte/biss-transfer-und-inklusion',
        '/biss-transfer' => '/konzepte-projekte/biss-transfer-und-inklusion',
        '/inklusion' => '/konzepte-projekte/biss-transfer-und-inklusion',
        '/angebote' => '/angebote/schulkindbetreuung',
        '/betreuung' => '/angebote/schulkindbetreuung',
        '/schulkindbetreuung' => '/angebote/schulkindbetreuung',
        '/arbeitsgemeinschaften' => '/angebote/arbeitsgemeinschaften',
        '/ags' => '/angebote/arbeitsgemeinschaften',
        '/lesepatenschaften' => '/angebote/lesepatenschaften',
        '/bibfit' => '/angebote/bibfit',
        '/der-bibfit-lesekompass-fuer-die-1-und-2-grundschulklasse' => '/angebote/bibfit',
        '/angebote/der-bibfit-lesekompass-fuer-die-1-und-2-grundschulklasse' => '/angebote/bibfit',
        '/kooperationen' => '/angebote/kooperationen',
        '/schulwegeplan' => '/angebote/schulwegeplan',
        '/aktuelles-und-termine' => '/aktuelles',
        '/archivierte-beitraege' => '/aktuelles',
        '/elternbriefe' => '/downloads',
        '/formulare' => '/downloads',
        '/20-jahre-muehlmattenschule' => '/unsere-schule/schulportrait',
        '/wir-sind-offline' => '/',
        '/6-2' => '/',
    ];

    /**
     * Löst alte WordPress-Query-Parameter (?p=ID oder ?page_id=ID) auf der Startseite auf.
     *
     * @return array{target: string, status: int}|null
     */
    public function resolveQueryRedirect(Request $request): ?array
    {
        if (LegacyRedirect::normalizePath($request->getPathInfo()) !== '/') {
            return null;
        }

        $postId = $this->extractPositiveIntQuery($request, 'p');
        if ($postId !== null) {
            $redirect = LegacyRedirect::findBySource('/', 'p='.$postId);
            if ($redirect !== null) {
                $redirect->recordHit();

                return [
                    'target' => $redirect->target_path,
                    'status' => $redirect->status_code,
                ];
            }

            $post = Post::query()
                ->published()
                ->find($postId);

            if ($post !== null) {
                return [
                    'target' => '/aktuelles/'.$post->slug,
                    'status' => 301,
                ];
            }
        }

        $pageId = $this->extractPositiveIntQuery($request, 'page_id');
        if ($pageId !== null) {
            $redirect = LegacyRedirect::findBySource('/', 'page_id='.$pageId);
            if ($redirect !== null) {
                $redirect->recordHit();

                return [
                    'target' => $redirect->target_path,
                    'status' => $redirect->status_code,
                ];
            }

            $page = Page::query()
                ->published()
                ->find($pageId);

            if ($page !== null && is_string($page->section) && $page->section !== '') {
                return [
                    'target' => '/'.$page->section.'/'.$page->slug,
                    'status' => 301,
                ];
            }
        }

        return null;
    }

    /**
     * Löst alte WordPress-Upload-Pfade (/wp-content/uploads/...) auf lokale Dateien unter /files/school/
     * bzw. /images/school/ oder für nicht mehr vorhandene PDFs auf /downloads auf.
     *
     * @return array{target: string, status: int}|null
     */
    public function resolveUploadRedirect(Request $request): ?array
    {
        $rawPath = rawurldecode($request->getPathInfo());
        $normalizedPath = LegacyRedirect::normalizePath($rawPath);

        if (! str_starts_with($normalizedPath, '/wp-content/uploads/')) {
            return null;
        }

        $redirect = LegacyRedirect::findBySource($normalizedPath);
        if ($redirect !== null) {
            $redirect->recordHit();

            return [
                'target' => $redirect->target_path,
                'status' => $redirect->status_code,
            ];
        }

        // Dynamische Zuordnung: /wp-content/uploads/YYYY/MM/Dateiname.pdf -> /files/school/YYYY-MM-Dateiname.pdf
        if (preg_match('#^/wp-content/uploads/(\d{4})/(\d{2})/([^/]+)$#i', $rawPath, $matches) === 1) {
            $year = $matches[1];
            $month = $matches[2];
            $filename = $matches[3];

            $datedMatch = $this->findSchoolFileCaseInsensitive($year.'-'.$month.'-'.$filename);
            if ($datedMatch !== null) {
                return [
                    'target' => '/files/school/'.$datedMatch,
                    'status' => 301,
                ];
            }

            $directMatch = $this->findSchoolFileCaseInsensitive($filename);
            if ($directMatch !== null) {
                return [
                    'target' => '/files/school/'.$directMatch,
                    'status' => 301,
                ];
            }
        }

        // Unbekannte PDF-Dokumente aus alten Elternbriefen auf die Download-Übersicht umleiten
        if (str_ends_with($normalizedPath, '.pdf')) {
            return [
                'target' => '/downloads',
                'status' => 301,
            ];
        }

        return null;
    }

    /**
     * Löst alle nicht von regulären Routen getroffenen Alt-URLs (DB-Tabelle, statische Seiten,
     * Kategorien, Uploads, Datums-Permalinks, Beitrags- und Seiten-Slugs) per HTTP 301 auf.
     *
     * @return array{target: string, status: int}|null
     */
    public function resolveFallbackRedirect(Request $request): ?array
    {
        $normalizedPath = LegacyRedirect::normalizePath($request->getPathInfo());

        // 1. Exakte Suche in der legacy_redirects-Tabelle (eindeutiger Index auf source_key)
        $dbRedirect = LegacyRedirect::findBySource($normalizedPath);
        if ($dbRedirect !== null && ! $this->isSelfRedirect($normalizedPath, $dbRedirect->target_path)) {
            $dbRedirect->recordHit();

            return [
                'target' => $dbRedirect->target_path,
                'status' => $dbRedirect->status_code,
            ];
        }

        // 2. Statische Fallback-Zuordnung bekannter Alt-Seiten
        if (isset(self::STATIC_PAGE_REDIRECTS[$normalizedPath])) {
            $target = self::STATIC_PAGE_REDIRECTS[$normalizedPath];
            if (! $this->isSelfRedirect($normalizedPath, $target)) {
                return [
                    'target' => $target,
                    'status' => 301,
                ];
            }
        }

        // 3. Alte WordPress-Upload-Pfade (/wp-content/uploads/...)
        if (str_starts_with($normalizedPath, '/wp-content/uploads/')) {
            return $this->resolveUploadRedirect($request);
        }

        // 4. Alte WordPress-Kategorie-Archive: /category/{slug} oder /category/{slug}/page/{n}
        if (preg_match('#^/category/([a-z0-9\-]+)(?:/page/\d+)?$#', $normalizedPath, $matches) === 1) {
            $slug = $matches[1];
            if ($slug === 'alle-beitraege') {
                return [
                    'target' => '/aktuelles',
                    'status' => 301,
                ];
            }

            if (Category::query()->where('slug', $slug)->exists()) {
                return [
                    'target' => '/aktuelles?kategorie='.$slug,
                    'status' => 301,
                ];
            }

            return [
                'target' => '/aktuelles',
                'status' => 301,
            ];
        }

        // 5. Alte WordPress-Beitrags-Permalinks: /YYYY/MM/slug, /YYYY/MM/DD/slug oder /slug
        if (preg_match('#^/(?:\d{4}/\d{2}/(?:\d{2}/)?)?([a-z0-9\-]+)$#', $normalizedPath, $matches) === 1) {
            $candidateSlug = $matches[1];

            $postExists = Post::query()
                ->published()
                ->where('slug', $candidateSlug)
                ->exists();

            if ($postExists) {
                return [
                    'target' => '/aktuelles/'.$candidateSlug,
                    'status' => 301,
                ];
            }
        }

        // 6. Ein-Segment-Seiten-Slugs (z. B. /schulportrait -> /unsere-schule/schulportrait)
        if (preg_match('#^/([a-z0-9\-]+)$#', $normalizedPath, $matches) === 1) {
            $candidateSlug = $matches[1];
            $page = Page::query()
                ->published()
                ->where('slug', $candidateSlug)
                ->first(['section', 'slug']);

            if ($page !== null && is_string($page->section) && $page->section !== '') {
                $target = '/'.$page->section.'/'.$page->slug;
                if (! $this->isSelfRedirect($normalizedPath, $target)) {
                    return [
                        'target' => $target,
                        'status' => 301,
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Liest einen positiven ganzzahligen Query-Parameter sicher aus.
     */
    private function extractPositiveIntQuery(Request $request, string $param): ?int
    {
        if (! $request->query->has($param)) {
            return null;
        }

        $raw = $request->query->get($param);
        if (! is_scalar($raw)) {
            return null;
        }

        $value = trim((string) $raw);
        if (preg_match('/^[1-9]\d*$/', $value) !== 1) {
            return null;
        }

        return (int) $value;
    }

    /**
     * Sucht case-insensitiv nach einer vorhandenen Datei in public/files/school/.
     */
    private function findSchoolFileCaseInsensitive(string $expectedFilename): ?string
    {
        $directory = public_path('files/school');
        if (! is_dir($directory)) {
            return null;
        }

        $exactPath = $directory.DIRECTORY_SEPARATOR.$expectedFilename;
        if (is_file($exactPath)) {
            return $expectedFilename;
        }

        $lowerExpected = strtolower($expectedFilename);
        $entries = scandir($directory);
        if (! is_array($entries)) {
            return null;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            if (strtolower($entry) === $lowerExpected && is_file($directory.DIRECTORY_SEPARATOR.$entry)) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Verhindert Endlosschleifen, falls Quelle und Ziel identisch sind.
     */
    private function isSelfRedirect(string $normalizedSourcePath, string $targetPath): bool
    {
        if (str_contains($targetPath, '?')) {
            return false;
        }

        return LegacyRedirect::normalizePath($targetPath) === $normalizedSourcePath;
    }
}
