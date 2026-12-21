<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Repräsentiert eine dauerhafte Weiterleitung (Standard: HTTP 301)
 * von einer früheren WordPress-URL auf die neue kanonische Route des Schulportals.
 *
 * @property int $id
 * @property string $source_key
 * @property string $source_path
 * @property string|null $source_query
 * @property string $target_path
 * @property int $status_code
 * @property int $hits
 */
class LegacyRedirect extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'source_key',
        'source_path',
        'source_query',
        'target_path',
        'status_code',
        'hits',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
        ];
    }

    /**
     * Normalisiert einen URL-Pfad (führender Slash, kein abschließender Slash außer Root, Kleinschreibung).
     */
    public static function normalizePath(string $path): string
    {
        $decoded = rawurldecode($path);
        $collapsed = preg_replace('#/+#', '/', trim($decoded)) ?? '';
        $trimmed = trim($collapsed, '/');

        if ($trimmed === '') {
            return '/';
        }

        return '/'.strtolower($trimmed);
    }

    /**
     * Normalisiert einen Query-String (ohne führendes „?", Kleinschreibung) oder gibt null zurück.
     */
    public static function normalizeQuery(?string $query): ?string
    {
        if ($query === null) {
            return null;
        }

        $trimmed = ltrim(trim($query), '?');

        if ($trimmed === '') {
            return null;
        }

        return strtolower($trimmed);
    }

    /**
     * Baut den eindeutigen Suchschlüssel aus normalisiertem Pfad und optionaler Query.
     */
    public static function buildSourceKey(string $path, ?string $query = null): string
    {
        $normalizedPath = self::normalizePath($path);
        $normalizedQuery = self::normalizeQuery($query);

        if ($normalizedQuery === null) {
            return $normalizedPath;
        }

        return $normalizedPath.'?'.$normalizedQuery;
    }

    /**
     * Sucht einen Weiterleitungseintrag über den eindeutigen Index auf source_key.
     */
    public static function findBySource(string $path, ?string $query = null): ?self
    {
        $key = self::buildSourceKey($path, $query);

        return self::query()
            ->where('source_key', $key)
            ->first();
    }

    /**
     * Erhöht den Trefferzähler atomar für Auswertungen nach dem Relaunch.
     */
    public function recordHit(): void
    {
        $this->increment('hits');
    }
}
