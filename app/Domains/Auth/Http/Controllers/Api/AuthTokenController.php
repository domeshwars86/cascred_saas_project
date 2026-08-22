<?php

namespace App\Domains\Auth\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * The standard Sanctum "first-party token" pattern: exchange email/
 * password for a bearer token an API client stores and sends as
 * Authorization: Bearer <token>. Deliberately separate from Breeze's
 * session-based web login (AuthenticatedSessionController) - a browser
 * session cookie and an API token are different credentials for
 * different clients, not two ways to do the same thing.
 *
 * device_name is required (not just decorative) - Sanctum names each
 * token by it, letting a user later see/revoke "iPhone" vs "Postman"
 * independently rather than one undifferentiated token per account.
 */
class AuthTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            // Deliberately the same generic message whether the email
            // doesn't exist or the password is wrong - CLAUDE.md #43's
            // "never expose sensitive data" reasoning applied to
            // authentication itself: distinguishing the two would tell an
            // attacker which emails are registered.
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return response()->json([
            'token' => $user->createToken($validated['device_name'])->plainTextToken,
        ]);
    }
}
