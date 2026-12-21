<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Download;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    /**
     * Erzeugt eine dynamische XML-Sitemap aller veröffentlichten Seiten, Beiträge und Fotoalben
     * mit stabilen <lastmod>-Zeitstempeln (ohne von Suchmaschinen ignorierte changefreq/priority-Tags).
     */
    public function __invoke(): Response
    {
        $latestPostAt = Post::query()->published()->max('updated_at');
        $latestAlbumAt = Album::query()->published()->max('updated_at');
        $latestEventAt = Event::query()->where('is_published', true)->max('updated_at');
        $latestDownloadAt = Download::query()->where('is_published', true)->max('updated_at');
        $latestSettingAt = Setting::query()->max('updated_at');
        $fallbackIso = Carbon::create(2026, 11, 17, 12, 0, 0, 'Europe/Berlin')->toAtomString();

        $formatLastmod = static fn (mixed $timestamp): string => $timestamp
            ? (string) Carbon::parse((string) $timestamp)->toAtomString()
            : $fallbackIso;

        /** @var list<array{loc: string, lastmod: string}> $entries */
        $entries = [
            [
                'loc' => url('/'),
                'lastmod' => $formatLastmod($latestPostAt),
            ],
            [
                'loc' => url('/aktuelles'),
                'lastmod' => $formatLastmod($latestPostAt),
            ],
            [
                'loc' => url('/termine'),
                'lastmod' => $formatLastmod($latestEventAt),
            ],
            [
                'loc' => url('/galerie'),
                'lastmod' => $formatLastmod($latestAlbumAt),
            ],
            [
                'loc' => url('/downloads'),
                'lastmod' => $formatLastmod($latestDownloadAt),
            ],
            [
                'loc' => url('/kontakt'),
                'lastmod' => $formatLastmod($latestSettingAt),
            ],
            [
                'loc' => url('/impressum'),
                'lastmod' => $fallbackIso,
            ],
            [
                'loc' => url('/datenschutz'),
                'lastmod' => $fallbackIso,
            ],
        ];

        foreach (Page::query()->published()->orderBy('menu_order')->get(['section', 'slug', 'updated_at']) as $page) {
            $entries[] = [
                'loc' => url("/{$page->section}/{$page->slug}"),
                'lastmod' => $page->updated_at?->toAtomString() ?? $fallbackIso,
            ];
        }

        foreach (Post::query()->published()->orderByDesc('published_at')->get(['slug', 'published_at', 'updated_at']) as $post) {
            $entries[] = [
                'loc' => url("/aktuelles/{$post->slug}"),
                'lastmod' => ($post->updated_at ?? $post->published_at)?->toAtomString() ?? $fallbackIso,
            ];
        }

        foreach (Album::query()->published()->orderByDesc('event_date')->get(['slug', 'published_at', 'updated_at']) as $album) {
            $entries[] = [
                'loc' => url("/galerie/{$album->slug}"),
                'lastmod' => ($album->updated_at ?? $album->published_at)?->toAtomString() ?? $fallbackIso,
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($entries as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1);
            $lastmod = htmlspecialchars($entry['lastmod'], ENT_XML1);

            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
