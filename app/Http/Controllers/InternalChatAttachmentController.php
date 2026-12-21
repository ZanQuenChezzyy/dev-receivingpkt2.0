<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\User;
use App\Services\InternalChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InternalChatAttachmentController extends Controller
{
    public function show(Request $request, int $message, InternalChatService $chatService): StreamedResponse|Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $chatMessage = ChatMessage::withTrashed()->with('conversation')->findOrFail($message);
        $conversation = $chatMessage->conversation;

        if ($conversation === null || ! $conversation->hasParticipant((int) $user->id)) {
            abort(403, 'Anda tidak memiliki akses ke lampiran ini.');
        }

        if ($chatMessage->trashed() || blank($chatMessage->attachment_name)) {
            abort(404, 'Lampiran tidak ditemukan.');
        }

        if ($chatService->expireAttachmentIfPastDue($chatMessage)) {
            abort(410, 'Lampiran sudah kedaluwarsa dan dihapus otomatis setelah 30 menit.');
        }

        $path = (string) ($chatMessage->attachment_path ?? '');
        if ($path === '' || ! Storage::disk(InternalChatService::ATTACHMENT_DISK)->exists($path)) {
            $chatMessage->forceFill([
                'attachment_path' => null,
                'attachment_expired_at' => $chatMessage->attachment_expired_at ?? now(),
            ])->save();

            abort(410, 'Lampiran sudah kedaluwarsa dan dihapus otomatis setelah 30 menit.');
        }

        $headers = [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        $downloadName = $chatMessage->attachment_name ?: basename($path);
        $forceDownload = $request->boolean('download');

        if ($forceDownload || ! $chatMessage->isImageAttachment()) {
            return Storage::disk(InternalChatService::ATTACHMENT_DISK)->download($path, $downloadName, $headers);
        }

        return Storage::disk(InternalChatService::ATTACHMENT_DISK)->response($path, $downloadName, $headers);
    }
}
