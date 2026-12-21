<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PersonGroup;
use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Download;
use App\Models\Event;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SearchHardeningTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prüft, dass überlange Suchanfragen (10.000 Zeichen) sauber auf maximal 100 Zeichen gekürzt werden.
     */
    public function test_overlong_search_query_is_truncated_to_100_characters(): void
    {
        $longQuery = str_repeat('a', 10000);

        $this->get('/suche?q='.$longQuery)
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('search/index')
                ->where('query', fn (string $value): bool => mb_strlen($value) === 100)
                ->where('totalCount', 0)
            );
    }

    /**
     * Prüft, dass SQL-LIKE-Wildcards (%, _) maskiert werden und keine beliebigen Einträge zurückliefern.
     */
    public function test_like_wildcards_are_escaped_and_do_not_match_arbitrary_records(): void
    {
        $category = Category::factory()->create([
            'name' => 'Schulleben',
            'slug' => 'schulleben',
        ]);

        Post::factory()->create([
            'title' => 'Sommerfest auf dem Schulhof',
            'slug' => 'sommerfest-auf-dem-schulhof',
            'excerpt' => 'Ein schöner Nachmittag für alle Kinder.',
            'body' => '<p>Alle Familien sind herzlich eingeladen.</p>',
            'category_id' => $category->id,
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        Post::factory()->create([
            'title' => '100% Ökostrom auf dem Schuldach',
            'slug' => '100-prozent-oekostrom',
            'excerpt' => 'Nachhaltige Energieversorgung.',
            'body' => '<p>Unsere Solaranlage liefert sauberen Strom.</p>',
            'category_id' => $category->id,
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        Page::query()->create([
            'title' => 'Unser Leitbild',
            'slug' => 'leitbild',
            'section' => 'unsere-schule',
            'menu_group' => 'Profil',
            'menu_order' => 1,
            'summary' => 'Gemeinsam lernen und leben.',
            'content' => [],
            'status' => PublishStatus::Published,
        ]);

        Event::factory()->create([
            'title' => 'Einschulungsfeier',
            'starts_at' => now()->addDays(5),
            'is_published' => true,
        ]);

        Download::query()->create([
            'title' => 'Materialliste Klasse 1',
            'category' => 'Formulare',
            'description' => 'Übersicht für Schulanfänger.',
            'is_published' => true,
        ]);

        Person::query()->create([
            'name' => 'Anna Beispiel',
            'role_title' => 'Klassenlehrerin',
            'class_name' => '1a',
            'group' => PersonGroup::Kollegium,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        foreach (['%', '%%', '____'] as $wildcardQuery) {
            $this->get('/suche?q='.urlencode($wildcardQuery))
                ->assertOk()
                ->assertInertia(fn (Assert $page): Assert => $page
                    ->component('search/index')
                    ->where('totalCount', 0)
                    ->has('results.posts', 0)
                    ->has('results.pages', 0)
                    ->has('results.events', 0)
                    ->has('results.downloads', 0)
                    ->has('results.people', 0)
                );
        }

        // Literal % in a search query should still match records that actually contain "%"
        $this->get('/suche?q='.urlencode('100%'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('search/index')
                ->where('totalCount', 1)
                ->has('results.posts', 1)
                ->where('results.posts.0.slug', '100-prozent-oekostrom')
            );
    }

    /**
     * Prüft, dass der dedizierte Rate-Limiter für /suche 30 Anfragen pro Minute erlaubt
     * und die 31. Anfrage mit HTTP 429 ablehnt.
     */
    public function test_search_route_is_rate_limited_to_30_requests_per_minute(): void
    {
        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->get('/suche?q=Test')->assertOk();
        }

        $this->get('/suche?q=Test')->assertTooManyRequests();
    }
}
