<?php

namespace App\Filament\Resources\MaterialIssues\Tables;

use App\Filament\Exports\ExportMaterialIssueBulkAction;
use App\Filament\Exports\MaterialIssueExporter;
use App\Models\MaterialIssue;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\SparepartLoanHandoverService;
use App\Services\UserBadgeRenderer;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MaterialIssuesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ColumnGroup::make('Informasi Dokumen', [
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->visible(fn (): bool => Schema::hasColumn('material_issues', 'status'))
                        ->color(fn (?string $state): string => $state === MaterialIssue::STATUS_DRAFT ? 'warning' : 'success')
                        ->formatStateUsing(fn (?string $state): string => $state === MaterialIssue::STATUS_DRAFT ? 'Draft' : 'Final'),

                    TextColumn::make('jenis_mir')
                        ->label('Jenis')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'digital' => 'primary',
                            'manual' => 'warning',
                            default => 'gray',
                        })
                        ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                    TextColumn::make('mir_number')
                        ->label('No. MIR / Draft')
                        ->icon('heroicon-m-document-duplicate')
                        ->iconColor('primary')
                        ->color('primary')
                        ->weight(FontWeight::Bold)
                        ->searchable(query: function (Builder $query, string $search): void {
                            $query->where('mir_number', 'like', "%{$search}%");
                            if (Schema::hasColumn('material_issues', 'draft_code')) {
                                $query->orWhere('draft_code', 'like', "%{$search}%");
                            }
                        })
                        ->copyable()
                        ->sortable()
                        ->getStateUsing(function (MaterialIssue $record): ?string {
                            if ($record->isDraft()) {
                                return $record->draft_code ?: ('Draft #'.$record->id);
                            }

                            return $record->jenis_mir === 'manual' ? 'MIR Manual' : $record->mir_number;
                        }),

                    TextColumn::make('tanggal')
                        ->label('Tanggal')
                        ->icon(Heroicon::CalendarDays)
                        ->iconColor('gray')
                        ->date('d F Y')
                        ->sortable()
                        ->formatStateUsing(function ($state, $record) {
                            if ($record->jenis_mir === 'manual') {
                                return $record->created_at?->format('d F Y');
                            }

                            return $state ? Carbon::parse($state)->format('d F Y') : null;
                        }),
                ]),

                ColumnGroup::make('Detail Permintaan', [
                    TextColumn::make('purchase_order_issued_id')
                        ->label('Nomor PO')
                        ->icon('heroicon-m-shopping-cart')
                        ->weight(FontWeight::SemiBold)
                        ->searchable(query: function ($query, $search) {
                            $query->where('po_number', 'like', "%{$search}%")
                                ->orWhereHas('purchaseOrderIssued', function ($q) use ($search) {
                                    $q->where('purchase_order_no', 'like', "%{$search}%");
                                });
                        })
                        ->sortable()
                        ->getStateUsing(fn ($record) => $record->jenis_mir === 'manual' ? $record->po_number : $record->purchaseOrderIssued?->purchase_order_no),

                    TextColumn::make('diminta_oleh')
                        ->label('Diminta Oleh')
                        ->icon('heroicon-m-user')
                        ->searchable()
                        ->sortable(),

                    TextColumn::make('npk')
                        ->label('NPK')
                        ->searchable()
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('departemen')
                        ->label('Departemen')
                        ->icon('heroicon-m-building-office-2')
                        ->searchable()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('bagian')
                        ->label('Bagian')
                        ->searchable()
                        ->toggleable(isToggledHiddenByDefault: true),
                ]),

                ColumnGroup::make('Log Sistem', [
                    TextColumn::make('createdBy.name')
                        ->label('Dibuat Oleh')
                        ->html()
                        ->formatStateUsing(fn ($state, ?MaterialIssue $record) => UserBadgeRenderer::render($record?->createdBy))
                        ->searchable(query: fn (Builder $query, string $search): Builder => UserBadgeRenderer::searchQuery($query, 'createdBy', $search))
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('created_at')
                        ->label('Tgl Dibuat')
                        ->dateTime('d M Y H:i')
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('updated_at')
                        ->label('Tgl Diperbarui')
                        ->dateTime('d M Y H:i')
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),
                ]),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Dokumen')
                    ->visible(fn (): bool => Schema::hasColumn('material_issues', 'status'))
                    ->options([
                        MaterialIssue::STATUS_SUBMITTED => 'Final (Terkirim)',
                        MaterialIssue::STATUS_DRAFT => 'Draft (Menunggu Pengambilan)',
                    ]),
            ])
            ->recordActions([
                Action::make('lanjutkan_draft')
                    ->label('Lanjutkan Draft')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->button()
                    ->outlined()
                    ->color('warning')
                    ->url(fn (MaterialIssue $record): ?string => $record->isDraft() && ! empty($record->draft_code)
                        ? route('frontend.mir.create', ['draft' => $record->draft_code])
                        : null)
                    ->openUrlInNewTab()
                    ->visible(fn (MaterialIssue $record): bool => $record->isDraft() && ! empty($record->draft_code)),

                Action::make('lihat_dokumen')
                    ->label('Lihat Dokumen')
                    ->icon('heroicon-o-document-text')
                    ->button()
                    ->outlined()
                    ->color('warning')
                    ->url(fn (MaterialIssue $record): ?string => ($record->jenis_mir === 'manual' && ! empty($record->image_path)) ? Storage::url($record->image_path) : null)
                    ->openUrlInNewTab()
                    ->visible(fn ($record) => $record->jenis_mir === 'manual' && ! empty($record->image_path)),

                Action::make('cetak_mir')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->button()
                    ->outlined()
                    ->color('success')
                    ->url(fn (MaterialIssue $record): ?string => ($record->jenis_mir === 'digital' && ! $record->isDraft()) ? route('filament.admin.resources.material-issues.print', $record) : null)
                    ->openUrlInNewTab()
                    ->visible(fn (MaterialIssue $record): bool => $record->jenis_mir === 'digital' && ! $record->isDraft()),
                ActionGroup::make([
                    Action::make('handoff_loan_to_sparepart_warehouse')
                        ->label('Serahkan Peminjaman ke Pergudangan')
                        ->icon('heroicon-o-arrows-right-left')
                        ->color('success')
                        ->visible(fn (MaterialIssue $record): bool => ! $record->isDraft() && Schema::hasTable('sparepart_warehouses') && Schema::hasTable('sparepart_loan_receipts'))
                        ->fillForm(fn (MaterialIssue $record): array => [
                            'borrower_name' => $record->diminta_oleh,
                            'borrower_npk' => $record->npk,
                            'borrower_unit' => trim(($record->departemen ?? '').' '.($record->bagian ?? '')),
                            'material_code_sap' => $record->materialIssueDetails()->first()?->deliveryOrderReceiptDetail?->material_code ?? '',
                            'description' => $record->materialIssueDetails()->first()?->deliveryOrderReceiptDetail?->description ?? '',
                            'qty_borrowed' => (float) ($record->materialIssueDetails()->first()?->quantity_issued ?? 1),
                            'uom' => $record->materialIssueDetails()->first()?->deliveryOrderReceiptDetail?->uoi ?? 'EA',
                        ])
                        ->schema([
                            Select::make('sparepart_warehouse_id')
                                ->label('Gudang Sparepart Tujuan (SLoc)')
                                ->options(fn (): array => SparepartWarehouse::query()
                                    ->where('is_active', true)
                                    ->orderBy('storage_location')
                                    ->get()
                                    ->mapWithKeys(fn (SparepartWarehouse $wh): array => [
                                        $wh->id => "{$wh->storage_location} — {$wh->name} ({$wh->group_name})",
                                    ])
                                    ->all())
                                ->searchable()
                                ->required(),
                            TextInput::make('material_code_sap')->label('Kode Material SAP')->required(),
                            TextInput::make('description')->label('Deskripsi Material')->required(),
                            TextInput::make('qty_borrowed')->label('Qty Dipinjam')->numeric()->step('any')->required(),
                            TextInput::make('uom')->label('Satuan (UoM)')->default('EA')->required(),
                            TextInput::make('borrower_name')->label('Nama Peminjam')->required(),
                            TextInput::make('borrower_npk')->label('NPK Peminjam'),
                            TextInput::make('borrower_unit')->label('Unit Kerja Peminjam'),
                            DatePicker::make('return_due_date')->label('Batas Pengembalian'),
                            Textarea::make('notes')->label('Catatan Serah Terima')->rows(2),
                        ])
                        ->action(function (MaterialIssue $record, array $data): void {
                            $user = Auth::user();
                            if (! $user instanceof User) {
                                return;
                            }

                            $loan = app(SparepartLoanHandoverService::class)->handoffFromReceiving([
                                ...$data,
                                'source_type' => 'receiving_loan',
                                'material_issue_id' => $record->id,
                            ], $user);

                            Notification::make()
                                ->title('Diserahkan ke Pergudangan Sparepart')
                                ->body("Dokumen peminjaman {$loan->loan_no} telah dibuat dan menunggu konfirmasi gudang tujuan.")
                                ->success()
                                ->send();
                        }),
                    ViewAction::make()
                        ->color('gray')
                        ->slideOver(),
                    EditAction::make()
                        ->color('info')
                        ->slideOver(),
                    DeleteAction::make()
                        ->requiresConfirmation(),
                ])
                    ->label('')
                    ->icon(Heroicon::EllipsisHorizontal)
                    ->size(Size::Small)
                    ->color('info')
                    ->outlined()
                    ->button(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('cetak_mir_bulk')
                        ->label('Cetak MIR Terpilih')
                        ->icon('heroicon-o-printer')
                        ->color('success')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->implode(',');

                            return redirect()->route('filament.admin.resources.material-issues.print_bulk', ['ids' => $ids]);
                        }),
                    ExportMaterialIssueBulkAction::make()
                        ->exporter(MaterialIssueExporter::class)
                        ->icon(Heroicon::ArrowUpTray)
                        ->color('gray'),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada Material Issues (MIR)')
            ->emptyStateDescription('Buat catatan pengambilan barang baru melalui form MIR.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->defaultSort('id', 'desc');
    }
}
