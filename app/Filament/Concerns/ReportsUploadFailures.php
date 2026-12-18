<?php

namespace App\Filament\Concerns;

use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

trait ReportsUploadFailures
{
    /**
     * Menampilkan kegagalan unggah langsung di halaman tanpa memuat ulang:
     * notifikasi dikirim lewat event Livewire (tidak bergantung pada session) dan
     * pesan yang sama dipasang sebagai error pada kolom unggah, sehingga berkas
     * yang sudah dipilih tetap ada di formulir.
     */
    protected function failUpload(string $title, string $htmlBody, string $field): never
    {
        $notification = Notification::make()
            ->title($title)
            ->body($htmlBody)
            ->danger()
            ->persistent();

        $this->dispatch('notificationSent', notification: $notification->toArray());

        $plain = str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody);
        $plain = trim(html_entity_decode(strip_tags($plain)));

        throw ValidationException::withMessages([
            $field => $title.' — '.preg_replace("/\n{2,}/", "\n", $plain),
        ]);
    }
}
