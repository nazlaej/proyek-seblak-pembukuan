<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\SharedAuthController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BookkeepingAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_kasir_are_denied_from_bookkeeping_routes(): void
    {
        $this->get('/')->assertRedirect(route('pembukuan.login'));
        $this->getJson('/dashboard/jurnal')->assertUnauthorized();

        $cashier = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($cashier)->getJson('/dashboard/jurnal')->assertForbidden();
        $token = $cashier->createToken('wrong-role', ['*']);
        $this->withToken($token->plainTextToken)->getJson('/dashboard/jurnal')->assertForbidden();
    }

    public function test_pemilik_can_open_the_dashboard_and_journal(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => 'pemilik']))
            ->get('/')
            ->assertOk()
            ->assertSee('id="logoutConfirmation"', false)
            ->assertSee('Yakin ingin keluar dari akun?')
            ->assertSee('Ya, Keluar');

        $this->getJson('/dashboard/jurnal')->assertOk();
    }

    public function test_pembukuan_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'role' => 'pembukuan',
            'email' => 'bookkeeper@example.test',
            'password' => 'secret-password',
        ]);

        $this->post(route('pembukuan.login.store'), [
            'email' => 'bookkeeper@example.test',
            'password' => 'secret-password',
        ])->assertRedirect(route('pembukuan.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('pembukuan.logout'))->assertRedirect(route('pembukuan.login'));
        $this->assertGuest();
    }

    public function test_api_login_creates_dashboard_session_and_logout_revokes_access(): void
    {
        $user = User::factory()->create([
            'role' => 'pembukuan',
            'email' => 'api-bookkeeper@example.test',
            'password' => 'secret-password',
        ]);

        $login = $this->postJson(route('pembukuan.api.login'), [
            'email' => 'api-bookkeeper@example.test',
            'password' => 'secret-password',
        ])->assertOk()->assertJsonPath('token_type', 'Bearer');

        $token = $login->json('access_token');
        $this->assertNotEmpty($token);
        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertOk();

        $this->withToken($token)->postJson(route('pembukuan.api.logout'))->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get('/')->assertRedirect(route('pembukuan.login'));
        $this->withToken($token)->getJson('/dashboard/jurnal')->assertUnauthorized();
    }

    public function test_inactive_bookkeeping_user_cannot_log_in(): void
    {
        $user = User::factory()->make([
            'role' => 'pembukuan',
            'email' => 'inactive-bookkeeper@example.test',
        ]);
        $user->setAttribute('is_active', false);

        Auth::shouldReceive('userResolver')->andReturn(static fn (?string $guard = null): User => $user);
        Auth::shouldReceive('attempt')->once()->andReturnTrue();
        Auth::shouldReceive('logout')->once();

        $this->from(route('pembukuan.login'))
            ->withSession(['before_login' => 'present'])
            ->post(route('pembukuan.login.store'), [
                'email' => 'inactive-bookkeeper@example.test',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('pembukuan.login'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('before_login');

    }

    public function test_active_bookkeeping_user_can_log_in(): void
    {
        $user = User::factory()->make([
            'role' => 'pembukuan',
            'email' => 'active-bookkeeper@example.test',
        ]);
        $user->setAttribute('is_active', true);

        Auth::shouldReceive('userResolver')->andReturn(static fn (?string $guard = null): User => $user);
        Auth::shouldReceive('attempt')->once()->andReturnTrue();
        Auth::shouldNotReceive('logout');

        $this->post(route('pembukuan.login.store'), [
            'email' => 'active-bookkeeper@example.test',
            'password' => 'secret-password',
        ])->assertRedirect(route('pembukuan.dashboard'));

    }

    public function test_active_user_with_wrong_role_cannot_log_in(): void
    {
        $user = User::factory()->make([
            'role' => 'kasir',
            'email' => 'cashier-session@example.test',
        ]);
        $user->setAttribute('is_active', true);

        Auth::shouldReceive('userResolver')->andReturn(static fn (?string $guard = null): User => $user);
        Auth::shouldReceive('attempt')->once()->andReturnTrue();
        Auth::shouldReceive('logout')->once();

        $this->from(route('pembukuan.login'))
            ->post(route('pembukuan.login.store'), [
                'email' => 'cashier-session@example.test',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('pembukuan.login'))
            ->assertSessionHasErrors('email');

    }

    public function test_inactive_user_with_existing_session_is_denied_but_can_log_out(): void
    {
        $user = User::factory()->create(['role' => 'pembukuan', 'email' => 'disabled-session@example.test']);
        $user->setAttribute('is_active', false);
        $user->syncOriginalAttribute('is_active');

        $this->actingAs($user)
            ->getJson('/')
            ->assertForbidden();

        $this->post('/logout')->assertRedirect(route('pembukuan.login'));
        $this->assertGuest();
    }

    public function test_active_and_inactive_bearer_tokens_are_checked_and_revoked_tokens_are_rejected(): void
    {
        Route::get('/_test/bookkeeping-auth', static fn () => response()->json(['ok' => true]))
            ->middleware(['auth:sanctum', 'active', 'bookkeeping.role']);

        $activeUser = User::factory()->create(['role' => 'pembukuan', 'email' => 'active-token@example.test']);
        $activeToken = $activeUser->createToken('test', ['*']);
        Event::listen('eloquent.retrieved: '.User::class, function (User $retrievedUser) use ($activeUser): void {
            if ($retrievedUser->is($activeUser)) {
                $retrievedUser->setAttribute('is_active', true);
            }
        });
        $this->withToken($activeToken->plainTextToken)->getJson('/_test/bookkeeping-auth')->assertOk();
        $this->app['auth']->forgetGuards();

        $inactiveUser = User::factory()->create(['role' => 'pembukuan', 'email' => 'disabled-token@example.test']);
        $inactiveToken = $inactiveUser->createToken('test', ['*']);
        Event::listen('eloquent.retrieved: '.User::class, function (User $retrievedUser) use ($inactiveUser): void {
            if ($retrievedUser->is($inactiveUser)) {
                $retrievedUser->setAttribute('is_active', false);
            }
        });
        $this->withToken($inactiveToken->plainTextToken)->getJson('/_test/bookkeeping-auth')->assertForbidden();

        $activeToken->accessToken->delete();
        $this->app['auth']->forgetGuards();
        $this->withToken($activeToken->plainTextToken)->getJson('/_test/bookkeeping-auth')->assertUnauthorized();
    }

    public function test_shared_auth_login_rejects_inactive_identity(): void
    {
        config([
            'shared_auth.enabled' => true,
            'database.connections.auth' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('auth');

        Schema::connection('auth')->create('users', function ($table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active');
            $table->timestamps();
        });
        DB::connection('auth')->table('users')->insert([
            'name' => 'Inactive Shared User',
            'email' => 'inactive-shared@example.test',
            'password' => bcrypt('secret-password'),
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Route::post('/_test/shared-auth/login', [SharedAuthController::class, 'login']);

        $this->postJson('/_test/shared-auth/login', [
            'email' => 'inactive-shared@example.test',
            'password' => 'secret-password',
        ])->assertUnauthorized();
    }
}
