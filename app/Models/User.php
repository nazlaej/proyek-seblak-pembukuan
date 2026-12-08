<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    private ?string $pendingSharedRole = null;

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            if (config('shared_auth.enabled') && $user->pendingSharedRole !== null) {
                $user->serviceRoles()->create([
                    'service' => (string) config('shared_auth.service'),
                    'role' => $user->pendingSharedRole,
                ]);
                $user->pendingSharedRole = null;
            }
        });
    }

    public function getConnectionName(): ?string
    {
        return config('shared_auth.enabled') ? 'auth' : parent::getConnectionName();
    }

    public function serviceRoles(): HasMany
    {
        return $this->hasMany(UserServiceRole::class);
    }

    public function roleFor(string $service): ?string
    {
        return $this->serviceRoles()->where('service', $service)->value('role');
    }

    /** @param array<int, string> $roles */
    public function hasServiceRole(string $service, array $roles): bool
    {
        return $this->serviceRoles()->where('service', $service)->whereIn('role', $roles)->exists();
    }

    /** @return array<int, string> */
    public function tokenAbilities(): array
    {
        if (! config('shared_auth.enabled')) {
            return match ($this->role) {
                'pembukuan' => ['pembukuan:operator'],
                'pemilik' => ['pembukuan:operator', 'pembukuan:pemilik'],
                default => [],
            };
        }

        $abilities = [];
        foreach ($this->serviceRoles()->get(['service', 'role']) as $serviceRole) {
            $serviceAbilities = match ([$serviceRole->service, $serviceRole->role]) {
                ['pesanan', 'kasir'] => ['kasir'],
                ['pesanan', 'pemilik'] => ['kasir', 'pemilik'],
                ['dapur', 'dapur'] => ['dapur:operator'],
                ['dapur', 'pemilik'] => ['dapur:operator', 'dapur:pemilik'],
                ['pembukuan', 'pembukuan'] => ['pembukuan:operator'],
                ['pembukuan', 'pemilik'] => ['pembukuan:operator', 'pembukuan:pemilik'],
                default => [],
            };
            $abilities = array_merge($abilities, $serviceAbilities);
        }

        return array_values(array_unique($abilities));
    }

    protected function getRoleAttribute(?string $role): ?string
    {
        return config('shared_auth.enabled') ? $this->roleFor('pembukuan') : $role;
    }

    protected function setRoleAttribute(?string $role): void
    {
        if (config('shared_auth.enabled')) {
            $this->pendingSharedRole = $role;

            return;
        }
        $this->attributes['role'] = $role;
    }

    public function canAccessBookkeeping(): bool
    {
        return config('shared_auth.enabled')
            ? $this->hasServiceRole('pembukuan', ['pembukuan', 'pemilik'])
            : in_array($this->role, ['pembukuan', 'pemilik'], true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
