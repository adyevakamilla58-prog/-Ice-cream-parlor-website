<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OAuthService
{

    public function findOrCreateUser(SocialiteUser $oauthUser, string $provider): User
    {
        Log::info('findOrCreateUser started', [
            'provider' => $provider,
            'email' => $oauthUser->getEmail(),
            'provider_id' => $oauthUser->getId()
        ]);

        $user = User::where('provider', $provider)
            ->where('provider_id', $oauthUser->getId())
            ->first();

        if ($user) {
            Log::info('User found by provider_id', ['user_id' => $user->id]);
            return $this->updateUserData($user, $oauthUser);
        }

        Log::info('User not found by provider_id, checking email');

        if ($oauthUser->getEmail()) {
            $existingUser = User::where('email', $oauthUser->getEmail())->first();

            if ($existingUser) {
                Log::info('User found by email', ['user_id' => $existingUser->id]);
                return $this->updateUserData($existingUser, $oauthUser, $provider);
            }
        }

        Log::info('Creating new user');

        return $this->createNewUser($oauthUser, $provider);
    }

    private function updateUserData(User $user, SocialiteUser $oauthUser, ?string $provider = null): User
    {
        Log::info('Updating user data', ['user_id' => $user->id]);

        $data = [
            'provider_id'    => $oauthUser->getId(),
            'avatar'         => $oauthUser->getAvatar(),
            'email_verified' => true,
        ];

        if ($provider) {
            $data['provider'] = $provider;
        }

        $user->update($data);

        $fresh = $user->fresh();
        Log::info('User updated successfully', ['user_id' => $fresh->id]);

        return $fresh;
    }

    private function createNewUser(SocialiteUser $oauthUser, string $provider): User
    {
        Log::info('Creating new OAuth user', ['email' => $oauthUser->getEmail()]);

        [$firstName, $lastName] = $this->splitName($oauthUser->getName());

        $user = User::create([
            'first_name'     => $firstName,
            'last_name'      => $lastName,
            'email'          => $oauthUser->getEmail(),
            'password'       => Hash::make(Str::random(32)),
            'phone'          => null,
            'role'           => 'user',
            'is_active'      => true,
            'email_verified' => true,
            'provider'       => $provider,
            'provider_id'    => $oauthUser->getId(),
            'avatar'         => $oauthUser->getAvatar(),
        ]);

        Log::info('New user created', ['user_id' => $user->id]);

        return $user;
    }

    private function splitName(?string $fullName): array
    {
        if (empty($fullName)) {
            return ['User', ''];
        }

        $parts = explode(' ', trim($fullName), 2);

        return [
            $parts[0] ?? 'User',
            $parts[1] ?? '',
        ];
    }
}
