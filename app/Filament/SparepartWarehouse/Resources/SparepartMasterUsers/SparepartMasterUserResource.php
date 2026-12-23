<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartMasterUsers;

use App\Filament\SparepartWarehouse\Resources\SparepartMasterUsers\Pages\CreateSparepartMasterUser;
use App\Filament\SparepartWarehouse\Resources\SparepartMasterUsers\Pages\EditSparepartMasterUser;
use App\Filament\SparepartWarehouse\Resources\SparepartMasterUsers\Pages\ListSparepartMasterUsers;
use App\Models\SparepartMasterUser;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SparepartMasterUserResource extends Resource
{
    protected static ?string $model = SparepartMasterUser::class;

    protected static ?string $slug = 'sparepart-master-users';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $navigationLabel = 'Master User (NPK)';

    protected static ?string $modelLabel = 'Master User';

    protected static ?string $pluralModelLabel = 'Master User (NPK)';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Referensi Pemohon / User Pengambil')
                    ->icon('heroicon-o-identification')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('npk')
                            ->label('NPK SAP')
                            ->required()
                            ->maxLength(64),
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(180),
                        TextInput::make('unit_kerja')
                            ->label('Unit Kerja')
                            ->maxLength(180),
                        TextInput::make('no_hp')
                            ->label('No. HP')
                            ->maxLength(50),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->defaultSort('name')
            ->columns([
                TextColumn::make('npk')->label('NPK SAP')->fontFamily('mono')->weight('bold')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('unit_kerja')->label('Unit Kerja')->searchable()->sortable()->placeholder('-'),
                TextColumn::make('no_hp')->label('No. HP')->placeholder('-'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (SparepartMasterUser $record): bool => static::canEdit($record)),
            ])
            ->emptyStateHeading('Belum ada master user (NPK)')
            ->emptyStateDescription('Tambahkan data pemohon berdasarkan NPK agar dapat dipilih pada pengambilan material.')
            ->emptyStateIcon('heroicon-o-identification');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSparepartMasterUsers::route('/'),
            'create' => CreateSparepartMasterUser::route('/create'),
            'edit' => EditSparepartMasterUser::route('/{record}/edit'),
        ];
    }
}
