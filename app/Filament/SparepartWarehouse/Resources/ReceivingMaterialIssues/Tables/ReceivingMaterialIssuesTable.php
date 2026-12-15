<?php

namespace App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\Tables;

use App\Models\MaterialIssue;
use App\Services\UserBadgeRenderer;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class ReceivingMaterialIssuesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ColumnGroup::make('Informasi Dokumen', [
                    TextColumn::make('jenis_mir')
                        ->label('Jenis')
                        ->badge()
                        ->color(fn (?string $state): string => match ($state) {
                            'digital' => 'primary',
                            'manual' => 'warning',
                            default => 'gray',
                        })
                        ->formatStateUsing(fn (?string $state): string => ucfirst((string) $state)),

                    TextColumn::make('mir_number')
                        ->label('No. MIR')
                        ->icon('heroicon-m-document-duplicate')
                        ->iconColor('primary')
                        ->color('primary')
                        ->weight(FontWeight::Bold)
                        ->searchable()
                        ->copyable()
                        ->sortable()
                        ->formatStateUsing(fn ($state, MaterialIssue $record): string => $record->jenis_mir === 'manual' ? 'MIR Manual' : (string) ($state ?? '-')),

                    TextColumn::make('tanggal')
                        ->label('Tanggal')
                        ->icon(Heroicon::CalendarDays)
                        ->iconColor('gray')
                        ->sortable()
                        ->formatStateUsing(function ($state, MaterialIssue $record): ?string {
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
                        ->searchable(query: function (Builder $query, string $search): void {
                            $query->where('po_number', 'like', "%{$search}%")
                                ->orWhereHas('purchaseOrderIssued', function (Builder $q) use ($search): void {
                                    $q->where('purchase_order_no', 'like', "%{$search}%");
                                });
                        })
                        ->sortable()
                        ->getStateUsing(fn (MaterialIssue $record): ?string => $record->jenis_mir === 'manual'
                            ? $record->po_number
                            : $record->purchaseOrderIssued?->purchase_order_no),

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
                        ->toggleable(),

                    TextColumn::make('bagian')
                        ->label('Bagian')
                        ->searchable()
                        ->toggleable(isToggledHiddenByDefault: true),
                ]),

                ColumnGroup::make('Log Sistem', [
                    TextColumn::make('createdBy.name')
                        ->label('Dibuat Oleh')
                        ->html()
                        ->formatStateUsing(fn ($state, ?MaterialIssue $record): string => UserBadgeRenderer::render($record?->createdBy))
                        ->searchable(query: fn (Builder $query, string $search): Builder => UserBadgeRenderer::searchQuery($query, 'createdBy', $search))
                        ->toggleable(isToggledHiddenByDefault: true),

                    TextColumn::make('created_at')
                        ->label('Tgl Dibuat')
                        ->dateTime('d M Y H:i')
                        ->sortable()
                        ->toggleable(isToggledHiddenByDefault: true),
                ]),
            ])
            ->filters([
                SelectFilter::make('jenis_mir')
                    ->label('Jenis MIR')
                    ->options([
                        'digital' => 'Digital',
                        'manual' => 'Manual',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat Detail')
                    ->color('primary')
                    ->button()
                    ->outlined()
                    ->slideOver(),

                Action::make('lihat_dokumen')
                    ->label('Dokumen')
                    ->icon('heroicon-o-document-text')
                    ->button()
                    ->outlined()
                    ->color('warning')
                    ->url(fn (MaterialIssue $record): ?string => ($record->jenis_mir === 'manual' && ! empty($record->image_path)) ? Storage::url($record->image_path) : null)
                    ->openUrlInNewTab()
                    ->visible(fn (MaterialIssue $record): bool => $record->jenis_mir === 'manual' && ! empty($record->image_path)),

                Action::make('cetak_mir')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->button()
                    ->outlined()
                    ->color('success')
                    ->url(fn (MaterialIssue $record): ?string => $record->jenis_mir === 'digital' ? route('filament.admin.resources.material-issues.print', $record) : null)
                    ->openUrlInNewTab()
                    ->visible(fn (MaterialIssue $record): bool => $record->jenis_mir === 'digital'),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada Material Issue Request (Receiving)')
            ->emptyStateDescription('Data MIR dari unit Receiving akan tampil di sini dalam mode hanya baca untuk referensi pergudangan.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->defaultSort('id', 'desc');
    }
}
