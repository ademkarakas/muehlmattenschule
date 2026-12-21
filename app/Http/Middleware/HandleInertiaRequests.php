<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Announcement;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Support\SeoData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public const CACHE_KEY_NAV_PAGES = 'mms:shared:navigation_pages';

    public const CACHE_KEY_RUBRIKEN = 'mms:shared:rubriken';

    public const CACHE_KEY_ANNOUNCEMENTS = 'mms:shared:announcements';

    /**
     * Leert alle gemeinsam genutzten Navigations-, Rubriken- und Ankündigungs-Caches.
     */
    public static function clearSharedCaches(): void
    {
        Cache::forget(self::CACHE_KEY_NAV_PAGES);
        Cache::forget(self::CACHE_KEY_RUBRIKEN);
        Cache::forget(self::CACHE_KEY_ANNOUNCEMENTS);
    }

    /**
     * Das Root-Blade-Template für Inertia-Antworten.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Bestimmt die aktuelle Asset-Version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Definiert die auf allen öffentlichen Seiten gemeinsam verfügbaren Props
     * (Schulstammdaten, aktive Ankündigungen, dynamische Menüpunkte, Basis-SEO).
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $school = SeoData::schoolSettings();

        $announcements = Cache::remember(
            self::CACHE_KEY_ANNOUNCEMENTS,
            now()->addMinutes(2),
            static function (): array {
                if (! Schema::hasTable('announcements')) {
                    return [];
                }

                return Announcement::query()
                    ->currentlyVisible()
                    ->orderByDesc('level')
                    ->latest()
                    ->get(['id', 'text', 'level', 'link_url', 'link_label'])
                    ->map(fn (Announcement $item): array => [
                        'id' => $item->id,
                        'text' => $item->text,
                        'level' => $item->level->value,
                        'linkUrl' => $item->link_url,
                        'linkLabel' => $item->link_label,
                    ])
                    ->all();
            }
        );

        $navigationPages = Cache::remember(
            self::CACHE_KEY_NAV_PAGES,
            now()->addMinutes(10),
            static function (): array {
                if (! Schema::hasTable('pages')) {
                    return [];
                }

                $hasMenuGroup = Schema::hasColumn('pages', 'menu_group');

                return Page::query()
                    ->published()
                    ->orderBy('menu_order')
                    ->get($hasMenuGroup ? ['title', 'slug', 'section', 'menu_group'] : ['title', 'slug', 'section'])
                    ->groupBy('section')
                    ->map(fn ($items): array => $items->map(fn (Page $page): array => [
                        'title' => $page->title,
                        'slug' => $page->slug,
                        'section' => $page->section,
                        'menuGroup' => $hasMenuGroup ? $page->menu_group : null,
                    ])->values()->all())
                    ->all();
            }
        );

        $rubriken = Cache::remember(
            self::CACHE_KEY_RUBRIKEN,
            now()->addMinutes(5),
            static function (): array {
                $empty = [
                    'totalPosts' => 0,
                    'categories' => [],
                    'classes' => [],
                ];

                if (! Schema::hasTable('posts') || ! Schema::hasTable('categories')) {
                    return $empty;
                }

                $hasPivot = Schema::hasTable('category_post');
                $alleCat = Category::query()->where('slug', 'alle-beitraege')->first();

                if ($alleCat !== null && $hasPivot) {
                    $empty['totalPosts'] = $alleCat->allPosts()->published()->count();
                } else {
                    $empty['totalPosts'] = Post::query()->published()->count();
                }

                $empty['categories'] = Category::query()
                    ->where('slug', '!=', 'alle-beitraege')
                    ->withCount([
                        ($hasPivot ? 'allPosts' : 'posts').' as posts_count' => fn ($q) => $q->published(),
                    ])
                    ->orderBy('name')
                    ->get(['id', 'name', 'slug', 'color'])
                    ->map(fn (Category $cat): array => [
                        'name' => $cat->name,
                        'slug' => $cat->slug,
                        'color' => $cat->color,
                        'count' => (int) $cat->posts_count,
                    ])
                    ->all();

                $empty['classes'] = Post::query()
                    ->published()
                    ->whereNotNull('class_name')
                    ->where('class_name', '!=', '')
                    ->selectRaw('class_name, COUNT(*) as aggregate_count')
                    ->groupBy('class_name')
                    ->orderBy('class_name')
                    ->get()
                    ->map(fn ($row): array => [
                        'name' => (string) $row->class_name,
                        'count' => (int) $row->aggregate_count,
                    ])
                    ->all();

                return $empty;
            }
        );

        $konzepteProjekte = $navigationPages['konzepte-projekte'] ?? [];
        $angebote = $navigationPages['angebote'] ?? [];
        $schullebenLegacy = $navigationPages['schulleben'] ?? [];

        return [
            ...parent::share($request),
            'school' => $school,
            'maintenancePreview' => $school['maintenance_active'] && $request->user() !== null,
            'announcements' => $announcements,
            'navigationPages' => [
                'unsereSchule' => $navigationPages['unsere-schule'] ?? [],
                'konzepteProjekte' => $konzepteProjekte,
                'angebote' => $angebote,
                'schulleben' => [...$konzepteProjekte, ...$angebote, ...$schullebenLegacy],
            ],
            'rubriken' => $rubriken,
            'seo' => SeoData::make([
                'canonicalPath' => $request->getPathInfo(),
            ]),
        ];
    }
}
