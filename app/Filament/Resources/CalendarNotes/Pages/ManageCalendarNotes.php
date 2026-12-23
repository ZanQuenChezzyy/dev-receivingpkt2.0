<?php

namespace App\Filament\Resources\CalendarNotes\Pages;

use App\Filament\Resources\CalendarNotes\CalendarNoteResource;
use App\Models\CalendarNote;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ManageCalendarNotes extends ManageRecords
{
    protected static string $resource = CalendarNoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Catatan Kalender')
                ->icon(Heroicon::PlusCircle)
                ->modalHeading('Tambah Catatan Kalender')
                ->modalDescription('Catatan akan tampil pada kalender Dashboard khusus untuk unit ini.')
                ->modalWidth('lg')
                ->mutateDataUsing(function (array $data): array {
                    $data['unit_scope'] = CalendarNote::resolveCurrentUnitScope();
                    $data['created_by'] = Auth::id();

                    return $data;
                }),
        ];
    }
}
