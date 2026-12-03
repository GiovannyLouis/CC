<?php

namespace App\Providers;

use App\Services\SupabaseService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Hash;

class SupabaseUserProvider implements UserProvider
{
    public function __construct(
        private readonly SupabaseService $supabaseService,
    ) {}

    public function retrieveById($identifier): ?Authenticatable
    {
        return $this->supabaseService->findUserById((string) $identifier);
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token): void
    {
        // Not used
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        if (empty($credentials['email'])) {
            return null;
        }

        return $this->supabaseService->findUserByEmail((string) $credentials['email']);
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        return Hash::check((string) ($credentials['password'] ?? ''), $user->getAuthPassword());
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
        // Not required
    }
}