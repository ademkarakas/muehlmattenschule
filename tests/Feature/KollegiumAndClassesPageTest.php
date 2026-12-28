<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PersonGroup;
use App\Enums\PublishStatus;
use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KollegiumAndClassesPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prüft, dass die Seite „Kollegium“ mit allen aktiven Personengruppen erfolgreich gerendert wird.
     */
    public function test_kollegium_page_renders_with_active_people_across_groups(): void
    {
        Page::query()->create([
            'title' => 'Kollegium',
            'slug' => 'kollegium',
            'section' => 'unsere-schule',
            'menu_order' => 3,
            'summary' => 'Das pädagogische Team der Mühlmattenschule Freiburg-Hochdorf.',
            'content' => [
                [
                    'type' => 'image_banner',
                    'data' => [
                        'image_url' => '/images/school/Kollegium_2026.jpg',
                        'caption' => 'Das Kollegium der Mühlmattenschule Freiburg-Hochdorf',
                    ],
                ],
                [
                    'type' => 'rich_text',
                    'data' => [
                        'heading' => 'Kollegium',
                        'body' => '<p>Unser Team arbeitet Hand in Hand.</p>',
                    ],
                ],
                [
                    'type' => 'people_list',
                    'data' => [
                        'heading' => 'Schulleitung',
                        'group' => PersonGroup::Schulleitung->value,
                    ],
                ],
                [
                    'type' => 'people_list',
                    'data' => [
                        'heading' => 'Klassen- und Fachlehrkräfte',
                        'group' => PersonGroup::Kollegium->value,
                    ],
                ],
            ],
            'status' => PublishStatus::Published,
        ]);

        Person::query()->create([
            'name' => 'Diana Blum',
            'role_title' => 'Rektorin / Schulleiterin',
            'group' => PersonGroup::Schulleitung,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Person::query()->create([
            'name' => 'Raimund Früh',
            'role_title' => 'Klassenlehrer',
            'class_name' => 'Klasse 1a · Chamäleonklasse',
            'group' => PersonGroup::Kollegium,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Person::query()->create([
            'name' => 'Inaktive Lehrkraft',
            'role_title' => 'Ehemalig',
            'group' => PersonGroup::Kollegium,
            'is_active' => false,
            'sort_order' => 3,
        ]);

        $response = $this->get('/unsere-schule/kollegium');

        $response->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('pages/show')
                ->where('page.slug', 'kollegium')
                ->has('people', 2)
                ->where('people.0.name', 'Diana Blum')
                ->where('people.1.className', 'Klasse 1a · Chamäleonklasse')
            );
    }

    /**
     * Prüft, dass die Seite „Unsere Klassen“ alle aktiven Lehrkräfte inklusive klassenleitender Schulleitung bereitstellt.
     */
    public function test_unsere_klassen_page_renders_with_class_assignments(): void
    {
        Page::query()->create([
            'title' => 'Unsere Klassen',
            'slug' => 'unsere-klassen',
            'section' => 'unsere-schule',
            'menu_order' => 4,
            'summary' => 'Zehn Grundschulklassen (1a–4b) mit eigenen Klassentieren.',
            'content' => [
                [
                    'type' => 'rich_text',
                    'data' => [
                        'heading' => 'Unsere Klassen',
                        'body' => '<p>Zehn Grundschulklassen in den Jahrgangsstufen 1 bis 4.</p>',
                    ],
                ],
                [
                    'type' => 'people_list',
                    'data' => [
                        'heading' => 'Unsere Klassen- und Fachlehrkräfte im Überblick',
                        'group' => PersonGroup::Kollegium->value,
                    ],
                ],
            ],
            'status' => PublishStatus::Published,
        ]);

        Person::query()->create([
            'name' => 'Sabine Caputo',
            'role_title' => 'Konrektorin',
            'class_name' => 'Klasse 2a · Bienenklasse',
            'group' => PersonGroup::Schulleitung,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Person::query()->create([
            'name' => 'Daniela Bayer',
            'role_title' => 'Klassenlehrerin',
            'class_name' => 'Klasse 2a · Bienenklasse',
            'group' => PersonGroup::Kollegium,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Person::query()->create([
            'name' => 'Julia Marquardt',
            'role_title' => 'Fachlehrerin',
            'class_name' => null,
            'group' => PersonGroup::Kollegium,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $response = $this->get('/unsere-schule/unsere-klassen');

        $response->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('pages/show')
                ->where('page.slug', 'unsere-klassen')
                ->has('people', 3)
                ->where('people.0.name', 'Sabine Caputo')
                ->where('people.0.className', 'Klasse 2a · Bienenklasse')
                ->where('people.1.name', 'Daniela Bayer')
                ->where('people.2.className', null)
            );
    }
}
