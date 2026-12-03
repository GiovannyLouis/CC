<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable;

class User implements Authenticatable
{
    public function __construct(
        public string $id,
        public string $email,
        public string $username,
        public string $password,
        public ?string $user_face = null,
    ) {}

    public static function fromSupabaseRow(array $row): self
    {
        return new self(
            id: (string) $row['id'],
            email: (string) $row['email'],
            username: (string) $row['username'],
            password: (string) $row['password'],
            user_face: isset($row['user_face']) && $row['user_face'] !== '' ? (string) $row['user_face'] : null,
        );
    }

    public function hasFace(): bool
    {
        return !empty($this->user_face);
    }

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->id;
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return $this->password;
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        // Not used
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}