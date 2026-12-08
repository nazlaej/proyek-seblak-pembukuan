<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class LegacyAccountReview extends Model
{
    /** @var array<int, string> */
    public const SERVICES = ['pesanan', 'dapur', 'pembukuan'];

    /** @var array<int, string> */
    public const REVIEW_STATUSES = ['pending', 'approved', 'rejected', 'needs_verification'];

    protected $connection = 'auth';

    protected $attributes = [
        'review_status' => 'pending',
    ];

    protected $fillable = [
        'service',
        'legacy_user_id',
        'auth_user_id',
        'review_status',
        'reviewed_at',
        'reviewed_by',
        'reviewer_type',
        'review_reason',
        'verification_evidence_ref',
    ];

    protected static function booted(): void
    {
        static::saving(function (LegacyAccountReview $review): void {
            if (! $review->hasValidReviewMetadata()) {
                throw ValidationException::withMessages([
                    'review_status' => 'Status review atau metadata verifikasi tidak valid.',
                ]);
            }
        });
    }

    public function hasValidReviewMetadata(): bool
    {
        if (! in_array($this->service, self::SERVICES, true)
            || ! in_array($this->review_status, self::REVIEW_STATUSES, true)) {
            return false;
        }

        if ($this->review_status === 'pending') {
            return true;
        }

        if (! $this->hasText('reviewer_type')
            || ! $this->hasText('reviewed_by')
            || $this->reviewed_at === null
            || ! $this->hasText('review_reason')) {
            return false;
        }

        return ! in_array($this->review_status, ['approved', 'rejected'], true)
            || $this->hasText('verification_evidence_ref');
    }

    private function hasText(string $attribute): bool
    {
        $value = $this->getAttribute($attribute);

        return is_string($value) && trim($value) !== '';
    }

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function authUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auth_user_id');
    }
}
