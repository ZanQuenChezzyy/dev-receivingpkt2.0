<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningVendors;

use App\Filament\PlanningNonSp\Resources\PlanningVendors\Pages\CreatePlanningVendor;
use App\Filament\PlanningNonSp\Resources\PlanningVendors\Pages\EditPlanningVendor;
use App\Filament\PlanningNonSp\Resources\PlanningVendors\Pages\ListPlanningVendors;
use App\Filament\Resources\Vendors\Schemas\VendorForm;
use App\Models\User;
use App\Models\Vendor;
use App\Services\PortalAccessService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PlanningVendorResource extends Resource
{
    protected static ?string $model = Vendor::class;

    protected static ?string $slug = 'master-rekanan';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::BuildingStorefront;

    protected static ?string $navigationLabel = 'Data Rekanan / Vendor';

    protected static ?string $modelLabel = 'Rekanan / Vendor';

    protected static ?string $pluralModelLabel = 'Data Rekanan / Vendor';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && app(PortalAccessService::class)->canAccessPanel($user, PortalAccessService::PANEL_PLANNING_NON_SP);
    }

    public static function canCreate(): bool
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return false;
        }

        return $user->hasAnyRole([
            PortalAccessService::ROLE_DEVELOPER,
            PortalAccessService::ROLE_DRAFTER_NON_SP,
            PortalAccessService::ROLE_REVIEWER_NON_SP,
        ]);
    }

    public static function canEdit(Model $record): bool
    {
        return static::canCreate();
    }

    public static function canDelete(Model $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole(PortalAccessService::ROLE_DEVELOPER);
    }

    public static function form(Schema $schema): Schema
    {
        return VendorForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('vendor_number')
                    ->label('No. Vendor SAP')
                    ->badge()
                    ->color('info')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Rekanan / Vendor')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('city')
                    ->label('Kota')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('salesperson')
                    ->label('Salesperson / PIC')
                    ->description(fn (Vendor $record): ?string => $record->telp_salesperson)
                    ->placeholder('-')
                    ->searchable(['salesperson', 'telp_salesperson']),
                TextColumn::make('telephone_1')
                    ->label('Telepon Kantor')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->formatStateUsing(static function (mixed $state): string {
                        $emails = Vendor::parseEmails($state);

                        return $emails === [] ? '-' : implode(', ', array_slice($emails, 0, 2));
                    })
                    ->tooltip(static function (Vendor $record): ?string {
                        $emails = Vendor::parseEmails($record->email);

                        return $emails === [] ? null : implode(', ', $emails);
                    })
                    ->wrap()
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (Vendor $record): bool => static::canEdit($record)),
            ])
            ->emptyStateHeading('Belum ada data rekanan / vendor')
            ->emptyStateDescription('Data rekanan yang terdaftar pada sistem akan tampil di sini.')
            ->emptyStateIcon('heroicon-o-building-storefront');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanningVendors::route('/'),
            'create' => CreatePlanningVendor::route('/create'),
            'edit' => EditPlanningVendor::route('/{record}/edit'),
        ];
    }
}
