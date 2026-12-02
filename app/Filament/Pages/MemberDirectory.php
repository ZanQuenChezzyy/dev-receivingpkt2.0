<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Pages\Page;

class MemberDirectory extends Page
{
    protected static ?string $slug = 'daftar-anggota';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.member-directory';

    public static function canAccess(): bool
    {
        return filament()->auth()->check();
    }

    public function mount(): void
    {
        $this->redirect(UserResource::getUrl('index'), navigate: true);
    }
}
