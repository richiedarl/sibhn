<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_EDITOR = 'editor';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function mediaUploads(): HasMany
    {
        return $this->hasMany(Media::class, 'uploaded_by');
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_active && $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isContentEditor(): bool
    {
        return $this->is_active && in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_EDITOR], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Administrator',
            self::ROLE_EDITOR => 'Content Editor',
            default => ucfirst(str_replace('_', ' ', (string) $this->role)),
        };
    }

    public static function activeSuperAdminCount(?int $excludingUserId = null): int
    {
        return self::query()
            ->where('role', self::ROLE_SUPER_ADMIN)
            ->where('is_active', true)
            ->when($excludingUserId !== null, fn ($q) => $q->where('id', '!=', $excludingUserId))
            ->count();
    }
}
