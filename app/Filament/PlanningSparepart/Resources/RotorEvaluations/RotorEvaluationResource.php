<?php

namespace App\Filament\PlanningSparepart\Resources\RotorEvaluations;

use App\Filament\PlanningSparepart\Resources\RotorEvaluations\Pages\ManageRotorEvaluations;
use App\Models\SpPlanRotorEvaluation;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class RotorEvaluationResource extends Resource
{
    protected static ?string $model = SpPlanRotorEvaluation::class;

    protected static ?string $slug = 'rotor-evaluations';

    protected static string|UnitEnum|null $navigationGroup = 'Kontrol & Cross-Check';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Cog6Tooth;

    protected static ?string $navigationLabel = 'Evaluasi Tim Rotor';

    protected static ?string $modelLabel = 'Evaluasi Rotor';

    protected static ?string $pluralModelLabel = 'Evaluasi Tim Rotor';

    protected static ?string $recordTitleAttribute = 'material_code';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextInput::make('material_code')->label('Kode Material')->required()->maxLength(40),
                TextInput::make('letter_number')->label('No. Surat')->maxLength(120),
                TextInput::make('description')->label('Deskripsi')->columnSpanFull(),
                TextInput::make('boh')->label('BOH')->numeric(),
                TextInput::make('uom')->label('UoM')->maxLength(20),
                TextInput::make('rop')->label('ROP')->numeric(),
                TextInput::make('max_stock')->label('Max Stock')->numeric(),
                Select::make('conclusion')
                    ->label('Kesimpulan')
                    ->options(['ORDER' => 'ORDER', 'TIDAK' => 'TIDAK'])
                    ->native(false),
                TextInput::make('recommendation_note')->label('Catatan Rekomendasi')->maxLength(180),
                Textarea::make('additional_note')->label('Keterangan Tambahan')->rows(2)->columnSpanFull(),
                Textarea::make('user_confirmation')->label('Konfirmasi User')->rows(2)->columnSpanFull(),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('row_no')
            ->columns([
                TextColumn::make('material_code')
                    ->label('Material & Deskripsi')
                    ->weight(FontWeight::Bold)
                    ->fontFamily('mono')
                    ->description(fn (SpPlanRotorEvaluation $record): string => Str::limit((string) $record->description, 56))
                    ->searchable(['material_code', 'description'])
                    ->sortable(),

                TextColumn::make('boh')
                    ->label('BOH / ROP / Max')
                    ->formatStateUsing(fn (SpPlanRotorEvaluation $record): string => number_format((float) $record->boh, 0, ',', '.').' / '.number_format((float) $record->rop, 0, ',', '.').' / '.number_format((float) $record->max_stock, 0, ',', '.'))
                    ->alignEnd(),

                TextColumn::make('abc_indicator')
                    ->label('ABC / PG')
                    ->formatStateUsing(fn (SpPlanRotorEvaluation $record): string => ($record->abc_indicator ?: '-').' • '.($record->purchasing_group ?: '-'))
                    ->badge()
                    ->color('gray'),

                TextColumn::make('recommendation_note')
                    ->label('Catatan Rekomendasi')
                    ->wrap()
                    ->searchable(),

                TextColumn::make('conclusion')
                    ->label('Kesimpulan')
                    ->badge()
                    ->placeholder('-')
                    ->color(fn (?string $state): string => match (strtoupper((string) $state)) {
                        'ORDER' => 'success',
                        'TIDAK' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('letter_number')
                    ->label('No. Surat')
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('conclusion')
                    ->label('Kesimpulan')
                    ->options(['ORDER' => 'ORDER', 'TIDAK' => 'TIDAK'])
                    ->native(false),
                SelectFilter::make('abc_indicator')
                    ->label('ABC')
                    ->options(['A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D'])
                    ->native(false),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('2xl'),
                DeleteAction::make(),
            ])
            ->striped()
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRotorEvaluations::route('/'),
        ];
    }
}
