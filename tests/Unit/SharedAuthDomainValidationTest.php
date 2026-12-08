<?php

namespace Tests\Unit;

use App\Models\LegacyAccountReview;
use App\Models\UserServiceRole;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SharedAuthDomainValidationTest extends TestCase
{
    public function test_service_roles_are_scoped_to_their_service(): void
    {
        $this->assertTrue(UserServiceRole::isValidAssignment('pesanan', 'kasir'));
        $this->assertTrue(UserServiceRole::isValidAssignment('pesanan', 'pemilik'));
        $this->assertTrue(UserServiceRole::isValidAssignment('dapur', 'dapur'));
        $this->assertTrue(UserServiceRole::isValidAssignment('dapur', 'pemilik'));
        $this->assertTrue(UserServiceRole::isValidAssignment('pembukuan', 'pembukuan'));
        $this->assertTrue(UserServiceRole::isValidAssignment('pembukuan', 'pemilik'));

        $this->assertFalse(UserServiceRole::isValidAssignment('pesanan', 'dapur'));
        $this->assertFalse(UserServiceRole::isValidAssignment('dapur', 'kasir'));
        $this->assertFalse(UserServiceRole::isValidAssignment('pembukuan', 'dapur'));
        $this->assertFalse(UserServiceRole::isValidAssignment('unknown', 'pemilik'));
    }

    public function test_model_blocks_cross_service_role_persistence_before_database_access(): void
    {
        $this->expectException(ValidationException::class);

        (new UserServiceRole(['user_id' => 1, 'service' => 'dapur', 'role' => 'kasir']))->save();
    }

    public function test_review_statuses_are_limited_to_the_approved_values(): void
    {
        $this->assertSame(
            ['pending', 'approved', 'rejected', 'needs_verification'],
            LegacyAccountReview::REVIEW_STATUSES,
        );

        $pending = new LegacyAccountReview(['service' => 'pesanan', 'review_status' => 'pending']);
        $this->assertTrue($pending->hasValidReviewMetadata());

        $invalid = new LegacyAccountReview(['service' => 'pesanan', 'review_status' => 'merged']);
        $this->assertFalse($invalid->hasValidReviewMetadata());
    }

    public function test_model_blocks_unknown_review_status_before_database_access(): void
    {
        $this->expectException(ValidationException::class);

        (new LegacyAccountReview(['service' => 'pesanan', 'review_status' => 'merged']))->save();
    }

    public function test_final_review_decisions_require_reviewer_reason_and_evidence_reference(): void
    {
        $review = new LegacyAccountReview([
            'service' => 'dapur',
            'review_status' => 'approved',
            'reviewed_by' => 'staff-42',
            'reviewer_type' => 'staff_directory',
            'reviewed_at' => now(),
            'review_reason' => 'Identity verified through the approved process.',
            'verification_evidence_ref' => 'case://identity-review/42',
        ]);

        $this->assertTrue($review->hasValidReviewMetadata());

        $review->verification_evidence_ref = null;
        $this->assertFalse($review->hasValidReviewMetadata());
    }

    public function test_pending_review_does_not_assume_a_shared_auth_reviewer(): void
    {
        $review = new LegacyAccountReview(['service' => 'pembukuan']);

        $this->assertSame('pending', $review->review_status);
        $this->assertTrue($review->hasValidReviewMetadata());
    }
}
