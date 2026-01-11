<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthService
{
    /**
     * Get the Socialite redirect URL for a provider.
     */
    public function getRedirectUrl(string $provider): string
    {
        $this->validateProvider($provider);

        return Socialite::driver($provider)
            ->stateless()
            ->redirect()
            ->getTargetUrl();
    }

    /**
     * Handle the callback from the social provider and authenticate the user.
     */
    public function handleCallback(string $provider): User
    {
        $this->validateProvider($provider);

        $socialUser = Socialite::driver($provider)
            ->stateless()
            ->user();

        return $this->findOrCreateUser($socialUser, $provider);
    }

    /**
     * Find or create a user based on social provider data.
     */
    private function findOrCreateUser(SocialiteUser $socialUser, string $provider): User
    {
        return DB::transaction(function () use ($socialUser, $provider) {
            // Check if user exists with this provider ID
            $user = User::where([
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
            ])->first();

            if ($user) {
                // Update existing social user info
                $this->updateSocialUserInfo($user, $socialUser);
                return $user;
            }

            // Check if user exists with this email
            $user = User::where('email', $socialUser->getEmail())->first();

            if ($user) {
                // Link existing user to this provider
                $this->linkProviderToUser($user, $socialUser, $provider);
                return $user;
            }

            // Create new user
            return $this->createUserFromSocial($socialUser, $provider);
        });
    }

    /**
     * Create a new user from social provider data.
     */
    private function createUserFromSocial(SocialiteUser $socialUser, string $provider): User
    {
        $user = User::create([
            'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User',
            'email' => $socialUser->getEmail(),
            'email_verified_at' => now(),
            'password' => Hash::make(Str::random(32)), // Random password for social auth users
            'provider' => $provider,
            'provider_id' => $socialUser->getId(),
            'provider_token' => $socialUser->token,
            'provider_refresh_token' => $socialUser->refreshToken,
            'avatar' => $socialUser->getAvatar(),
        ]);

        Log::info('New user created via social auth', [
            'user_id' => $user->id,
            'provider' => $provider,
            'email' => $user->email,
        ]);

        return $user;
    }

    /**
     * Link a social provider to an existing user.
     */
    private function linkProviderToUser(User $user, SocialiteUser $socialUser, string $provider): void
    {
        $user->update([
            'provider' => $provider,
            'provider_id' => $socialUser->getId(),
            'provider_token' => $socialUser->token,
            'provider_refresh_token' => $socialUser->refreshToken,
            'avatar' => $socialUser->getAvatar() ?? $user->avatar,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        Log::info('Provider linked to existing user', [
            'user_id' => $user->id,
            'provider' => $provider,
        ]);
    }

    /**
     * Update social user information.
     */
    private function updateSocialUserInfo(User $user, SocialiteUser $socialUser): void
    {
        $user->update([
            'name' => $socialUser->getName() ?? $user->name,
            'avatar' => $socialUser->getAvatar() ?? $user->avatar,
            'provider_token' => $socialUser->token,
            'provider_refresh_token' => $socialUser->refreshToken,
        ]);

        Log::info('Social user info updated', [
            'user_id' => $user->id,
            'provider' => $user->provider,
        ]);
    }

    /**
     * Validate the provider is supported.
     */
    private function validateProvider(string $provider): void
    {
        $supportedProviders = ['google', 'github'];

        if (!in_array($provider, $supportedProviders)) {
            throw new \InvalidArgumentException(
                "Provider [{$provider}] is not supported. Supported providers: " . implode(', ', $supportedProviders)
            );
        }
    }

    /**
     * Unlink a social provider from a user.
     */
    public function unlinkProvider(User $user): void
    {
        // Only unlink if user has a password set (can still login normally)
        if (!$user->password) {
            throw new \RuntimeException('Cannot unlink provider: user has no password set.');
        }

        DB::transaction(function () use ($user) {
            $user->update([
                'provider' => null,
                'provider_id' => null,
                'provider_token' => null,
                'provider_refresh_token' => null,
            ]);

            Log::info('Provider unlinked from user', [
                'user_id' => $user->id,
            ]);
        });
    }
}

