<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Schemas;

use App\Enums\PlanningCommodityGroup;
use App\Models\PlanningPrDocument;
use App\Models\PlanningPrHistory;
use App\Models\PlanningPurchaseRequisition;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class PlanningPurchaseRequisitionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('stage_stepper_view')
                ->hiddenLabel()
                ->columnSpanFull()
                ->state(fn (PlanningPurchaseRequisition $record): HtmlString => new HtmlString(
                    view('filament.planning-non-sp.components.pr-stage-stepper', [
                        'currentStage' => $record->current_stage,
                        'isOnHold' => $record->is_on_hold,
                        'status' => $record->status,
                        'prNumber' => (string) ($record->pr_number ?? ''),
                        'procurementChannel' => $record->procurement_channel,
                    ])->render(),
                )),

            Grid::make(['default' => 1, 'xl' => 12])
                ->columnSpanFull()
                ->schema([
                    Group::make()
                        ->columnSpan(['default' => 1, 'xl' => 8])
                        ->schema([
                            Section::make('Identitas Purchase Requisition')
                                ->icon(Heroicon::OutlinedIdentification)
                                ->schema([
                                    Grid::make(['default' => 1, 'md' => 3])->schema([
                                        TextEntry::make('title')
                                            ->label('Judul Pengadaan')
                                            ->weight(FontWeight::Bold)
                                            ->columnSpan(['default' => 1, 'md' => 2]),

                                        TextEntry::make('commodity_group')
                                            ->label('Komoditas')
                                            ->badge()
                                            ->formatStateUsing(fn (mixed $state): string => PlanningCommodityGroup::tryFrom((string) $state)?->label() ?? (string) $state),
                                    ]),

                                    Grid::make(['default' => 1, 'md' => 4])->schema([
                                        TextEntry::make('pic.name')
                                            ->label('PIC Drafter')
                                            ->default('-'),

                                        TextEntry::make('pr_date')
                                            ->label('Tanggal PR')
                                            ->date('d/m/Y')
                                            ->placeholder('-'),

                                        TextEntry::make('target_eta_date')
                                            ->label('Target ETA')
                                            ->date('d/m/Y')
                                            ->placeholder('-'),

                                        TextEntry::make('source_type')
                                            ->label('Sumber')
                                            ->badge()
                                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                                'stock_rop' => 'Stok < ROP',
                                                'mr_sr' => 'MR / SR User',
                                                default => 'Manual',
                                            }),
                                    ]),

                                    TextEntry::make('hold_reason')
                                        ->label('Alasan Penahanan (Hold) Aktif')
                                        ->badge()
                                        ->color('danger')
                                        ->visible(fn (PlanningPurchaseRequisition $record): bool => $record->is_on_hold),
                                ]),

                            Section::make('Daftar Item Material & Owner Estimate')
                                ->icon(Heroicon::OutlinedCalculator)
                                ->schema([
                                    RepeatableEntry::make('items')
                                        ->hiddenLabel()
                                        ->schema([
                                            Grid::make(['default' => 1, 'md' => 5])->schema([
                                                TextEntry::make('material_code')
                                                    ->label('Kode SAP')
                                                    ->default('-')
                                                    ->weight(FontWeight::Bold),

                                                TextEntry::make('material_name')
                                                    ->label('Nama Material / Jasa')
                                                    ->columnSpan(['default' => 1, 'md' => 2]),

                                                TextEntry::make('quantity')
                                                    ->label('Kuantitas')
                                                    ->formatStateUsing(fn (mixed $state, $record): string => number_format((float) $state, 0, ',', '.').' '.($record->uom ?? '')),

                                                TextEntry::make('subtotal_idr')
                                                    ->label('Subtotal OE')
                                                    ->money('IDR', locale: 'id')
                                                    ->weight(FontWeight::Bold),
                                            ]),
                                        ]),
                                ]),

                            Section::make('Dokumen Teks PR SAP & Spesifikasi')
                                ->icon(Heroicon::OutlinedDocumentText)
                                ->schema([
                                    TextEntry::make('specification_text')
                                        ->label('Spesifikasi Teknis (SPEK)')
                                        ->default('-'),

                                    TextEntry::make('pr_sap_text')
                                        ->label('Teks PR SAP')
                                        ->default('-'),
                                ]),
                        ]),

                    Group::make()
                        ->columnSpan(['default' => 1, 'xl' => 4])
                        ->schema([
                            TextEntry::make('view_summary_sidebar')
                                ->hiddenLabel()
                                ->state(function (PlanningPurchaseRequisition $record): HtmlString {
                                    $documents = $record->documents()
                                        ->orderBy('doc_type')
                                        ->get()
                                        ->map(fn (PlanningPrDocument $doc): array => [
                                            'doc_type' => $doc->doc_type,
                                            'file_name' => $doc->file_name,
                                        ])
                                        ->all();

                                    $histories = $record->histories()
                                        ->with('actor')
                                        ->latest('id')
                                        ->limit(8)
                                        ->get()
                                        ->map(fn (PlanningPrHistory $h): array => [
                                            'actor' => $h->actor?->name ?? 'Sistem',
                                            'action' => str_replace('_', ' ', ucfirst($h->action)),
                                            'notes' => $h->notes,
                                            'at' => $h->created_at?->format('d/m/Y H:i') ?? '-',
                                        ])
                                        ->all();

                                    return new HtmlString(
                                        view('filament.planning-non-sp.components.pr-live-summary', [
                                            'totalOe' => (float) $record->total_oe_idr,
                                            'itemCount' => $record->items()->count(),
                                            'poCount' => $record->pos()->count(),
                                            'prNumber' => (string) ($record->pr_number ?? ''),
                                            'placeholderCount' => substr_count((string) ($record->pr_sap_text ?? ''), '[ISI]'),
                                            'hasSapPrint' => filled($record->sap_pr_print_path),
                                            'oeFormat' => $record->oe_format,
                                            'documents' => $documents,
                                            'histories' => $histories,
                                        ])->render(),
                                    );
                                }),
                        ]),
                ]),
        ]);
    }
}
