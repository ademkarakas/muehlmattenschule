<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AnnouncementLevel;
use App\Http\Middleware\HandleInertiaRequests;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'text',
    'level',
    'link_url',
    'link_label',
    'visible_from',
    'visible_until',
    'is_active',
])]
class Announcement extends Model
{
    use HasFactory;

    /**
     * Bereinigt optionale Ziel-URLs gegen gefährliche Protokolle (z. B. javascript:).
     */
    protected static function booted(): void
    {
        static::saving(function (self $announcement): void {
            $announcement->link_url = HtmlSanitizer::sanitizeUrl($announcement->link_url);
        });

        static::saved(function (): void {
            HandleInertiaRequests::clearSharedCaches();
        });

        static::deleted(function (): void {
            HandleInertiaRequests::clearSharedCaches();
        });
    }

    /**
     * Attribute, die automatisch gecastet werden.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => AnnouncementLevel::class,
            'visible_from' => 'datetime',
            'visible_until' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Filtert auf aktuell sichtbare Ankündigungen.
     *
     * @param  Builder<Announcement>  $query
     * @return Builder<Announcement>
     */
    public function scopeCurrentlyVisible(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $inner) use ($now): void {
                $inner->whereNull('visible_from')
                    ->orWhere('visible_from', '<=', $now);
            })
            ->where(function (Builder $inner) use ($now): void {
                $inner->whereNull('visible_until')
                    ->orWhere('visible_until', '>=', $now);
            });
    }
}
