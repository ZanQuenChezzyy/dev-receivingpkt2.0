<?php

namespace App\Filament\PlanningSparepart\Resources\InvestmentItems\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvestmentLinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'Rincian MR/SR, PR & PO';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextInput::make('mr_sr_number')->label('No. MR / SR'),
                TextInput::make('procurex_number')->label('No. ProcureX'),
                TextInput::make('pr_number')->label('No. PR'),
                TextInput::make('pr_oe_value')->label('Nilai PR / OE (Rp)')->numeric(),
                TextInput::make('po_number')->label('No. PO'),
                TextInput::make('po_value_excl_ppn')->label('Nilai PO excl. PPN (Rp)')->numeric(),
                TextInput::make('line_status')->label('Status Baris'),
                Textarea::make('line_update')->label('Pembaruan')->rows(2)->columnSpanFull(),
            ]),
        ])->columns(1);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('line_index')->label('#')->alignCenter(),
                TextColumn::make('mr_sr_number')->label('No. MR/SR')->fontFamily('mono')->placeholder('-'),
                TextColumn::make('procurex_number')->label('ProcureX')->fontFamily('mono')->placeholder('-'),
                TextColumn::make('pr_number')->label('No. PR')->fontFamily('mono')->placeholder('-'),
                TextColumn::make('pr_oe_value')->label('Nilai PR/OE')->numeric(decimalPlaces: 0)->alignEnd()->placeholder('-'),
                TextColumn::make('po_number')->label('No. PO')->fontFamily('mono')->placeholder('-'),
                TextColumn::make('po_value_excl_ppn')->label('Nilai PO')->numeric(decimalPlaces: 0)->alignEnd()->placeholder('-'),
                TextColumn::make('line_status')->label('Status')->badge()->placeholder('-'),
                TextColumn::make('line_update')->label('Update')->wrap()->placeholder('-'),
            ])
            ->headerActions([
                CreateAction::make()->modalWidth('2xl'),
            ])
            ->recordActions([
                EditAction::make()->modalWidth('2xl'),
                DeleteAction::make(),
            ]);
    }
}
