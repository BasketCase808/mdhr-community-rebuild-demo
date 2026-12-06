<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DjProfile extends Model
{
    protected $fillable = [
        'user_id', 'stage_name', 'slug', 'bio', 'genres',
        'socials_json', 'avatar_path', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'genres' => 'array',
            'socials_json' => 'array',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DjProfile $profile) {
            if (empty($profile->slug)) {
                $profile->slug = static::uniqueSlug($profile->stage_name);
            }
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'dj';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function recordedShows(): HasMany
    {
        return $this->hasMany(RecordedShow::class);
    }

    public function streamCredentials(): HasMany
    {
        return $this->hasMany(StreamCredential::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
