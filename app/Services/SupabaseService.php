<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class SupabaseService
{
    private string $url;
    private string $key;
    private string $bucket;

    public function __construct()
    {
        $this->url = (string) config('services.supabase.url', '');
        $this->key = (string) config('services.supabase.key', '');
        $this->bucket = (string) config('services.supabase.face_bucket', 'user-faces');
    }

    private function ensureConfigured(): void
    {
        if ($this->url === '' || $this->key === '') {
            throw new RuntimeException('Supabase credentials missing. Set SUPABASE_URL and SUPABASE_KEY in .env.');
        }
    }

    private function headers(array $extra = []): array
    {
        $headers = [
            'apikey' => $this->key,
        ];

        if (substr_count($this->key, '.') === 2) {
            $headers['Authorization'] = 'Bearer ' . $this->key;
        }

        return array_merge($headers, $extra);
    }

    private function http(int $timeout = 15, array $extraHeaders = []): PendingRequest
    {
        return Http::connectTimeout(10)
            ->timeout($timeout)
            ->withOptions([
                'version' => '1.1',
                'force_ip_resolve' => 'v4',
            ])
            ->withHeaders($this->headers($extraHeaders));
    }

    public function findUserById(string $id): ?User
    {
        $this->ensureConfigured();

        $response = $this->http(15)
            ->get($this->url . '/rest/v1/users', [
                'id' => 'eq.' . $id,
                'select' => '*',
                'limit' => 1,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Supabase lookup error: ' . $response->body());
        }

        $rows = $response->json();

        return isset($rows[0]) ? User::fromSupabaseRow($rows[0]) : null;
    }

    public function findUserByEmail(string $email): ?User
    {
        $this->ensureConfigured();

        $response = $this->http(15)
            ->get($this->url . '/rest/v1/users', [
                'email' => 'eq.' . strtolower(trim($email)),
                'select' => '*',
                'limit' => 1,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Supabase lookup error: ' . $response->body());
        }

        $rows = $response->json();

        return isset($rows[0]) ? User::fromSupabaseRow($rows[0]) : null;
    }

    public function createUser(string $email, string $username, string $hashedPassword): User
    {
        $this->ensureConfigured();

        $response = $this->http(15, [
            'Content-Type' => 'application/json',
            'Prefer' => 'return=representation',
        ])->post($this->url . '/rest/v1/users', [
            'email' => strtolower(trim($email)),
            'username' => trim($username),
            'password' => $hashedPassword,
            'user_face' => null,
        ]);

        if ($response->status() === 409) {
            throw new RuntimeException('An account with this email already exists.');
        }

        if ($response->failed()) {
            $msg = $response->json('message') ?? $response->body();
            throw new RuntimeException('Failed to create user in Supabase: ' . $msg);
        }

        $rows = $response->json();
        if (!isset($rows[0])) {
            throw new RuntimeException('Supabase did not return the created user.');
        }

        return User::fromSupabaseRow($rows[0]);
    }

    public function updateUserFace(string $userId, ?string $storagePath): User
    {
        $this->ensureConfigured();

        $response = $this->http(15, [
            'Content-Type' => 'application/json',
            'Prefer' => 'return=representation',
        ])->patch($this->url . '/rest/v1/users?id=eq.' . urlencode($userId), [
            'user_face' => $storagePath,
            'updated_at' => now()->toIso8601String(),
        ]);

        if ($response->failed()) {
            $msg = $response->json('message') ?? $response->body();
            throw new RuntimeException('Failed to update user face in Supabase: ' . $msg);
        }

        $rows = $response->json();
        if (!isset($rows[0])) {
            throw new RuntimeException('User record not found during update.');
        }

        return User::fromSupabaseRow($rows[0]);
    }

    public function uploadFaceImage(string $userId, UploadedFile $file): string
    {
        $this->ensureConfigured();

        $rawBytes = file_get_contents($file->getRealPath());
        if ($rawBytes === false) {
            throw new RuntimeException('Could not read uploaded face file.');
        }

        $mimeType = $file->getMimeType() ?: 'image/jpeg';
        $ext = $file->guessExtension() ?: 'jpg';
        $objectPath = sprintf('faces/%s/%s.%s', $userId, Str::uuid()->toString(), $ext);

        $uploadUrl = sprintf('%s/storage/v1/object/%s/%s', $this->url, $this->bucket, $objectPath);

        $response = $this->http(30, [
            'x-upsert' => 'true',
        ])->withBody($rawBytes, $mimeType)->post($uploadUrl);

        if ($response->failed()) {
            $msg = $response->json('message') ?? $response->body();
            throw new RuntimeException('Failed to upload face to Supabase Storage: ' . $msg);
        }

        return $objectPath;
    }

    /**
     * @return array{bytes: string, mime_type: string}
     */
    public function downloadFaceImage(string $objectPath): array
    {
        $this->ensureConfigured();

        $downloadUrl = sprintf('%s/storage/v1/object/authenticated/%s/%s', $this->url, $this->bucket, $objectPath);

        $response = $this->http(30)->get($downloadUrl);

        if ($response->failed()) {
            throw new RuntimeException('Failed to download reference face from Supabase Storage.');
        }

        $mimeType = $response->header('Content-Type') ?: '';
        if ($mimeType === '' || str_contains($mimeType, 'octet-stream')) {
            $ext = strtolower(pathinfo($objectPath, PATHINFO_EXTENSION));
            $mimeType = match ($ext) {
                'png' => 'image/png',
                'webp' => 'image/webp',
                default => 'image/jpeg',
            };
        }

        return [
            'bytes' => $response->body(),
            'mime_type' => $mimeType,
        ];
    }

    public function deleteFaceImage(string $objectPath): void
    {
        $this->ensureConfigured();

        $deleteUrl = sprintf('%s/storage/v1/object/%s', $this->url, $this->bucket);

        $this->http(15, [
            'Content-Type' => 'application/json',
        ])->delete($deleteUrl, [
            'prefixes' => [$objectPath],
        ]);
    }
}