<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StreamCredential extends Model
{
    protected $fillable = ['dj_profile_id', 'mount', 'username', 'password_hash', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function djProfile(): BelongsTo
    {
        return $this->belongsTo(DjProfile::class);
    }

    /**
     * Create a credential with a generated plaintext password (shown once to admin).
     *
     * @return array{credential: StreamCredential, plaintext: string}
     */
    public static function generateFor(DjProfile $profile): array
    {
        $plain = Str::random(16);
        $base = Str::slug($profile->slug) ?: 'dj';
        $mount = '/'.$base;
        $i = 2;
        while (static::where('mount', $mount)->exists()) {
            $mount = "/{$base}-{$i}";
            $i++;
        }

        $credential = static::create([
            'dj_profile_id' => $profile->id,
            'mount' => $mount,
            'username' => $base,
            'password_hash' => Hash::make($plain),
            'is_active' => true,
        ]);

        return ['credential' => $credential, 'plaintext' => $plain];
    }

    public function checkPassword(string $plain): bool
    {
        return Hash::check($plain, $this->password_hash);
    }
}
