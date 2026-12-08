<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class UserServiceRole extends Model
{
    /** @var array<string, array<int, string>> */
    public const SERVICE_ROLES = [
        'pesanan' => ['kasir', 'pemilik'],
        'dapur' => ['dapur', 'pemilik'],
        'pembukuan' => ['pembukuan', 'pemilik'],
    ];

    protected $connection = 'auth';

    protected $fillable = ['user_id', 'service', 'role'];

    protected static function booted(): void
    {
        static::saving(function (UserServiceRole $userServiceRole): void {
            if (! $userServiceRole->hasValidAssignment()) {
                throw ValidationException::withMessages([
                    'role' => 'Role tersebut tidak berlaku untuk layanan yang dipilih.',
                ]);
            }
        });
    }

    public static function isValidAssignment(string $service, string $role): bool
    {
        return in_array($role, self::SERVICE_ROLES[$service] ?? [], true);
    }

    public function hasValidAssignment(): bool
    {
        return self::isValidAssignment((string) $this->service, (string) $this->role);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
