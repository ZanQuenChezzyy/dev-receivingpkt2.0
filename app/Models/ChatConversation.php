<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatConversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_one_id',
        'user_two_id',
        'user_one_last_read_message_id',
        'user_two_last_read_message_id',
        'last_message_id',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'user_one_id' => 'integer',
            'user_two_id' => 'integer',
            'user_one_last_read_message_id' => 'integer',
            'user_two_last_read_message_id' => 'integer',
            'last_message_id' => 'integer',
            'last_message_at' => 'datetime',
        ];
    }

    public function userOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    public function userTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_two_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    public function lastMessage(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'last_message_id')->withTrashed();
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where(function (Builder $sub) use ($userId): void {
            $sub->where('user_one_id', $userId)
                ->orWhere('user_two_id', $userId);
        });
    }

    public function hasParticipant(int $userId): bool
    {
        return (int) $this->user_one_id === $userId || (int) $this->user_two_id === $userId;
    }

    public function otherParticipant(int $userId): ?User
    {
        if ((int) $this->user_one_id === $userId) {
            return $this->userTwo;
        }

        if ((int) $this->user_two_id === $userId) {
            return $this->userOne;
        }

        return null;
    }

    public function lastReadMessageIdFor(int $userId): ?int
    {
        if ((int) $this->user_one_id === $userId) {
            return $this->user_one_last_read_message_id;
        }

        if ((int) $this->user_two_id === $userId) {
            return $this->user_two_last_read_message_id;
        }

        return null;
    }

    public function otherLastReadMessageIdFor(int $userId): ?int
    {
        if ((int) $this->user_one_id === $userId) {
            return $this->user_two_last_read_message_id;
        }

        if ((int) $this->user_two_id === $userId) {
            return $this->user_one_last_read_message_id;
        }

        return null;
    }
}
