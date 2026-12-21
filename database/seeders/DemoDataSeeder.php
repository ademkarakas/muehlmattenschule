<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AnnouncementLevel;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Erstellt ausschließlich für lokale Entwicklung und Tests Demo-Konten,
     * eine Begrüßungs-Ankündigung sowie Beispiel-Termine.
     *
     * In der Produktionsumgebung wird dieser Seeder aus Sicherheitsgründen nie ausgeführt.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        User::query()->updateOrCreate(
            ['email' => 'admin@muehlmattenschule.de'],
            [
                'name' => 'Systemadministration',
                'role' => UserRole::Admin,
                'password' => Hash::make('Muehlmatten!2026'),
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'mmsadmin@muehlmattenschule.de'],
            [
                'name' => 'mmsadmin',
                'role' => UserRole::Admin,
                'password' => Hash::make('Muehlmatten!2026'),
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'schulleitung@muehlmattenschule.de'],
            [
                'name' => 'Diana Blum (Schulleitung)',
                'role' => UserRole::Schulleitung,
                'password' => Hash::make('Schulleitung!2026'),
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'sekretariat@muehlmattenschule.de'],
            [
                'name' => 'Stefanie Kremer (Sekretariat)',
                'role' => UserRole::Sekretariat,
                'password' => Hash::make('Sekretariat!2026'),
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'klasse2a@muehlmattenschule.de'],
            [
                'name' => 'Melanie Jakoby (Klasse 3b)',
                'role' => UserRole::Lehrkraft,
                'class_name' => 'Klasse 3b',
                'password' => Hash::make('Lehrkraft!2026'),
                'email_verified_at' => now(),
            ],
        );

        Announcement::query()->updateOrCreate(
            ['text' => 'Herzlich willkommen auf dem neuen Schulportal der Mühlmattenschule Freiburg-Hochdorf!'],
            [
                'level' => AnnouncementLevel::Info,
                'link_url' => '/unsere-schule/schulportrait',
                'link_label' => 'Mehr über unsere Schule',
                'visible_from' => now()->subDay(),
                'visible_until' => now()->addMonths(2),
                'is_active' => true,
            ],
        );

        Event::query()->updateOrCreate(
            ['title' => 'Laternen- & St.-Martins-Treffen auf dem Schulhof'],
            [
                'starts_at' => now()->addDays(7)->setTime(17, 0),
                'ends_at' => now()->addDays(7)->setTime(19, 30),
                'all_day' => false,
                'location' => 'Schulhof der Mühlmattenschule',
                'class_name' => 'Alle Klassen',
                'category' => 'Schulfest',
                'description' => 'Gemeinsames Singen, Laternenausstellung und Kinderpunsch mit dem Förderverein.',
                'is_published' => true,
            ],
        );

        Event::query()->updateOrCreate(
            ['title' => 'Elternbeiratssitzung'],
            [
                'starts_at' => now()->addDays(14)->setTime(19, 30),
                'ends_at' => now()->addDays(14)->setTime(21, 0),
                'all_day' => false,
                'location' => 'Musikraum (Erdgeschoss)',
                'class_name' => 'Elternbeirat',
                'category' => 'Gremien',
                'description' => 'Austausch der gewählten Elternvertreterinnen und Elternvertreter mit der Schulleitung.',
                'is_published' => true,
            ],
        );

        Event::query()->updateOrCreate(
            ['title' => 'Adventsbasteln in allen Klassen'],
            [
                'starts_at' => now()->addDays(25)->startOfDay(),
                'ends_at' => null,
                'all_day' => true,
                'location' => 'Klassenzimmer',
                'class_name' => 'Klasse 1–4',
                'category' => 'Projekttag',
                'description' => 'Vormittags gestalten die Kinder gemeinsam mit helfenden Eltern den winterlichen Schulhausschmuck.',
                'is_published' => true,
            ],
        );

        Event::query()->updateOrCreate(
            ['title' => 'Bibfit-Besuch der 1. und 2. Klassen'],
            [
                'starts_at' => now()->addDays(32)->setTime(9, 0),
                'ends_at' => now()->addDays(32)->setTime(11, 30),
                'all_day' => false,
                'location' => 'Bücherei St. Martin Hochdorf',
                'class_name' => 'Klasse 1 & 2',
                'category' => 'Exkursion',
                'description' => 'Einführung in die Bücherei im Rahmen des Lesekompass-Programms.',
                'is_published' => true,
            ],
        );

        Event::query()->updateOrCreate(
            ['title' => 'Crosslauf & Sponsorenlauf der Mühlmattenschule'],
            [
                'starts_at' => now()->addDays(45)->setTime(10, 0),
                'ends_at' => now()->addDays(45)->setTime(14, 30),
                'all_day' => false,
                'location' => 'Rundkurs am Mühlbach & Schulhof',
                'class_name' => 'Alle Klassen',
                'category' => 'Sportfest',
                'description' => 'Traditioneller Schülerlauf, Sponsorenlauf und Familienfest mit großer Tombola des Fördervereins.',
                'is_published' => true,
            ],
        );
    }
}
