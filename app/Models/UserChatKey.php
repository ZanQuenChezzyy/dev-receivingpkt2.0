<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserChatKey extends Model
{
    protected $fillable = [
        'user_id',
        'public_key_jwk',
        'encrypted_private_key',
        'key_salt',
        'key_iv',
        'key_version',
        'fingerprint',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'key_version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array{public_key_jwk: string, key_version: int, fingerprint: string}
     */
    public function toPublicPayload(): array
    {
        return [
            'public_key_jwk' => (string) $this->public_key_jwk,
            'key_version' => (int) $this->key_version,
            'fingerprint' => (string) $this->fingerprint,
        ];
    }

    /**
     * @return array{public_key_jwk: string, encrypted_private_key: string, key_salt: string, key_iv: string, key_version: int, fingerprint: string}
     */
    public function toOwnerPayload(): array
    {
        return [
            'public_key_jwk' => (string) $this->public_key_jwk,
            'encrypted_private_key' => (string) $this->encrypted_private_key,
            'key_salt' => (string) $this->key_salt,
            'key_iv' => (string) $this->key_iv,
            'key_version' => (int) $this->key_version,
            'fingerprint' => (string) $this->fingerprint,
        ];
    }
}
