<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Download;
use App\Models\Event;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Stellt sicher, dass DatabaseSeeder in der Produktionsumgebung keine Demo-Benutzer,
     * keine Demo-Termine und keine Demo-Ankündigungen anlegt, jedoch alle realen Schulinhalte bewahrt.
     */
    public function test_database_seeder_skips_demo_data_and_preserves_school_content_in_production(): void
    {
        Storage::fake('public');

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->artisan('db:seed', [
                '--class' => DatabaseSeeder::class,
                '--force' => true,
            ])->assertSuccessful();
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Event::query()->count());
        $this->assertSame(0, Announcement::query()->count());

        $this->assertSame('Mühlmattenschule', Setting::getValue('school')['name'] ?? null);
        $this->assertGreaterThanOrEqual(9, Category::query()->count());
        $this->assertGreaterThanOrEqual(7, Album::query()->count());
        $this->assertGreaterThan(0, Post::query()->count());
        $this->assertGreaterThanOrEqual(9, Download::query()->count());
        $this->assertGreaterThanOrEqual(20, Person::query()->count());
        $this->assertGreaterThanOrEqual(20, Page::query()->count());
    }

    /**
     * Stellt sicher, dass auch ein direkter Aufruf von DemoDataSeeder in der Produktionsumgebung blockiert wird.
     */
    public function test_demo_data_seeder_does_nothing_in_production(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->artisan('db:seed', [
                '--class' => DemoDataSeeder::class,
                '--force' => true,
            ])->assertSuccessful();
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Event::query()->count());
        $this->assertSame(0, Announcement::query()->count());
    }

    /**
     * Stellt sicher, dass DatabaseSeeder außerhalb der Produktion weiterhin Demo-Benutzer,
     * Demo-Ankündigungen, Demo-Termine sowie reale Schulinhalte anlegt.
     */
    public function test_database_seeder_includes_demo_data_in_non_production_environments(): void
    {
        Storage::fake('public');

        $this->assertFalse(app()->isProduction());

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, User::query()->count());
        $this->assertDatabaseHas('users', ['email' => 'admin@muehlmattenschule.de']);
        $this->assertDatabaseHas('users', ['email' => 'mmsadmin@muehlmattenschule.de']);
        $this->assertDatabaseHas('users', ['email' => 'schulleitung@muehlmattenschule.de']);
        $this->assertDatabaseHas('users', ['email' => 'sekretariat@muehlmattenschule.de']);
        $this->assertDatabaseHas('users', ['email' => 'klasse2a@muehlmattenschule.de']);

        $this->assertSame(1, Announcement::query()->count());
        $this->assertSame(5, Event::query()->count());
        $this->assertGreaterThan(0, Post::query()->count());
        $this->assertGreaterThanOrEqual(20, Page::query()->count());
    }
}
