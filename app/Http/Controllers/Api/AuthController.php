<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\GoogleLoginRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Register a new client account.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::query()->create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'role' => UserRole::Client,
        ]);

        return $this->tokenResponse($user, $request->validated('device_name'), 201);
    }

    /**
     * Authenticate an existing account.
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        if (! $user instanceof User || ! Hash::check($request->validated('password'), (string) $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        return $this->tokenResponse($user, $request->validated('device_name'));
    }

    /**
     * Authenticate a user through a Google access token.
     */
    public function google(GoogleLoginRequest $request): JsonResponse
    {
        $googleUser = Socialite::driver('google')
            ->stateless()
            ->userFromToken($request->validated('access_token'));

        $user = User::query()->firstOrNew(['email' => $googleUser->getEmail()]);

        $user->name ??= $googleUser->getName();
        $user->google_id = $googleUser->getId();
        $user->email_verified_at ??= now();
        $user->save();

        return $this->tokenResponse($user, $request->validated('device_name'));
    }

    /**
     * Get the authenticated user.
     */
    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }

    /**
     * Revoke the current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    /**
     * Build the token response for the given user.
     */
    private function tokenResponse(User $user, ?string $deviceName = null, int $status = 200): JsonResponse
    {
        $token = $user->createToken($deviceName ?: 'api')->plainTextToken;

        return response()->json([
            'user' => UserResource::make($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], $status);
    }
}
