<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateOnboardingRequest;
use App\Models\User;
use App\Services\SocialAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly SocialAuthService $socialAuthService
    ) {}
    /**
     * Register a new user.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Create token with abilities (Laravel 12 feature)
        $token = $user->createToken(
            name: 'api-token',
            abilities: ['*'],
            expiresAt: now()->addDays(30)
        );

        return response()->json([
            'message' => 'Registration successful',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'onboarding_completed_at' => $user->onboarding_completed_at,
                'created_at' => $user->created_at,
            ],
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ], 201);
    }

    /**
     * Login user and create token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Revoke all existing tokens for the user before creating a new one
        $user->tokens()->delete();

        // Create token with abilities and expiration
        $token = $user->createToken(
            name: 'api-token',
            abilities: ['*'],
            expiresAt: now()->addDays(30)
        );

        return response()->json([
            'message' => 'Login successful',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'onboarding_completed_at' => $user->onboarding_completed_at,
            ],
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Logout user (revoke token).
     */
    public function logout(Request $request): JsonResponse
    {
        // Revoke the token that was used to authenticate the current request
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Logout from all devices (revoke all tokens).
     */
    public function logoutAll(Request $request): JsonResponse
    {
        // Revoke all tokens for the user
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Logged out from all devices successfully',
        ]);
    }

    /**
     * Get the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'email_verified_at' => $request->user()->email_verified_at,
                'avatar' => $request->user()->avatar,
                'provider' => $request->user()->provider,
                'status' => $request->user()->status,
                'focus_area' => $request->user()->focus_area,
                'referral_source' => $request->user()->referral_source,
                'onboarding_completed_at' => $request->user()->onboarding_completed_at,
                'created_at' => $request->user()->created_at,
                'updated_at' => $request->user()->updated_at,
            ],
        ]);
    }

    /**
     * Redirect to social provider authentication page.
     */
    public function socialRedirect(string $provider): JsonResponse
    {
        try {
            $redirectUrl = $this->socialAuthService->getRedirectUrl($provider);

            return response()->json([
                'redirect_url' => $redirectUrl,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Handle callback from social provider.
     */
    public function socialCallback(string $provider): JsonResponse
    {
        try {
            $user = $this->socialAuthService->handleCallback($provider);

            // Create token with abilities and expiration (Laravel 12)
            $token = $user->createToken(
                name: 'social-auth-token',
                abilities: ['*'],
                expiresAt: now()->addDays(30)
            );

            return response()->json([
                'message' => 'Social authentication successful',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                    'provider' => $user->provider,
                    'onboarding_completed_at' => $user->onboarding_completed_at,
                ],
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Social authentication failed',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unlink social provider from authenticated user.
     */
    public function unlinkSocialProvider(Request $request): JsonResponse
    {
        try {
            $this->socialAuthService->unlinkProvider($request->user());

            return response()->json([
                'message' => 'Social provider unlinked successfully',
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Update user onboarding information.
     */
    public function updateOnboarding(UpdateOnboardingRequest $request): JsonResponse
    {
        $user = $request->user();

        // Update only the fields that are provided
        $dataToUpdate = array_filter([
            'status' => $request->input('status'),
            'focus_area' => $request->input('focus_area'),
            'referral_source' => $request->input('referral_source'),
        ], fn($value) => !is_null($value));

        // Update the user's onboarding fields
        // Note: onboarding_completed_at is NOT set here
        // Use the /api/auth/onboarding/complete endpoint to mark onboarding as complete
        $user->update($dataToUpdate);

        return response()->json([
            'message' => 'Onboarding information updated successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'focus_area' => $user->focus_area,
                'referral_source' => $user->referral_source,
                'onboarding_completed_at' => $user->onboarding_completed_at,
            ],
        ]);
    }

    /**
     * Mark onboarding as complete.
     */
    public function completeOnboarding(Request $request): JsonResponse
    {
        $user = $request->user();

        // Mark onboarding as completed
        $user->update([
            'onboarding_completed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Onboarding marked as complete',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'focus_area' => $user->focus_area,
                'referral_source' => $user->referral_source,
                'onboarding_completed_at' => $user->onboarding_completed_at,
            ],
        ]);
    }
}

