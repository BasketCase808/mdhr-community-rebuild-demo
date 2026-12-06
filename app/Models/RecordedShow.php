<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RecordedShow extends Model
{
    protected $fillable = [
        'dj_profile_id', 'title', 'slug', 'description', 'file_path',
        'duration', 'artwork_path', 'plays', 'downloads',
    ];

    protected static function booted(): void
    {
        static::creating(function (RecordedShow $show) {
            if (empty($show->slug)) {
                $show->slug = static::uniqueSlug($show->title);
            }
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'show';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    public function djProfile(): BelongsTo
    {
        return $this->belongsTo(DjProfile::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function streamUrl(): string
    {
        return route('recordings.stream', $this);
    }

    public function downloadUrl(): string
    {
        return route('recordings.download', $this);
    }

    public function artworkUrl(): ?string
    {
        return $this->artwork_path ? asset('storage/'.$this->artwork_path) : null;
    }
}
