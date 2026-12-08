<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas;

use App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\Pages\CreatePlanningUnitPeminta;
use App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\Pages\EditPlanningUnitPeminta;
use App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\Pages\ListPlanningUnitPemintas;
use App\Models\RequestingUnit;
use App\Models\User;
use App\Services\PortalAccessService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PlanningUnitPemintaResource extends Resource
{
    protected static ?string $model = RequestingUnit::class;

    protected static ?string $slug = 'master-unit-peminta';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::BuildingOffice2;

    protected static ?string $navigationLabel = 'Unit Kerja Peminta & PIC';

    protected static ?string $modelLabel = 'Unit Kerja Peminta';

    protected static ?string $pluralModelLabel = 'Unit Kerja Peminta & PIC';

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
            PortalAccessService::ROLE_ADMIN_SURAT,
            PortalAccessService::ROLE_PPBJ,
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
        return $schema
            ->components([
                Section::make('Identitas Unit Kerja & Alias Requisitioner')
                    ->description('Daftar unit peminta MR/SR, PR, dan klarifikasi teknis beserta kode alias SAP.')
                    ->icon('heroicon-o-building-office-2')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Unit Kerja / Bagian')
                            ->placeholder('Contoh: RENDALHAR P1A')
                            ->prefixIcon('heroicon-o-building-office-2')
                            ->required()
                            ->maxLength(150),

                        Toggle::make('is_active')
                            ->label('Unit Kerja Aktif')
                            ->helperText('Nonaktifkan bila unit sudah tidak beroperasi atau digabung.')
                            ->default(true)
                            ->inline(false),

                        TagsInput::make('requisitioner_aliases')
                            ->label('Alias Kode Requisitioner SAP')
                            ->placeholder('Ketik kode alias lalu Enter (misal: RDH-P1A)...')
                            ->splitKeys(['Tab', ',', ';'])
                            ->columnSpanFull(),
                    ]),

                Section::make('PIC Unit Kerja Peminta')
                    ->description('Kontak utama penerima notifikasi email klarifikasi teknis & tindak lanjut MR/SR.')
                    ->icon('heroicon-o-user')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('pic_name')
                            ->label('Nama PIC')
                            ->placeholder('Nama lengkap PIC unit')
                            ->prefixIcon('heroicon-o-user')
                            ->maxLength(150),
                        TextInput::make('pic_npk')
                            ->label('NPK PIC')
                            ->placeholder('Contoh: KNEB123456')
                            ->prefixIcon('heroicon-o-identification')
                            ->maxLength(50),
                        TextInput::make('pic_email')
                            ->label('Email PIC (Zimbra / Korporat)')
                            ->email()
                            ->placeholder('nama@pupukkaltim.com')
                            ->prefixIcon('heroicon-o-envelope')
                            ->maxLength(180),
                        TextInput::make('pic_phone')
                            ->label('No. Telepon / Ext. PIC')
                            ->tel()
                            ->placeholder('0812-xxxx / Ext. xxxx')
                            ->prefixIcon('heroicon-o-phone')
                            ->maxLength(60),
                    ]),

                Section::make('Pejabat Persetujuan Unit (AVP & VP)')
                    ->description('Data pejabat eskalasi bila jawaban klarifikasi melewati SLA 3 hari kerja.')
                    ->icon('heroicon-o-shield-check')
                    ->columnSpanFull()
                    ->collapsible()
                    ->columns(2)
                    ->schema([
                        TextInput::make('avp_name')
                            ->label('Nama AVP Unit')
                            ->prefixIcon('heroicon-o-user')
                            ->maxLength(150),
                        TextInput::make('avp_title')
                            ->label('Jabatan AVP')
                            ->placeholder('Contoh: AVP Rendalhar P1A')
                            ->maxLength(150),
                        TextInput::make('avp_email')
                            ->label('Email AVP')
                            ->email()
                            ->prefixIcon('heroicon-o-envelope')
                            ->maxLength(180),
                        TextInput::make('avp_phone')
                            ->label('Telepon AVP')
                            ->tel()
                            ->prefixIcon('heroicon-o-phone')
                            ->maxLength(60),
                        TextInput::make('vp_name')
                            ->label('Nama VP Unit')
                            ->prefixIcon('heroicon-o-user')
                            ->maxLength(150),
                        TextInput::make('vp_title')
                            ->label('Jabatan VP')
                            ->maxLength(150),
                        TextInput::make('vp_email')
                            ->label('Email VP')
                            ->email()
                            ->prefixIcon('heroicon-o-envelope')
                            ->maxLength(180),
                        TextInput::make('vp_phone')
                            ->label('Telepon VP')
                            ->tel()
                            ->prefixIcon('heroicon-o-phone')
                            ->maxLength(60),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Unit Kerja Peminta')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('pic_name')
                    ->label('PIC Unit')
                    ->description(fn (RequestingUnit $record): ?string => $record->pic_email)
                    ->placeholder('-')
                    ->searchable(['pic_name', 'pic_email', 'pic_npk']),
                TextColumn::make('pic_phone')
                    ->label('Kontak PIC')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('avp_name')
                    ->label('AVP Unit')
                    ->description(fn (RequestingUnit $record): ?string => $record->avp_email)
                    ->placeholder('-')
                    ->searchable(['avp_name', 'avp_email']),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Unit')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (RequestingUnit $record): bool => static::canEdit($record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanningUnitPemintas::route('/'),
            'create' => CreatePlanningUnitPeminta::route('/create'),
            'edit' => EditPlanningUnitPeminta::route('/{record}/edit'),
        ];
    }
}
