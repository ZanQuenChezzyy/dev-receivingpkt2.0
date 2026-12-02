<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Services\ProfileCoverOptimizer;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['cover_photo_url']) && is_string($data['cover_photo_url']) && trim($data['cover_photo_url']) !== '') {
            $data['cover_photo_url'] = app(ProfileCoverOptimizer::class)->optimizeStoredCover($data['cover_photo_url']);
        }

        return $data;
    }
}
