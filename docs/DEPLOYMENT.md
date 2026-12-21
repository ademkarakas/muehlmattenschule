# Produktionsbetrieb & Deployment – Mühlmattenschule

Dieses Handbuch beschreibt die Einrichtung auf **IONOS Deploy Now**, die Benutzerverwaltung für den Produktivstart, die automatische Datensicherung (inkl. Restore-Test) sowie die verbindliche **DSGVO-Checkliste vor dem Go-Live**.

> Für die tägliche redaktionelle Arbeit im `/admin`-Bereich siehe [`docs/ANLEITUNG-ADMIN.md`](ANLEITUNG-ADMIN.md).

---

## 1. IONOS Deploy Now & Umgebungsvariablen

### 1.1 Projektkonfiguration (`.deploy-now/config.yaml`)
Die Datei [`.deploy-now/config.yaml`](../.deploy-now/config.yaml) definiert den vollständigen Produktions-Deployment-Ablauf für PHP 8.3 (Document Root: `public`):

- **Build-Schritt:**
  - `composer install --no-dev --optimize-autoloader --no-interaction`
  - `npm ci && npm run build`
  - `rm -f public/hot` (stellt sicher, dass kein lokaler Vite-Dev-Server referenziert wird)
- **Persistente Verzeichnisse (`excludes`):**
  - `.env`, `storage/app/public/**`, `storage/app/backups/**`, `storage/logs/**` sowie Sitzungs-/Cache-Verzeichnisse werden bei Folge-Deployments **nicht überschrieben**.
- **Post-Deployment-Befehle (auf dem Server):**
  - `php artisan migrate --force`
  - `php artisan storage:link`
  - `php artisan optimize`
  - `php artisan filament:optimize`

> **Hinweis:** Legt der IONOS Deploy Now Assistent beim Verbinden des Repositories einen projektspezifischen Unterordner `.deploy-now/<projektname>/config.yaml` an, übernehmen Sie die Inhalte aus `.deploy-now/config.yaml` dorthin.

### 1.2 Secrets & `.env.production.example`
Als Vorlage dient [`.env.production.example`](../.env.production.example). **Niemals** echte Passwörter oder Schlüssel ins Git-Repository committen!

Folgende Werte müssen in IONOS Deploy Now unter **Environment Variables / Secrets** gepflegt werden:

