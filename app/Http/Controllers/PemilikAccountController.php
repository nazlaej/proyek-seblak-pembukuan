<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PemilikAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->ensureOwner($request);
        $this->ensureLocalAccountManagement();

        return response()->json([
            'accounts' => User::query()
                ->where('role', 'pembukuan')
                ->orderBy('name')
                ->get()
                ->map(fn (User $account): array => $this->accountPayload($account))
                ->values(),
        ]);
    }

    public function update(Request $request, int $accountId): JsonResponse
    {
        $this->ensureOwner($request);
        $this->ensureLocalAccountManagement();

        $account = User::query()->where('role', 'pembukuan')->findOrFail($accountId);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account->id)],
            'password' => ['nullable', 'string', 'min:12'],
        ];
        $supportsActiveStatus = Schema::hasColumn('users', 'is_active');
        if ($supportsActiveStatus) {
            $rules['is_active'] = ['required', 'boolean'];
        }

        $validated = $request->validate($rules);

        $account->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);
        if ($supportsActiveStatus) {
            $account->is_active = (bool) $validated['is_active'];
        }
        if (filled($validated['password'] ?? null)) {
            $account->password = $validated['password'];
        }
        $account->save();

        if ($supportsActiveStatus && ! $account->is_active) {
            $account->tokens()->delete();
        }

        return response()->json([
            'message' => 'Akun Pembukuan berhasil diperbarui.',
            'account' => $this->accountPayload($account->refresh()),
        ]);
    }

    /**
     * @return array{id: int, name: string, email: string, role: string|null, is_active?: bool}
     */
    private function accountPayload(User $account): array
    {
        $payload = [
            'id' => $account->id,
            'name' => $account->name,
            'email' => $account->email,
            'role' => $account->role,
        ];

        if (array_key_exists('is_active', $account->getAttributes())) {
            $payload['is_active'] = (bool) $account->is_active;
        }

        return $payload;
    }

    private function ensureOwner(Request $request): void
    {
        abort_unless($request->user()?->role === 'pemilik', 403);
    }

    private function ensureLocalAccountManagement(): void
    {
        abort_if(
            (bool) config('shared_auth.enabled'),
            503,
            'Pengelolaan akun lokal Pembukuan dinonaktifkan saat autentikasi bersama digunakan.',
        );
    }
}
