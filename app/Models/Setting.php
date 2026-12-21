<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * Leert den Cache beim Speichern oder Löschen einer Einstellung.
     */
    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            Cache::forget(self::cacheKey($setting->key));
        });

        static::deleted(function (self $setting): void {
            Cache::forget(self::cacheKey($setting->key));
        });
    }

    /**
     * Erzeugt den Cache-Schlüssel für einen Einstellungseintrag.
     */
    public static function cacheKey(string $key): string
    {
        return "mms:setting:{$key}";
    }

    /**
     * Attribute, die automatisch gecastet werden.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    /**
     * Liest einen Einstellungswert anhand des Schlüssels (gecacht) oder liefert den Standardwert.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $sentinel = '__MMS_SETTING_MISSING__';

        $value = Cache::remember(
            self::cacheKey($key),
            now()->addMinutes(10),
            static function () use ($key, $sentinel): mixed {
                $record = static::query()->where('key', $key)->first();

                return $record !== null ? $record->value : $sentinel;
            }
        );

        return $value === $sentinel ? $default : $value;
    }

    /**
     * Speichert oder aktualisiert einen Einstellungswert.
     */
    public static function setValue(string $key, mixed $value): self
    {
        $setting = static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );

        Cache::forget(self::cacheKey($key));

        return $setting;
    }
}
