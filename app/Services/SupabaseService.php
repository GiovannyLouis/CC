<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SupabaseService
{
    protected string $url;
    protected string $anonKey;
    protected string $serviceRoleKey;

    public function __construct()
    {
        $this->url = rtrim((string) config('services.supabase.url'), '/');
        $this->anonKey = (string) config('services.supabase.anon_key');
        $this->serviceRoleKey = (string) config('services.supabase.service_role_key');
    }

    protected function serviceHeaders(): array
    {
        $headers = [
            'apikey' => $this->serviceRoleKey,
        ];

        // Legacy JWT service_role keys (eyJ...) need Authorization: Bearer.
        // Newer sb_secret_... keys are NOT JWTs and must only be sent in apikey.
        if (! str_starts_with($this->serviceRoleKey, 'sb_')) {
            $headers['Authorization'] = 'Bearer ' . $this->serviceRoleKey;
        }

        return $headers;
    }

    public function createConfirmedUser(string $email, string $password, string $username): array
    {
        $response = Http::withHeaders(array_merge($this->serviceHeaders(), [
            'Content-Type' => 'application/json',
        ]))->post("{$this->url}/auth/v1/admin/users", [
            'email' => $email,
            'password' => $password,
            'email_confirm' => true,
            'user_metadata' => [
                'username' => $username,
            ],
        ]);

        if ($response->failed()) {
            $body = $response->json() ?? [];
            $message = $body['msg'] ?? $body['error_description'] ?? $body['message'] ?? 'Registration failed.';

            return ['success' => false, 'message' => $message];
        }

        return ['success' => true, 'user' => $response->json()];
    }

    public function deleteUser(string $userId): void
    {
        Http::withHeaders($this->serviceHeaders())
            ->delete("{$this->url}/auth/v1/admin/users/{$userId}");
    }

    public function signInWithPassword(string $email, string $password): array
    {
        $response = Http::withHeaders([
            'apikey' => $this->anonKey,
            'Content-Type' => 'application/json',
        ])->post("{$this->url}/auth/v1/token?grant_type=password", [
            'email' => $email,
            'password' => $password,
        ]);

        if ($response->failed()) {
            $body = $response->json() ?? [];
            return [
                'success' => false,
                'error_code' => $body['error_code'] ?? $body['error'] ?? '',
                'message' => $body['msg'] ?? $body['error_description'] ?? $body['message'] ?? 'Invalid login credentials.',
            ];
        }

        return ['success' => true, 'data' => $response->json()];
    }

    public function refreshSession(string $refreshToken): array
    {
        $response = Http::withHeaders([
            'apikey' => $this->anonKey,
            'Content-Type' => 'application/json',
        ])->post("{$this->url}/auth/v1/token?grant_type=refresh_token", [
            'refresh_token' => $refreshToken,
        ]);

        if ($response->failed()) {
            return ['success' => false];
        }

        return ['success' => true, 'data' => $response->json()];
    }

    public function signOut(string $accessToken): void
    {
        Http::withHeaders([
            'apikey' => $this->anonKey,
            'Authorization' => 'Bearer ' . $accessToken,
        ])->post("{$this->url}/auth/v1/logout");
    }

    public function isUsernameTaken(string $username): bool
    {
        $response = Http::withHeaders([
            'apikey' => $this->anonKey,
        ])->get("{$this->url}/rest/v1/players", [
            'select' => 'id',
            'username' => 'eq.' . $username,
            'limit' => 1,
        ]);

        return $response->successful() && count($response->json() ?? []) > 0;
    }

    public function getPlayer(string $userId, ?string $accessToken = null): ?array
    {
        $headers = $accessToken
            ? ['apikey' => $this->anonKey, 'Authorization' => 'Bearer ' . $accessToken]
            : $this->serviceHeaders();

        $response = Http::withHeaders($headers)->get("{$this->url}/rest/v1/players", [
            'select' => 'id,username,clicks,updated_at',
            'id' => 'eq.' . $userId,
            'limit' => 1,
        ]);

        if ($response->failed()) {
            Log::error('Supabase getPlayer failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        }

        $rows = $response->json();
        return $rows[0] ?? null;
    }

    public function ensurePlayerExists(string $userId, string $username, ?string $accessToken = null): array
    {
        $existing = $this->getPlayer($userId, $accessToken);
        if ($existing) {
            return $existing;
        }

        $headers = $accessToken
            ? ['apikey' => $this->anonKey, 'Authorization' => 'Bearer ' . $accessToken]
            : $this->serviceHeaders();

        $response = Http::withHeaders(array_merge($headers, [
            'Content-Type' => 'application/json',
            'Prefer' => 'resolution=ignore-duplicates',
        ]))->post("{$this->url}/rest/v1/players?on_conflict=id", [
            'id' => $userId,
            'username' => $username,
            'clicks' => 0,
        ]);

        if ($response->failed()) {
            Log::error('Supabase ensurePlayerExists insert failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }

        return $this->getPlayer($userId, $accessToken) ?? [
            'id' => $userId,
            'username' => $username,
            'clicks' => 0,
            'updated_at' => now()->toIso8601String(),
        ];
    }

    public function getTopLeaderboard(int $limit = 10): array
    {
        $response = Http::withHeaders([
            'apikey' => $this->anonKey,
        ])->get("{$this->url}/rest/v1/players", [
            'select' => 'id,username,clicks,updated_at',
            'order' => 'clicks.desc,updated_at.asc',
            'limit' => $limit,
        ]);

        if ($response->failed()) {
            Log::error('Supabase getTopLeaderboard failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return [];
        }

        return $response->json() ?? [];
    }

    public function incrementClick(string $accessToken, int $amount = 1): array
    {
        $response = Http::withHeaders([
            'apikey' => $this->anonKey,
            'Authorization' => 'Bearer ' . $accessToken,
            'Content-Type' => 'application/json',
        ])->post("{$this->url}/rest/v1/rpc/increment_click", [
            'click_count' => $amount,
        ]);

        if ($response->status() === 401) {
            return ['success' => false, 'unauthorized' => true, 'message' => 'Session expired.'];
        }

        if ($response->failed()) {
            Log::error('Supabase incrementClick failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $body = $response->json() ?? [];
            return [
                'success' => false,
                'unauthorized' => false,
                'message' => $body['message'] ?? 'Database error recording click.',
            ];
        }

        return [
            'success' => true,
            'clicks' => (int) $response->json(),
        ];
    }
}