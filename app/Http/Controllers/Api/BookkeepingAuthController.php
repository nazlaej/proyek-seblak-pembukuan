<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

class BookkeepingAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user
            || (array_key_exists('is_active', $user->getAttributes()) && ! $user->is_active)
            || ! $user->canAccessBookkeeping()
            || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau kata sandi tidak sesuai.',
            ], 401);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $token = $user->createToken(
            'warung-seblak-pembukuan-auth',
            $user->tokenAbilities(),
        );

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $plainTextToken = $request->bearerToken();
        if ($plainTextToken !== null) {
            $tokenModel = Sanctum::personalAccessTokenModel();
            $token = $tokenModel::findToken($plainTextToken);
            if ($token !== null) {
                abort_unless($token->tokenable?->is($request->user()), 403);
                $token->delete();
            }
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logout berhasil.']);
    }
}
