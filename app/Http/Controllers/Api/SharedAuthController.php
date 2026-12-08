<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class SharedAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        abort_unless(config('shared_auth.enabled'), 404);
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $user = User::query()->where('email', $credentials['email'])->first();
        $service = (string) config('shared_auth.service');
        $roles = ['pembukuan', 'pemilik'];

        if (! $user || ! $user->is_active || ! $user->hasServiceRole($service, $roles)
            || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi tidak sesuai.'], 401);
        }
        $token = $user->createToken(
            'warung-seblak-shared-auth',
            $user->tokenAbilities(),
            now()->addMinutes((int) config('shared_auth.token_expiration_minutes', 480)),
        );

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->roleFor($service)],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        abort_unless(config('shared_auth.enabled'), 404);
        $token = $request->user()?->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken, 401);
        $token->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }
}
