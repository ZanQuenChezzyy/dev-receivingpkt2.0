<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChatMessage extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'reply_to_id',
        'body',
        'is_encrypted',
        'encryption_iv',
        'encryption_version',
        'sender_key_version',
        'recipient_key_version',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
        'attachment_encrypted',
        'attachment_expires_at',
        'attachment_expired_at',
    ];

    protected function casts(): array
    {
        return [
            'conversation_id' => 'integer',
            'sender_id' => 'integer',
            'reply_to_id' => 'integer',
            'is_encrypted' => 'boolean',
            'encryption_version' => 'integer',
            'sender_key_version' => 'integer',
            'recipient_key_version' => 'integer',
            'attachment_size' => 'integer',
            'attachment_encrypted' => 'boolean',
            'attachment_expires_at' => 'datetime',
            'attachment_expired_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id')->withTrashed();
    }

    public function hasActiveAttachment(): bool
    {
        if ($this->trashed() || blank($this->attachment_path) || $this->attachment_expired_at !== null) {
            return false;
        }

        return $this->attachment_expires_at === null || $this->attachment_expires_at->isFuture();
    }

    public function hasExpiredAttachment(): bool
    {
        if (blank($this->attachment_name)) {
            return false;
        }

        if ($this->attachment_expired_at !== null) {
            return true;
        }

        return $this->attachment_expires_at !== null && $this->attachment_expires_at->isPast();
    }

    public function attachmentExtension(): string
    {
        $source = (string) ($this->attachment_name ?: $this->attachment_path ?: '');

        return strtolower(pathinfo($source, PATHINFO_EXTENSION));
    }

    public function isImageAttachment(): bool
    {
        return str_starts_with((string) ($this->attachment_mime ?? ''), 'image/')
            || in_array($this->attachmentExtension(), ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    public function isPdfAttachment(): bool
    {
        return strtolower((string) ($this->attachment_mime ?? '')) === 'application/pdf'
            || $this->attachmentExtension() === 'pdf';
    }

    public function isSpreadsheetPreviewableAttachment(): bool
    {
        return in_array($this->attachmentExtension(), ['xlsx', 'csv'], true);
    }

    public function isDocxPreviewableAttachment(): bool
    {
        return $this->attachmentExtension() === 'docx';
    }

    public function attachmentPreviewKind(): ?string
    {
        if ($this->isImageAttachment()) {
            return 'image';
        }

        if ($this->isPdfAttachment()) {
            return 'pdf';
        }

        if ($this->isSpreadsheetPreviewableAttachment()) {
            return 'spreadsheet';
        }

        if ($this->isDocxPreviewableAttachment()) {
            return 'docx';
        }

        return null;
    }

    public function formattedAttachmentSize(): string
    {
        $bytes = (int) ($this->attachment_size ?? 0);
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return number_format($bytes / 1048576, 2, ',', '.').' MB';
    }
}