| Variable | Produktionswert / Hinweis |
|---|---|
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_URL` | `https://muehlmattenschule.de` |
| `APP_KEY` | Einmalig lokal via `php artisan key:generate --show` erzeugen und als Secret hinterlegen |
| `DB_CONNECTION` | `mariadb` (mit `DB_HOST`, `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` aus IONOS) |
| `SESSION_SECURE_COOKIE` / `SESSION_ENCRYPT` | `true` / `true` (`SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`) |
| `LOG_STACK` / `LOG_DAILY_DAYS` / `LOG_LEVEL` | `daily` / `14` / `warning` |
| `FILESYSTEM_DISK` | `public` |
| `CACHE_STORE` / `QUEUE_CONNECTION` | `database` / `database` |
| `MAIL_*` | SMTP-Zugangsdaten der Schule (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT=587`, Benutzername & Passwort) |

### 1.3 Domain & HTTPS
1. Domain `muehlmattenschule.de` (und optional `www.muehlmattenschule.de` mit Weiterleitung auf die Hauptdomain) in IONOS Deploy Now verbinden.
2. Automatische HTTPS-/TLS-Zertifikate aktivieren und HTTP → HTTPS Weiterleitung prüfen.
3. Nach dem ersten Deployment `/up` (Healthcheck) sowie `/admin/login` aufrufen.

---

## 2. Produktiv-Benutzerkonten anlegen (ROADMAP 8.1)

In der Produktionsdatenbank werden **keine** Demo- oder Seeder-Zugangsdaten verwendet.

1. Per SSH / IONOS Remote-Konsole das erste Administratorkonto anlegen:
   ```bash
   php artisan make:filament-user
   ```
2. Im Terminal Name, dienstliche E-Mail-Adresse und ein starkes Passwort (mind. 12 Zeichen, Passwortmanager empfohlen) eingeben.
3. Rolle des ersten Kontos bei Bedarf auf `admin` setzen (falls nicht bereits Administrator) und unter `https://muehlmattenschule.de/admin` anmelden.
4. Über **Verwaltung → Benutzer & Rollen (`/admin/users`)** die echten Konten für **Schulleitung**, **Sekretariat** und **Lehrkräfte** anlegen und mit sicheren Initialpasswörtern übergeben.

---

## 3. Tägliche Backups, Scheduler & Restore-Test

### 3.1 Laravel Scheduler (Cronjob)
In der Hosting-Umgebung muss ein minütlicher Cronjob eingerichtet werden:

```cron
* * * * * cd /pfad/zur/anwendung && php artisan schedule:run >> /dev/null 2>&1
```

Folgende Aufgaben sind in [`routes/console.php`](../routes/console.php) geplant (Prüfung per `php artisan schedule:list`):

- **Täglich 02:30 Uhr (`Europe/Berlin`):** `php artisan school:backup --keep-days=14`
- **Sonntags 03:15 Uhr (`Europe/Berlin`):** `php artisan media-library:clean`

### 3.2 Aufbau der Backups
Jeder Lauf von `php artisan school:backup` erzeugt ein eigenes Verzeichnis unter `storage/app/backups/<YYYY-MM-DD_HH-ii-ss>/`:

- `database.sql` (MariaDB/MySQL via `mysqldump` mit geschützter temporärer `--defaults-extra-file`) bzw. `database.sqlite` (lokal/SQLite)
- `storage-public.zip` (vollständiges Archiv von `storage/app/public` inkl. aller hochgeladenen Fotos und Elternbriefe)
- `manifest.json` (Zeitstempel, Datenbanktreiber, Dateiliste und Dateigrößen)

Sicherungen, die älter als `--keep-days` (Standard: 14 Tage) sind, werden automatisch gelöscht.

### 3.3 Offsite-Backup-Empfehlung
Da `storage/app/backups/` auf demselben Webspace liegt, sollten die Backup-Ordner regelmäßig (mindestens wöchentlich) **automatisiert auf ein externes Ziel** (z. B. per SFTP/`rsync` auf ein verschlüsseltes Backup-Speicherziel, Schul-NAS oder IONOS HiDrive) kopiert werden.

### 3.4 Restore-Test-Prozedur (vor Go-Live und halbjährlich prüfen)
Ein Backup gilt erst als zuverlässig, wenn die Wiederherstellung getestet wurde:

1. **Manuelles Test-Backup auslösen:**
   ```bash
   php artisan school:backup --keep-days=14
   ```
   Prüfen, ob unter `storage/app/backups/<zeitstempel>/` sowohl `database.sql`, `storage-public.zip` als auch `manifest.json` vorhanden und größer als 0 Bytes sind.
2. **Wiederherstellung (auf Staging- oder Test-Datenbank):**
   ```bash
   # 1. Datenbank wiederherstellen (MariaDB)
   mysql -h "$DB_HOST" -u "$DB_USERNAME" -p "$DB_DATABASE" < storage/app/backups/<zeitstempel>/database.sql

   # 2. Öffentliche Medien wiederherstellen
   unzip -o storage/app/backups/<zeitstempel>/storage-public.zip -d storage/app/public

   # 3. Symlink und Caches aktualisieren
   php artisan storage:link
   php artisan optimize:clear
   php artisan optimize
   php artisan filament:optimize
   ```
3. **Funktionsprüfung:** Startseite, ein Fotoalbum, ein PDF-Download sowie `/admin` aufrufen und Vollständigkeit bestätigen.

---

## 4. P0-DSGVO-Checkliste vor dem Go-Live (Schulleitung)

Vor der öffentlichen Freischaltung unter `https://muehlmattenschule.de` müssen folgende Punkte durch die Schulleitung verbindlich geprüft und abgehakt werden:

- [ ] **Einwilligungen für Schüler- und Veranstaltungsfotos (~280 Bilder in `public/images/school/`):** Prüfen, ob für alle abgebildeten Personen (insbesondere Schülerinnen und Schüler) gültige schriftliche Einwilligungen der Erziehungsberechtigten zur Veröffentlichung im Internet vorliegen. Fotos ohne dokumentierte Einwilligung vor dem Go-Live entfernen.
- [ ] **Einwilligungen der Mitarbeitenden (29 Personen im Kollegium/Team):** Prüfen, ob für alle veröffentlichten Porträtfotos und dienstlichen E-Mail-Adressen die schriftliche Einwilligung der jeweiligen Mitarbeitenden vorliegt.
- [ ] **GitHub-Repository auf „Private“ stellen:** Das Repository `ademkarakas/muehlmattenschule` (bzw. das künftige Schul-Repository) in den GitHub-Einstellungen auf **Private** umstellen, damit Bestandsmedien und Konfigurationsdateien nicht öffentlich über GitHub abrufbar sind.
- [ ] **Impressum & Datenschutzerklärung:** Kontaktdaten, Namen der Schulleitung, Schulträger und Datenschutzbeauftragten auf `/impressum` und `/datenschutz` abschließend gegenlesen.
- [ ] **Wartungsmodus deaktivieren:** Erst nach erfolgreichem Abschluss aller obigen Punkte den Wartungsmodus unter `/admin/manage-school-settings` deaktivieren.

---

## 5. SEO & Google Search Console nach dem Go-Live (P2)

Unmittelbar nach dem produktiven Go-Live unter `https://muehlmattenschule.de` sollten folgende SEO-Schritte durchgeführt und dokumentiert werden:

- [ ] **Domain-Property in der Google Search Console verifizieren:** In der [Google Search Console](https://search.google.com/search-console) eine **Domain-Property** für `muehlmattenschule.de` anlegen und den bereitgestellten **DNS-TXT-Eintrag** in der IONOS-DNS-Verwaltung hinterlegen, bis die Inhaberschaft bestätigt ist.
- [ ] **XML-Sitemap einreichen:** Unter *Indexierung → Sitemaps* die URL `https://muehlmattenschule.de/sitemap.xml` einreichen und prüfen, dass der Status *Erfolgreich* angezeigt wird.
- [ ] **4-Wochen-Monitoring (Abdeckung & Core Web Vitals):** In den ersten vier Wochen nach dem Launch wöchentlich die Berichte *Seiten / Abdeckung* (Coverage) sowie *Core Web Vitals* kontrollieren.
  - **Zielwert:** **0 Serverfehler (5xx)** sowie keine unerwarteten 404-Fehler oder Weiterleitungsschleifen bei zentralen Schulseiten.
  - Auffälligkeiten (z. B. veraltete URLs der Alt-Website) bei Bedarf über gezielte 301-Weiterleitungen oder Korrekturen im CMS beheben.
