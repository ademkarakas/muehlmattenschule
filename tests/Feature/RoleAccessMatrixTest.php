<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PersonGroup;
use App\Enums\PublishStatus;
use App\Enums\UserRole;
use App\Filament\Pages\ManageSchoolSettings;
use App\Filament\Resources\AlbumResource\Pages\EditAlbum;
use App\Filament\Resources\PostResource\Pages\EditPost;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\Album;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Download;
use App\Models\Event;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoleAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Erstellt je einen repräsentativen Datensatz für alle 9 Ressourcen.
     *
     * @return array{
     *     post: Post,
     *     album: Album,
     *     event: Event,
     *     announcement: Announcement,
     *     page: Page,
     *     person: Person,
     *     download: Download,
     *     category: Category,
     *     targetUser: User
     * }
     */
    private function createResourceRecords(User $owner): array
    {
        $category = Category::factory()->create(['name' => 'Schulleben']);

        return [
            'post' => Post::factory()->create([
                'author_id' => $owner->id,
                'category_id' => $category->id,
                'title' => 'Beispielbeitrag',
            ]),
            'album' => Album::factory()->create([
                'author_id' => $owner->id,
                'title' => 'Beispielalbum',
                'consent_confirmed' => true,
            ]),
            'event' => Event::factory()->create([
                'title' => 'Beispieltermin',
            ]),
            'announcement' => Announcement::factory()->create([
                'text' => 'Beispielankündigung',
            ]),
            'page' => Page::query()->create([
                'title' => 'Beispielseite',
                'slug' => 'beispielseite',
                'section' => 'unsere-schule',
                'menu_order' => 1,
                'status' => PublishStatus::Published,
                'content' => [],
            ]),
            'person' => Person::query()->create([
                'name' => 'Max Mustermann',
                'role_title' => 'Lehrkraft',
                'group' => PersonGroup::Kollegium,
                'is_active' => true,
            ]),
            'download' => Download::query()->create([
                'title' => 'Beispielformular PDF',
                'category' => 'Formulare',
                'is_published' => true,
            ]),
            'category' => $category,
            'targetUser' => User::factory()->lehrkraft('Klasse 4a')->create(),
        ];
    }

    /**
     * Stellt sicher, dass nicht angemeldete Gäste auf geschützten Admin-Routen zum Login umgeleitet werden.
     */
    public function test_guest_is_redirected_to_admin_login_for_all_admin_routes(): void
    {
        $routes = [
            '/admin',
            '/admin/posts',
            '/admin/albums',
            '/admin/events',
            '/admin/announcements',
            '/admin/pages',
            '/admin/people',
            '/admin/downloads',
            '/admin/categories',
            '/admin/users',
            '/admin/manage-school-settings',
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertRedirect('/admin/login');
        }
    }

    /**
     * Prüft, dass Lehrkräfte nur ihre eigenen Beiträge öffnen und per Livewire speichern dürfen,
     * nicht jedoch Beiträge anderer Benutzer.
     */
    public function test_lehrkraft_can_only_edit_and_save_own_posts_not_others(): void
    {
        $lehrkraftA = User::factory()->lehrkraft('Klasse 2a')->create();
        $lehrkraftB = User::factory()->lehrkraft('Klasse 3b')->create();

        $ownPost = Post::factory()->create([
            'author_id' => $lehrkraftA->id,
            'title' => 'Eigener Klassenbeitrag',
            'class_name' => 'Klasse 2a',
        ]);
        $otherPost = Post::factory()->create([
            'author_id' => $lehrkraftB->id,
            'title' => 'Fremder Klassenbeitrag',
            'class_name' => 'Klasse 3b',
        ]);

        // Fremder Beitrag: HTTP-Zugriff und Livewire-Komponente müssen 403 liefern
        $this->actingAs($lehrkraftA)
            ->get("/admin/posts/{$otherPost->id}/edit")
            ->assertForbidden();

        Livewire::actingAs($lehrkraftA)
            ->test(EditPost::class, ['record' => $otherPost->getRouteKey()])
            ->assertForbidden();

        $this->assertSame('Fremder Klassenbeitrag', $otherPost->fresh()?->title);

        // Eigener Beitrag: HTTP-Zugriff und Livewire-Speichern müssen funktionieren
        $this->actingAs($lehrkraftA)
            ->get("/admin/posts/{$ownPost->id}/edit")
            ->assertOk();

        Livewire::actingAs($lehrkraftA)
            ->test(EditPost::class, ['record' => $ownPost->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'title' => 'Aktualisierter eigener Beitrag',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Aktualisierter eigener Beitrag', $ownPost->fresh()?->title);

        // Policy-Grenzen für Post
        $this->assertTrue($lehrkraftA->can('viewAny', Post::class));
        $this->assertTrue($lehrkraftA->can('create', Post::class));
        $this->assertTrue($lehrkraftA->can('update', $ownPost));
        $this->assertTrue($lehrkraftA->can('delete', $ownPost));
        $this->assertFalse($lehrkraftA->can('update', $otherPost));
        $this->assertFalse($lehrkraftA->can('delete', $otherPost));
        $this->assertFalse($lehrkraftA->can('deleteAny', Post::class));
    }

    /**
     * Prüft, dass Lehrkräfte nur ihre eigenen Fotoalben öffnen und per Livewire speichern dürfen,
     * nicht jedoch Fotoalben anderer Benutzer.
     */
    public function test_lehrkraft_can_only_edit_and_save_own_albums_not_others(): void
    {
        $lehrkraftA = User::factory()->lehrkraft('Klasse 2a')->create();
        $lehrkraftB = User::factory()->lehrkraft('Klasse 3b')->create();

        $ownAlbum = Album::factory()->create([
            'author_id' => $lehrkraftA->id,
            'title' => 'Eigenes Klassenalbum',
            'class_name' => 'Klasse 2a',
            'consent_confirmed' => true,
        ]);
        $otherAlbum = Album::factory()->create([
            'author_id' => $lehrkraftB->id,
            'title' => 'Fremdes Klassenalbum',
            'class_name' => 'Klasse 3b',
            'consent_confirmed' => true,
        ]);

        // Fremdes Album: HTTP-Zugriff und Livewire-Komponente müssen 403 liefern
        $this->actingAs($lehrkraftA)
            ->get("/admin/albums/{$otherAlbum->id}/edit")
            ->assertForbidden();

        Livewire::actingAs($lehrkraftA)
            ->test(EditAlbum::class, ['record' => $otherAlbum->getRouteKey()])
            ->assertForbidden();

        $this->assertSame('Fremdes Klassenalbum', $otherAlbum->fresh()?->title);

        // Eigenes Album: HTTP-Zugriff und Livewire-Speichern müssen funktionieren
        $this->actingAs($lehrkraftA)
            ->get("/admin/albums/{$ownAlbum->id}/edit")
            ->assertOk();

        Livewire::actingAs($lehrkraftA)
            ->test(EditAlbum::class, ['record' => $ownAlbum->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'title' => 'Aktualisiertes eigenes Album',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Aktualisiertes eigenes Album', $ownAlbum->fresh()?->title);

        // Policy-Grenzen für Album
        $this->assertTrue($lehrkraftA->can('viewAny', Album::class));
        $this->assertTrue($lehrkraftA->can('create', Album::class));
        $this->assertTrue($lehrkraftA->can('update', $ownAlbum));
        $this->assertTrue($lehrkraftA->can('delete', $ownAlbum));
        $this->assertFalse($lehrkraftA->can('update', $otherAlbum));
        $this->assertFalse($lehrkraftA->can('delete', $otherAlbum));
        $this->assertFalse($lehrkraftA->can('deleteAny', Album::class));
    }

    /**
     * Prüft die vollständige Zugriffsmatrix für Lehrkräfte über alle 9 Ressourcen und die Schuleinstellungen.
     */
    public function test_lehrkraft_access_matrix_blocks_restricted_resources_and_settings(): void
    {
        $lehrkraft = User::factory()->lehrkraft('Klasse 1b')->create();
        $records = $this->createResourceRecords($lehrkraft);

        // Erlaubte Routen (Beiträge, Alben, Termine)
        $allowedRoutes = [
            '/admin',
            '/admin/posts',
            '/admin/posts/create',
            '/admin/albums',
            '/admin/albums/create',
            '/admin/events',
            '/admin/events/create',
            "/admin/events/{$records['event']->id}/edit",
        ];

        foreach ($allowedRoutes as $route) {
            $this->actingAs($lehrkraft)->get($route)->assertOk();
        }

        // Gesperrte Routen (Schulseiten, Benutzer, Kollegium, Downloads, Kategorien, Ankündigungen, Einstellungen)
        $forbiddenRoutes = [
            '/admin/pages',
            '/admin/pages/create',
            "/admin/pages/{$records['page']->id}/edit",
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$records['targetUser']->id}/edit",
            '/admin/people',
            '/admin/people/create',
            "/admin/people/{$records['person']->id}/edit",
            '/admin/downloads',
            '/admin/downloads/create',
            "/admin/downloads/{$records['download']->id}/edit",
            '/admin/categories',
            '/admin/categories/create',
            "/admin/categories/{$records['category']->id}/edit",
            '/admin/announcements',
            '/admin/announcements/create',
            "/admin/announcements/{$records['announcement']->id}/edit",
            '/admin/manage-school-settings',
        ];

        foreach ($forbiddenRoutes as $route) {
            $this->actingAs($lehrkraft)->get($route)->assertForbidden();
        }

        Livewire::actingAs($lehrkraft)
            ->test(ManageSchoolSettings::class)
            ->assertForbidden();

        // Policy-Prüfungen für Termine (darf anlegen/bearbeiten, aber nicht löschen/massenlöschen)
        $this->assertTrue($lehrkraft->can('viewAny', Event::class));
        $this->assertTrue($lehrkraft->can('create', Event::class));
        $this->assertTrue($lehrkraft->can('update', $records['event']));
        $this->assertFalse($lehrkraft->can('delete', $records['event']));
        $this->assertFalse($lehrkraft->can('deleteAny', Event::class));

        // Policy-Prüfungen für gesperrte Ressourcen
        $this->assertFalse($lehrkraft->can('viewAny', Announcement::class));
        $this->assertFalse($lehrkraft->can('deleteAny', Announcement::class));
        $this->assertFalse($lehrkraft->can('viewAny', Page::class));
        $this->assertFalse($lehrkraft->can('viewAny', Person::class));
        $this->assertFalse($lehrkraft->can('deleteAny', Person::class));
        $this->assertFalse($lehrkraft->can('viewAny', Download::class));
        $this->assertFalse($lehrkraft->can('deleteAny', Download::class));
        $this->assertFalse($lehrkraft->can('viewAny', Category::class));
        $this->assertFalse($lehrkraft->can('deleteAny', Category::class));
        $this->assertFalse($lehrkraft->can('viewAny', User::class));
    }

    /**
     * Prüft die vollständige Zugriffsmatrix für das Sekretariat:
     * Zugriff auf operative Inhalte (inkl. fremder Beiträge/Alben), aber kein Zugriff auf Seiten, Benutzer und Einstellungen.
     */
    public function test_sekretariat_access_matrix_allows_office_resources_and_blocks_leadership_areas(): void
    {
        $sekretariat = User::factory()->create(['role' => UserRole::Sekretariat]);
        $lehrkraft = User::factory()->lehrkraft('Klasse 2a')->create();
        $records = $this->createResourceRecords($lehrkraft);

        // Erlaubte Routen (Posts, Alben, Termine, Ankündigungen, Kollegium, Downloads, Kategorien)
        $allowedRoutes = [
            '/admin',
            '/admin/posts',
            '/admin/posts/create',
            "/admin/posts/{$records['post']->id}/edit",
            '/admin/albums',
            '/admin/albums/create',
            "/admin/albums/{$records['album']->id}/edit",
            '/admin/events',
            '/admin/events/create',
            "/admin/events/{$records['event']->id}/edit",
            '/admin/announcements',
            '/admin/announcements/create',
            "/admin/announcements/{$records['announcement']->id}/edit",
            '/admin/people',
            '/admin/people/create',
            "/admin/people/{$records['person']->id}/edit",
            '/admin/downloads',
            '/admin/downloads/create',
            "/admin/downloads/{$records['download']->id}/edit",
            '/admin/categories',
            '/admin/categories/create',
            "/admin/categories/{$records['category']->id}/edit",
        ];

        foreach ($allowedRoutes as $route) {
            $this->actingAs($sekretariat)->get($route)->assertOk();
        }

        // Gesperrte Routen (Schulseiten, Benutzerkonten, Schuleinstellungen)
        $forbiddenRoutes = [
            '/admin/pages',
            '/admin/pages/create',
            "/admin/pages/{$records['page']->id}/edit",
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$records['targetUser']->id}/edit",
            '/admin/manage-school-settings',
        ];

        foreach ($forbiddenRoutes as $route) {
            $this->actingAs($sekretariat)->get($route)->assertForbidden();
        }

        Livewire::actingAs($sekretariat)
            ->test(ManageSchoolSettings::class)
            ->assertForbidden();

        // Policy-Prüfungen: darf fremde Posts/Alben/Termine/Ankündigungen/Downloads/Kategorien voll verwalten
        $this->assertTrue($sekretariat->can('update', $records['post']));
        $this->assertTrue($sekretariat->can('delete', $records['post']));
        $this->assertTrue($sekretariat->can('deleteAny', Post::class));
        $this->assertTrue($sekretariat->can('update', $records['album']));
        $this->assertTrue($sekretariat->can('delete', $records['album']));
        $this->assertTrue($sekretariat->can('deleteAny', Album::class));
        $this->assertTrue($sekretariat->can('delete', $records['event']));
        $this->assertTrue($sekretariat->can('deleteAny', Event::class));
        $this->assertTrue($sekretariat->can('delete', $records['announcement']));
        $this->assertTrue($sekretariat->can('deleteAny', Announcement::class));
        $this->assertTrue($sekretariat->can('delete', $records['download']));
        $this->assertTrue($sekretariat->can('deleteAny', Download::class));
        $this->assertTrue($sekretariat->can('delete', $records['category']));
        $this->assertTrue($sekretariat->can('deleteAny', Category::class));

        // Policy-Besonderheit Kollegium: Sekretariat darf anlegen/bearbeiten, aber nicht löschen/massenlöschen
        $this->assertTrue($sekretariat->can('create', Person::class));
        $this->assertTrue($sekretariat->can('update', $records['person']));
        $this->assertFalse($sekretariat->can('delete', $records['person']));
        $this->assertFalse($sekretariat->can('deleteAny', Person::class));

        // Gesperrte Policies
        $this->assertFalse($sekretariat->can('viewAny', Page::class));
        $this->assertFalse($sekretariat->can('create', Page::class));
        $this->assertFalse($sekretariat->can('update', $records['page']));
        $this->assertFalse($sekretariat->can('delete', $records['page']));
        $this->assertFalse($sekretariat->can('viewAny', User::class));
        $this->assertFalse($sekretariat->can('create', User::class));
        $this->assertFalse($sekretariat->can('update', $records['targetUser']));
        $this->assertFalse($sekretariat->can('delete', $records['targetUser']));
    }

    /**
     * Prüft die Zugriffsmatrix für die Schulleitung:
     * Darf alle Ressourcen, Seiten, Einstellungen sowie Sekretariat-/Lehrkraft-Konten verwalten,
     * darf jedoch keine Administrator-Konten bearbeiten oder löschen.
     */
    public function test_schulleitung_can_manage_non_admin_users_pages_and_settings_but_cannot_edit_or_delete_admin(): void
    {
        $schulleitung = User::factory()->schulleitung()->create();
        $admin = User::factory()->admin()->create(['name' => 'System Admin']);
        $sekretariat = User::factory()->create(['role' => UserRole::Sekretariat, 'name' => 'Sekretariat Alt']);
        $lehrkraft = User::factory()->lehrkraft('Klasse 1a')->create(['name' => 'Lehrkraft Alt']);
        $records = $this->createResourceRecords($lehrkraft);

        // Schulleitung darf alle 9 Ressourcen + Schuleinstellungen öffnen
        $allowedRoutes = [
            '/admin',
            '/admin/posts',
            "/admin/posts/{$records['post']->id}/edit",
            '/admin/albums',
            "/admin/albums/{$records['album']->id}/edit",
            '/admin/events',
            "/admin/events/{$records['event']->id}/edit",
            '/admin/announcements',
            "/admin/announcements/{$records['announcement']->id}/edit",
            '/admin/pages',
            '/admin/pages/create',
            "/admin/pages/{$records['page']->id}/edit",
            '/admin/people',
            "/admin/people/{$records['person']->id}/edit",
            '/admin/downloads',
            "/admin/downloads/{$records['download']->id}/edit",
            '/admin/categories',
            "/admin/categories/{$records['category']->id}/edit",
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$sekretariat->id}/edit",
            "/admin/users/{$lehrkraft->id}/edit",
            '/admin/manage-school-settings',
        ];

        foreach ($allowedRoutes as $route) {
            $this->actingAs($schulleitung)->get($route)->assertOk();
        }

        // Schulleitung darf kein Admin-Konto öffnen (HTTP + Livewire)
        $this->actingAs($schulleitung)
            ->get("/admin/users/{$admin->id}/edit")
            ->assertForbidden();

        Livewire::actingAs($schulleitung)
            ->test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->assertForbidden();

        $this->assertSame('System Admin', $admin->fresh()?->name);

        // Schulleitung darf Lehrkraft-Konto per Livewire bearbeiten und speichern
        Livewire::actingAs($schulleitung)
            ->test(EditUser::class, ['record' => $lehrkraft->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'name' => 'Lehrkraft Aktualisiert',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Lehrkraft Aktualisiert', $lehrkraft->fresh()?->name);

        // Schulleitung darf Schuleinstellungen per Livewire öffnen
        Livewire::actingAs($schulleitung)
            ->test(ManageSchoolSettings::class)
            ->assertOk();

        // Policy-Prüfungen für UserPolicy und PersonPolicy
        $this->assertTrue($schulleitung->can('viewAny', User::class));
        $this->assertTrue($schulleitung->can('create', User::class));
        $this->assertTrue($schulleitung->can('update', $sekretariat));
        $this->assertTrue($schulleitung->can('delete', $sekretariat));
        $this->assertTrue($schulleitung->can('update', $lehrkraft));
        $this->assertTrue($schulleitung->can('delete', $lehrkraft));
        $this->assertFalse($schulleitung->can('update', $admin));
        $this->assertFalse($schulleitung->can('delete', $admin));
        $this->assertFalse($schulleitung->can('delete', $schulleitung));
        $this->assertTrue($schulleitung->can('delete', $records['person']));
        $this->assertTrue($schulleitung->can('deleteAny', Person::class));
        $this->assertTrue($schulleitung->can('delete', $records['page']));
    }

    /**
     * Prüft, dass Administratoren vollen Zugriff auf alle 9 Ressourcen, Benutzerkonten (inkl. anderer Admins)
     * und die Schuleinstellungen haben.
     */
    public function test_admin_can_access_and_manage_all_resources_users_and_settings(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create(['name' => 'Zweiter Admin']);
        $lehrkraft = User::factory()->lehrkraft('Klasse 3a')->create();
        $records = $this->createResourceRecords($lehrkraft);

        $allRoutes = [
            '/admin',
            '/admin/posts',
            '/admin/posts/create',
            "/admin/posts/{$records['post']->id}/edit",
            '/admin/albums',
            '/admin/albums/create',
            "/admin/albums/{$records['album']->id}/edit",
            '/admin/events',
            '/admin/events/create',
            "/admin/events/{$records['event']->id}/edit",
            '/admin/announcements',
            '/admin/announcements/create',
            "/admin/announcements/{$records['announcement']->id}/edit",
            '/admin/pages',
            '/admin/pages/create',
            "/admin/pages/{$records['page']->id}/edit",
            '/admin/people',
            '/admin/people/create',
            "/admin/people/{$records['person']->id}/edit",
            '/admin/downloads',
            '/admin/downloads/create',
            "/admin/downloads/{$records['download']->id}/edit",
            '/admin/categories',
            '/admin/categories/create',
            "/admin/categories/{$records['category']->id}/edit",
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$otherAdmin->id}/edit",
            "/admin/users/{$records['targetUser']->id}/edit",
            '/admin/manage-school-settings',
        ];

        foreach ($allRoutes as $route) {
            $this->actingAs($admin)->get($route)->assertOk();
        }

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $otherAdmin->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'name' => 'Zweiter Admin Aktualisiert',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Zweiter Admin Aktualisiert', $otherAdmin->fresh()?->name);

        Livewire::actingAs($admin)
            ->test(ManageSchoolSettings::class)
            ->assertOk();

        // Vollständige Policy-Bestätigung (außer Selbstlöschung)
        $this->assertTrue($admin->can('delete', $records['post']));
        $this->assertTrue($admin->can('deleteAny', Post::class));
        $this->assertTrue($admin->can('delete', $records['album']));
        $this->assertTrue($admin->can('deleteAny', Album::class));
        $this->assertTrue($admin->can('delete', $records['event']));
        $this->assertTrue($admin->can('deleteAny', Event::class));
        $this->assertTrue($admin->can('delete', $records['announcement']));
        $this->assertTrue($admin->can('deleteAny', Announcement::class));
        $this->assertTrue($admin->can('delete', $records['page']));
        $this->assertTrue($admin->can('delete', $records['person']));
        $this->assertTrue($admin->can('deleteAny', Person::class));
        $this->assertTrue($admin->can('delete', $records['download']));
        $this->assertTrue($admin->can('deleteAny', Download::class));
        $this->assertTrue($admin->can('delete', $records['category']));
        $this->assertTrue($admin->can('deleteAny', Category::class));
        $this->assertTrue($admin->can('update', $otherAdmin));
        $this->assertTrue($admin->can('delete', $otherAdmin));
        $this->assertFalse($admin->can('delete', $admin));
    }
}
