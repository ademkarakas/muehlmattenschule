<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AnnouncementLevel;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Announcement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnnouncementDisplayTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prüft, dass sowohl Info- als auch wichtige Ankündigungen inklusive ihrer Stufe (level)
     * und optionaler Links korrekt über die gemeinsamen Inertia-Props ausgeliefert werden.
     */
    public function test_info_and_important_announcements_are_shared_with_level_and_links(): void
    {
        $info = Announcement::factory()->create([
            'text' => 'Der neue Elternbrief für das zweite Halbjahr ist online.',
            'level' => AnnouncementLevel::Info,
            'link_url' => '/downloads',
            'link_label' => 'Zu den Elternbriefen',
            'is_active' => true,
        ]);

        $important = Announcement::factory()->create([
            'text' => 'Wetterwarnung: Unterrichtsbeginn morgen erst um 9:00 Uhr.',
            'level' => AnnouncementLevel::Important,
            'link_url' => '/aktuelles',
            'link_label' => 'Weitere Hinweise',
            'is_active' => true,
        ]);

        HandleInertiaRequests::clearSharedCaches();

        $this->get('/')
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($info, $important): void {
                $page->component('home')
                    ->has('announcements', 2);

                $shared = collect($page->toArray()['props']['announcements']);

                $sharedInfo = $shared->firstWhere('id', $info->id);
                $this->assertNotNull($sharedInfo);
                $this->assertSame('info', $sharedInfo['level']);
                $this->assertSame($info->text, $sharedInfo['text']);
                $this->assertSame('/downloads', $sharedInfo['linkUrl']);
                $this->assertSame('Zu den Elternbriefen', $sharedInfo['linkLabel']);

                $sharedImportant = $shared->firstWhere('id', $important->id);
                $this->assertNotNull($sharedImportant);
                $this->assertSame('important', $sharedImportant['level']);
                $this->assertSame($important->text, $sharedImportant['text']);
                $this->assertSame('/aktuelles', $sharedImportant['linkUrl']);
                $this->assertSame('Weitere Hinweise', $sharedImportant['linkLabel']);
            });
    }

    /**
     * Prüft, dass bei ausschließlich allgemeinen Hinweisen (level: info) nur Info-Einträge
     * über die Inertia-Props bereitgestellt werden (für das nicht-blockierende Top-Banner).
     */
    public function test_only_info_announcements_are_shared_with_info_level(): void
    {
        $info = Announcement::factory()->create([
            'text' => 'Anmeldung zur Schulkindbetreuung ab Montag möglich.',
            'level' => AnnouncementLevel::Info,
            'link_url' => '/angebote/schulkindbetreuung',
            'link_label' => 'Zur Betreuung',
            'is_active' => true,
        ]);

        HandleInertiaRequests::clearSharedCaches();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('home')
                ->has('announcements', 1)
                ->where('announcements.0.id', $info->id)
                ->where('announcements.0.level', 'info')
                ->where('announcements.0.text', $info->text)
                ->where('announcements.0.linkUrl', '/angebote/schulkindbetreuung')
                ->where('announcements.0.linkLabel', 'Zur Betreuung')
            );
    }

    /**
     * Prüft, dass inaktive, abgelaufene und noch nicht gestartete Ankündigungen
     * nicht in den geteilten Inertia-Props erscheinen.
     */
    public function test_inactive_expired_and_future_announcements_are_excluded_from_shared_props(): void
    {
        $active = Announcement::factory()->create([
            'text' => 'Aktiver Hinweis für diese Woche.',
            'level' => AnnouncementLevel::Info,
            'visible_from' => now()->subDay(),
            'visible_until' => now()->addDay(),
            'is_active' => true,
        ]);

        Announcement::factory()->create([
            'text' => 'Deaktivierte Ankündigung.',
            'level' => AnnouncementLevel::Important,
            'is_active' => false,
        ]);

        Announcement::factory()->create([
            'text' => 'Abgelaufene Ankündigung.',
            'level' => AnnouncementLevel::Important,
            'visible_from' => now()->subWeek(),
            'visible_until' => now()->subHour(),
            'is_active' => true,
        ]);

        Announcement::factory()->create([
            'text' => 'Zukünftige Ankündigung.',
            'level' => AnnouncementLevel::Info,
            'visible_from' => now()->addDay(),
            'visible_until' => now()->addWeek(),
            'is_active' => true,
        ]);

        HandleInertiaRequests::clearSharedCaches();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('home')
                ->has('announcements', 1)
                ->where('announcements.0.id', $active->id)
                ->where('announcements.0.level', 'info')
            );
    }
}
