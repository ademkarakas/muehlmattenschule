<?php

declare(strict_types=1);

namespace App\Models;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'color'])]
class Category extends Model
{
    use HasFactory;

    /**
     * Leert den Rubriken-Cache bei Änderungen an Kategorien.
     */
    protected static function booted(): void
    {
        static::saved(function (): void {
            HandleInertiaRequests::clearSharedCaches();
        });

        static::deleted(function (): void {
            HandleInertiaRequests::clearSharedCaches();
        });
    }

    /**
     * Beiträge mit dieser Kategorie als Hauptkategorie.
     *
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Alle Beiträge in dieser Rubrik (inkl. Mehrfachzuordnung über category_post).
     *
     * @return BelongsToMany<Post, $this>
     */
    public function allPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'category_post');
    }
}
