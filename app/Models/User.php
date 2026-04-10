<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'Admin';
    public const ROLE_PIMPINAN_1 = 'Pimpinan 1';
    public const ROLE_PIMPINAN_2 = 'Pimpinan 2';
    public const ROLE_USER = 'User';
    public const ROLE_KEPALA_SEKOLAH = 'Kepala Sekolah';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'password',
        'role',
        'lembaga_id',
        'is_active',
        'gambar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function lembaga()
    {
        return $this->belongsTo(Lembaga::class, 'lembaga_id', 'id_lembaga');
    }


    public function hasRole($role)
    {
        $roles = is_array($role) ? $role : [$role];

        return $this->roleMatches(...$roles);
    }

    public static function normalizeRole(?string $role): string
    {
        return Str::of((string) $role)
            ->replace('_', ' ')
            ->squish()
            ->lower()
            ->value();
    }

    public function roleMatches(string ...$roles): bool
    {
        $normalizedRole = static::normalizeRole($this->role);

        foreach ($roles as $role) {
            if ($normalizedRole === static::normalizeRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->roleMatches(static::ROLE_ADMIN, 'admin');
    }

    public function isPimpinan1(): bool
    {
        return $this->roleMatches(static::ROLE_PIMPINAN_1, 'pimpinan_1');
    }

    public function isPimpinan2(): bool
    {
        return $this->roleMatches(static::ROLE_PIMPINAN_2, 'pimpinan_2');
    }

    public function isPimpinan(): bool
    {
        return $this->isPimpinan1()
            || $this->isPimpinan2()
            || $this->roleMatches(static::ROLE_KEPALA_SEKOLAH, 'kepala_sekolah');
    }

    public function dashboardRouteName(): string
    {
        return match (true) {
            $this->isAdmin(), $this->isPimpinan(), $this->roleMatches(static::ROLE_USER, 'user') => 'dashboard',
            default => 'login',
        };
    }

    public function dispositionPriority(): int
    {
        return match (true) {
            $this->isPimpinan1() => 1,
            $this->isPimpinan2() => 2,
            $this->roleMatches(static::ROLE_KEPALA_SEKOLAH, 'kepala_sekolah') => 3,
            default => 99,
        };
    }

    public static function findDispositionLeaderForLembaga($lembagaId): ?self
    {
        if (! $lembagaId) {
            return null;
        }

        return static::query()
            ->where('lembaga_id', $lembagaId)
            ->get()
            ->filter(fn (self $user) => $user->isPimpinan())
            ->sortBy(fn (self $user) => $user->dispositionPriority())
            ->first();
    }
}
