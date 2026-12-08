<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PemilikAccountTest extends TestCase
{
    use RefreshDatabase;

    private function ownerToken(User $owner): string
    {
        return $owner->createToken('owner-account-test', ['pembukuan:operator', 'pembukuan:pemilik'])->plainTextToken;
    }

    private function bookkeepingToken(User $bookkeeper): string
    {
        return $bookkeeper->createToken('bookkeeping-account-test', ['pembukuan:operator'])->plainTextToken;
    }

    public function test_guest_is_unauthorized_from_owner_account_endpoints(): void
    {
        $this->getJson('/dashboard/akun')->assertUnauthorized();
        $this->putJson('/dashboard/akun/1', [
            'name' => 'Tidak Berhak',
            'email' => 'tidak-berhak@example.test',
        ])->assertUnauthorized();
    }

    public function test_bookkeeping_worker_is_forbidden_from_owner_account_endpoints(): void
    {
        $bookkeeper = User::factory()->create(['role' => 'pembukuan']);

        $this->withToken($this->bookkeepingToken($bookkeeper))
            ->getJson('/dashboard/akun')
            ->assertForbidden();
    }

    public function test_owner_lists_only_bookkeeping_accounts_without_secrets(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $bookkeeper = User::factory()->create([
            'role' => 'pembukuan',
            'name' => 'Pembukuan Satu',
            'email' => 'pembukuan-satu@example.test',
        ]);
        User::factory()->create(['role' => 'kasir', 'email' => 'kasir-akun@example.test']);

        $response = $this->withToken($this->ownerToken($owner))
            ->getJson('/dashboard/akun')
            ->assertOk()
            ->assertJsonCount(1, 'accounts')
            ->assertJsonPath('accounts.0.id', $bookkeeper->id)
            ->assertJsonPath('accounts.0.role', 'pembukuan')
            ->assertJsonMissingPath('accounts.0.password')
            ->assertJsonMissingPath('accounts.0.is_active');

        $this->assertStringNotContainsString($bookkeeper->password, $response->getContent());
    }

    public function test_owner_password_reset_takes_effect_on_login_and_can_be_restored(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $bookkeeper = User::factory()->create([
            'role' => 'pembukuan',
            'email' => 'pembukuan-reset@example.test',
            'password' => 'kata-sandi-lama-123',
        ]);
        $token = $this->ownerToken($owner);

        $this->withToken($token)->putJson("/dashboard/akun/{$bookkeeper->id}", [
            'name' => 'Pembukuan Diperbarui',
            'email' => 'pembukuan-reset@example.test',
            'password' => 'kata-sandi-baru-456',
        ])->assertOk()
            ->assertJsonPath('account.name', 'Pembukuan Diperbarui')
            ->assertJsonMissingPath('account.password');

        $this->assertTrue(Hash::check('kata-sandi-baru-456', $bookkeeper->fresh()->password));

        $this->postJson(route('pembukuan.api.login'), [
            'email' => 'pembukuan-reset@example.test',
            'password' => 'kata-sandi-baru-456',
        ])->assertOk();

        $this->app['auth']->guard('web')->logout();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->putJson("/dashboard/akun/{$bookkeeper->id}", [
            'name' => 'Pembukuan Diperbarui',
            'email' => 'pembukuan-reset@example.test',
            'password' => 'kata-sandi-lama-123',
        ])->assertOk();

        $this->assertTrue(Hash::check('kata-sandi-lama-123', $bookkeeper->fresh()->password));

        $this->postJson(route('pembukuan.api.login'), [
            'email' => 'pembukuan-reset@example.test',
            'password' => 'kata-sandi-lama-123',
        ])->assertOk();
    }

    public function test_owner_cannot_update_non_bookkeeping_accounts(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $otherOwner = User::factory()->create(['role' => 'pemilik']);

        $this->withToken($this->ownerToken($owner))
            ->putJson("/dashboard/akun/{$otherOwner->id}", [
                'name' => 'Diubah',
                'email' => 'diubah@example.test',
            ])->assertNotFound();
    }

    public function test_owner_account_update_validates_email_and_password(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $bookkeeper = User::factory()->create(['role' => 'pembukuan', 'email' => 'pembukuan-validasi@example.test']);
        User::factory()->create(['role' => 'pembukuan', 'email' => 'pembukuan-lain@example.test']);

        $this->withToken($this->ownerToken($owner))
            ->putJson("/dashboard/akun/{$bookkeeper->id}", [
                'name' => 'Pembukuan Validasi',
                'email' => 'pembukuan-lain@example.test',
                'password' => 'pendek',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_owner_can_deactivate_bookkeeping_account_when_active_status_column_exists(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true);
        });

        $owner = User::factory()->create(['role' => 'pemilik']);
        $bookkeeper = User::factory()->create(['role' => 'pembukuan']);
        $bookkeeper->createToken('bookkeeping-session');

        $this->withToken($this->ownerToken($owner))
            ->getJson('/dashboard/akun')
            ->assertOk()
            ->assertJsonPath('accounts.0.is_active', true);

        $this->putJson("/dashboard/akun/{$bookkeeper->id}", [
            'name' => $bookkeeper->name,
            'email' => $bookkeeper->email,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('account.is_active', false);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $bookkeeper->id,
        ]);
    }
}
