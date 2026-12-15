<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;

class LoginController extends Controller
{
    use ApiResponse;

    /** bcrypt hash of a random string, checked when the email is unknown (constant timing). */
    private const DUMMY_HASH = '$2y$12$k.QhgQ6EAwkXOQJtNDhUj.MFoStVnFxAHjMeXiw63jXGe/teZ.TPO';

    /**
     * Authenticates a user by email and password and opens a session (HttpOnly cookie).
     *
     * Only requests from the SPA origins are stateful, so others get a 400. The email is matched
     * case-insensitively. An unknown email and a wrong password get the same answer, and a password
     * hash is checked in both cases so the response time does not tell them apart. The session id is
     * rotated on success.
     */
    public function login(Request $request): JsonResponse
    {
        if (! $request->hasSession()) {
            return $this->error('La connexion se fait depuis l\'application web.', 400);
        }

        $credentials = $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|max:255',
        ]);

        // shortcut: the unique index on users.email is case-sensitive, so two emails differing only by case
        // would make this lookup ambiguous; store emails lowercased once accounts can be created by users.
        $user = User::whereRaw('lower(email) = ?', [mb_strtolower($credentials['email'])])->first();
        $passwordHash = $user->password ?? self::DUMMY_HASH;

        if (! Hash::check($credentials['password'], $passwordHash) || ! $user) {
            Log::warning('Failed login attempt', ['ip' => $request->ip()]);

            return $this->error('Email ou mot de passe incorrect.', 401);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return $this->success(['name' => $user->name, 'role' => $user->role]);
    }

    /**
     * Closes the session of a SPA request, or revokes the API token of a Bearer request.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->noContent();
    }
}
