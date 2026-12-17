<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'username', 'email', 'password', 'locale', 'notification_prefs'];

    protected $hidden = ['password', 'remember_token', 'oidc_sub'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', 'is_superadmin' => 'boolean', 'notification_prefs' => 'array',
            'email_verified_at' => 'datetime', 'last_seen_at' => 'datetime', 'blocked_at' => 'datetime', 'anonymized_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->username ??= static::uniqueUsername($user->name);
        });
    }

    public static function uniqueUsername(string $name): string
    {
        $base = Str::limit(Str::slug($name, '') ?: 'user', 30, '');
        $candidate = $base;
        while (static::where('username', $candidate)->exists()) {
            $candidate = $base.random_int(100, 99999);
        }

        return $candidate;
    }

    public function organizationMemberships()
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function projectMemberships()
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function wants(string $event, string $channel): bool
    {
        return (bool) ($this->notification_prefs[$event][$channel] ?? true);
    }

    public function initials(): string
    {
        return Str::upper(collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode(''));
    }
}
