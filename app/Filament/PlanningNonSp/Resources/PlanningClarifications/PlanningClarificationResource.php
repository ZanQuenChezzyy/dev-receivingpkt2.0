<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningClarifications;

use App\Filament\PlanningNonSp\Resources\PlanningClarifications\Pages\CreatePlanningClarification;
use App\Filament\PlanningNonSp\Resources\PlanningClarifications\Pages\EditPlanningClarification;
use App\Filament\PlanningNonSp\Resources\PlanningClarifications\Pages\ListPlanningClarifications;
use App\Models\PlanningClarification;
use App\Models\User;
use App\Services\PlanningClarificationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class PlanningClarificationResource extends Resource
{
    protected static ?string $model = PlanningClarification::class;

    protected static string|UnitEnum|null $navigationGroup = 'Dokumen & Kontrol';

    protected static ?int $navigationSort = 30;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope-open';

    public static function getNavigationLabel(): string
    {
        return 'Klarifikasi User';
    }

    public static function getModelLabel(): string
    {
        return 'Klarifikasi User';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Klarifikasi User & Surat Multi-Putaran';
    }

    public static function getNavigationBadge(): ?string
    {
        if (! DbSchema::hasTable('planning_clarifications')) {
            return null;
        }

        $count = PlanningClarification::query()
            ->where('status', '!=', 'Selesai')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('clarification_stage_banner')
                ->hiddenLabel()
                ->columnSpanFull()
                ->state(fn (?PlanningClarification $record, Get $get): HtmlString => new HtmlString(
                    view('filament.planning-non-sp.components.clarification-stage-stepper', [
                        'currentStep' => $record?->current_step ?? 1,
                        'status' => $record?->status ?? 'Diterima Admin Surat',
                        'referenceNo' => $get('reference_no') ?: $record?->reference_no,
                        'prNumber' => $get('pr_number') ?: $record?->pr_number,
                        'isEtaOnly' => (bool) ($get('is_eta_only_change') ?? $record?->is_eta_only_change ?? false),
                        'overdueDays' => $record?->overdueDays() ?? 0,
                    ])->render()
                )),

            Section::make('Identitas Surat Klarifikasi Pengadaan & User Tujuan (1–2 Akun)')
                ->description('Registrasi surat masuk dari Pengadaan, penentuan SLA jawaban, serta pemilihan 1–2 akun User Departemen tujuan.')
                ->icon('heroicon-o-envelope-open')
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        TextInput::make('reference_no')
                            ->label('No. Referensi Klarifikasi')
                            ->placeholder('Otomatis bila dikosongkan')
                            ->prefixIcon('heroicon-o-hashtag')
                            ->live(onBlur: true)
                            ->maxLength(50),

                        TextInput::make('pr_number')
                            ->label('Nomor PR SAP')
                            ->placeholder('Contoh: 2400045678')
                            ->prefix('PR')
                            ->live(onBlur: true)
                            ->maxLength(40),

                        TextInput::make('mr_sr_number')
                            ->label('Nomor MR / SR')
                            ->placeholder('Opsional')
                            ->maxLength(50),

                        DatePicker::make('due_date')
                            ->label('Batas Waktu Jawaban (SLA)')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->default(now()->addDays(5)),
                    ]),

                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('subject')
                            ->label('Pokok Klarifikasi')
                            ->placeholder('Ringkasan pokok klarifikasi teknis / harga / jadwal')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('procurement_sender_email')
                            ->label('Email Pengirim Pengadaan (Tujuan Balasan Langkah 9)')
                            ->prefixIcon('heroicon-o-envelope')
                            ->email()
                            ->maxLength(180),
                    ]),

                    Grid::make(['default' => 1, 'md' => 3])->schema([
                        Select::make('requesting_unit_id')
                            ->label('Unit Kerja Tujuan')
                            ->relationship('requestingUnit', 'name')
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nama Unit Kerja / Bagian')
                                    ->placeholder('Contoh: RENDALHAR P1A')
                                    ->required()
                                    ->maxLength(150),
                                TextInput::make('pic_email')
                                    ->label('Email PIC Unit (opsional)')
                                    ->email()
                                    ->maxLength(180),
                            ])
                            ->searchable()
                            ->preload()
                            ->native(false),

                        Select::make('target_user_id_1')
                            ->label('User Departemen Tujuan 1')
                            ->relationship('targetUserOne', 'name')
                            ->searchable()
                            ->preload()
                            ->native(false),

                        Select::make('target_user_id_2')
                            ->label('User Departemen Tujuan 2 (opsional)')
                            ->relationship('targetUserTwo', 'name')
                            ->searchable()
                            ->preload()
                            ->native(false),
                    ]),

                    Toggle::make('is_eta_only_change')
                        ->label('Hanya Perubahan ETA (pintas langsung dari Langkah 1 ke Langkah 6 Proses SAP Drafter)')
                        ->live()
                        ->default(false),

                    Textarea::make('question_notes')
                        ->label('Pertanyaan / Catatan Klarifikasi dari Pengadaan')
                        ->rows(3),
                ]),

            Section::make('Jawaban User Departemen, Kesimpulan Reviewer, & Tindak Lanjut SAP')
                ->description('Dokumentasi balasan dari User Departemen (Langkah 4), kesimpulan Reviewer (Langkah 5), dan pembaruan PR SAP (Langkah 6–7).')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->columnSpanFull()
                ->schema([
                    Textarea::make('user_response')
                        ->label('Jawaban User Departemen (Langkah 4)')
                        ->placeholder('Ringkasan jawaban resmi dari unit kerja tujuan...')
                        ->rows(3),

                    Textarea::make('reviewer_conclusion')
                        ->label('Kesimpulan Reviewer PP&P (Langkah 5)')
                        ->placeholder('Kesimpulan hasil telaah Reviewer atas jawaban user...')
                        ->rows(3),

                    Toggle::make('has_sap_change')
                        ->label('Terdapat Perubahan Spek / OE / ETA di PR SAP (wajib pemeriksaan Langkah 7 Reviewer)')
                        ->default(false),

                    Textarea::make('drafter_sap_notes')
                        ->label('Catatan Eksekusi PR SAP oleh Drafter (Langkah 6)')
                        ->placeholder('Catatan pembaruan dokumen PR pada sistem SAP...')
                        ->rows(2),
                ]),

            Section::make('Riwayat Surat Klarifikasi Multi-Putaran (Tahap 8.1 – 8.9)')
                ->description('Arsip korespondensi resmi lintas VP / bagian untuk pemantauan putaran klarifikasi.')
                ->icon('heroicon-o-document-duplicate')
                ->columnSpanFull()
                ->collapsed()
                ->schema([
                    Repeater::make('letters')
                        ->relationship()
                        ->label('Daftar Surat Resmi Lintas VP / Bagian')
                        ->addActionLabel('+ Tambah Surat Klarifikasi')
                        ->collapsible()
                        ->cloneable()
                        ->defaultItems(0)
                        ->itemLabel(fn (array $state): string => trim('['.($state['stage_code'] ?? '8.x').'] '.($state['sender'] ?? '').' -> '.($state['recipient'] ?? '').(filled($state['subject'] ?? null) ? ' · '.$state['subject'] : '')))
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 5])->schema([
                                TextInput::make('stage_code')
                                    ->label('Kode Putaran')
                                    ->default('8.1')
                                    ->required()
                                    ->maxLength(20),

                                TextInput::make('letter_number')
                                    ->label('Nomor Surat')
                                    ->maxLength(80),

                                TextInput::make('sender')
                                    ->label('Pengirim')
                                    ->default('VP PP&P')
                                    ->required()
                                    ->maxLength(120),

                                TextInput::make('recipient')
                                    ->label('Penerima (VP PPE / VP K3 / Unit)')
                                    ->required()
                                    ->maxLength(120),

                                DatePicker::make('letter_date')
                                    ->label('Tanggal Surat')
                                    ->native(false)
                                    ->displayFormat('d/m/Y'),
                            ]),

                            Grid::make(['default' => 1, 'md' => 3])->schema([
                                TextInput::make('subject')
                                    ->label('Perihal Surat')
                                    ->required()
                                    ->maxLength(255),

                                DatePicker::make('due_date')
                                    ->label('Batas SLA Jawaban')
                                    ->native(false)
                                    ->displayFormat('d/m/Y'),

                                DatePicker::make('replied_at')
                                    ->label('Tanggal Dijawab')
                                    ->native(false)
                                    ->displayFormat('d/m/Y'),
                            ]),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                ColumnGroup::make('Identitas Klarifikasi', [
                    TextColumn::make('reference_no')
                        ->label('No. Ref')
                        ->icon('heroicon-m-envelope-open')
                        ->iconColor('primary')
                        ->color('primary')
                        ->weight(FontWeight::Bold)
                        ->fontFamily('mono')
                        ->copyable()
                        ->searchable(),

                    TextColumn::make('pr_number')
                        ->label('No. PR')
                        ->fontFamily('mono')
                        ->default('-')
                        ->searchable(),

                    TextColumn::make('subject')
                        ->label('Pokok Klarifikasi')
                        ->weight(FontWeight::SemiBold)
                        ->searchable()
                        ->limit(40)
                        ->tooltip(fn (PlanningClarification $record): string => $record->subject),

                    TextColumn::make('requestingUnit.name')
                        ->label('Unit Tujuan')
                        ->default('-'),
                ]),

                ColumnGroup::make('Progres & SLA', [
                    TextColumn::make('step_label')
                        ->label('Langkah (1–9)')
                        ->state(fn (PlanningClarification $record): string => $record->stageLabel())
                        ->badge()
                        ->color('primary'),

                    TextColumn::make('overdue')
                        ->label('SLA')
                        ->badge()
                        ->state(fn (PlanningClarification $record): string => $record->overdueDays() > 0
                            ? ('Lewat '.$record->overdueDays().' hari')
                            : ($record->status === 'Selesai' ? 'Selesai' : 'Sesuai SLA'))
                        ->color(fn (PlanningClarification $record): string => $record->overdueDays() > 0 ? 'danger' : 'success'),

                    TextColumn::make('status')
                        ->label('Status')
                        ->badge(),
                ]),
            ])
            ->filters([
                SelectFilter::make('current_step')
                    ->label('Langkah')
                    ->native(false)
                    ->options(PlanningClarification::STEP_LABELS),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()->color('info'),
                ])
                    ->label('')
                    ->icon(Heroicon::EllipsisHorizontal)
                    ->size(Size::Small)
                    ->color('info')
                    ->outlined()
                    ->button(),
            ])
            ->emptyStateHeading('Belum ada Surat Klarifikasi User')
            ->emptyStateDescription('Catat surat klarifikasi dari Pengadaan untuk memantau 9 langkah tindak lanjut dan SLA jawaban.')
            ->emptyStateIcon('heroicon-o-envelope-open');
    }

    /**
     * Tombol aksi 9 langkah alur Klarifikasi User pada halaman Edit.
     *
     * @return list<Action>
     */
    public static function buildWorkflowHeaderActions(PlanningClarification $record): array
    {
        return [
            Action::make('signOutgoingAvp')
                ->label('Tanda Tangan AVP (Langkah 2)')
                ->icon('heroicon-o-pencil-square')
                ->color('primary')
                ->visible(fn (): bool => (int) $record->current_step === 2 && (bool) auth()->user()?->can('Sign Avp Clarification'))
                ->action(function () use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningClarificationService::class)->signOutgoingByAvp($record, $user);
                        Notification::make()->title('Ditandatangani AVP')->success()->send();
                    }
                }),

            Action::make('dispatchEmailZimbra')
                ->label('Kirim Email ke User (Langkah 3)')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->visible(fn (): bool => (int) $record->current_step === 3 && (bool) auth()->user()?->can('Manage Clarification Mail'))
                ->action(function () use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningClarificationService::class)->dispatchEmailToDepartmentUsers($record, $user);
                        Notification::make()->title('Email Klarifikasi Dikirim')->success()->send();
                    }
                }),

            Action::make('recordReviewerConclusion')
                ->label('Simpan Kesimpulan Reviewer (Langkah 5)')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('success')
                ->visible(fn (): bool => (int) $record->current_step === 5 && (bool) auth()->user()?->can('Review Clarification'))
                ->schema([
                    Textarea::make('conclusion')->label('Kesimpulan Reviewer')->required()->rows(3),
                    Toggle::make('has_sap_change')->label('Ada perubahan Spek / OE / ETA di PR SAP?')->default(false),
                ])
                ->action(function (array $data) use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningClarificationService::class)->recordReviewerConclusion(
                            $record,
                            $user,
                            (string) $data['conclusion'],
                            (bool) ($data['has_sap_change'] ?? false),
                        );
                        Notification::make()->title('Kesimpulan Reviewer Tersimpan')->success()->send();
                    }
                }),

            Action::make('processSapDrafter')
                ->label('Selesai Proses SAP (Langkah 6)')
                ->icon('heroicon-o-wrench-screwdriver')
                ->color('primary')
                ->visible(fn (): bool => (int) $record->current_step === 6 && (bool) auth()->user()?->can('Process Sap Clarification'))
                ->schema([
                    Textarea::make('sap_notes')->label('Catatan Proses di SAP')->required()->rows(2),
                    Toggle::make('has_sap_change')->label('Spek / OE / ETA berubah di PR SAP?')->default((bool) $record->has_sap_change),
                ])
                ->action(function (array $data) use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningClarificationService::class)->processSapByDrafter(
                            $record,
                            $user,
                            (string) $data['sap_notes'],
                            (bool) ($data['has_sap_change'] ?? false),
                        );
                        Notification::make()->title('Proses SAP Dicatat')->success()->send();
                    }
                }),

            Action::make('verifySapReviewer')
                ->label('Verifikasi PR SAP (Langkah 7)')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => (int) $record->current_step === 7 && (bool) auth()->user()?->can('Review Clarification'))
                ->schema([
                    Textarea::make('notes')->label('Catatan Pemeriksaan PR SAP')->rows(2),
                ])
                ->action(function (array $data) use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningClarificationService::class)->verifySapChangesByReviewer($record, $user, $data['notes'] ?? null);
                        Notification::make()->title('Perubahan PR SAP Diverifikasi')->success()->send();
                    }
                }),

            Action::make('initialFinalAvp')
                ->label('Paraf Akhir AVP (Langkah 8)')
                ->icon('heroicon-o-shield-check')
                ->color('success')
                ->visible(fn (): bool => (int) $record->current_step === 8 && (bool) auth()->user()?->can('Sign Avp Clarification'))
                ->action(function () use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningClarificationService::class)->initialFinalByAvp($record, $user);
                        Notification::make()->title('Paraf Akhir AVP Berhasil')->success()->send();
                    }
                }),

            Action::make('finalizeAndReply')
                ->label('Terbitkan PDF & Kirim Balik Pengadaan (Langkah 9)')
                ->icon('heroicon-o-document-check')
                ->color('success')
                ->visible(fn (): bool => (int) $record->current_step === 9 && $record->status !== 'Selesai' && (bool) auth()->user()?->can('Manage Clarification Mail'))
                ->action(function () use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningClarificationService::class)->finalizePdfAndReplyToProcurement($record, $user);
                        Notification::make()->title('Klarifikasi Selesai & PDF Terkirim')->success()->send();
                    }
                }),

            Action::make('downloadSignedPdf')
                ->label('Unduh PDF Klarifikasi')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->visible(fn (): bool => filled($record->signed_pdf_path) && Storage::disk('local')->exists((string) $record->signed_pdf_path))
                ->action(fn (): StreamedResponse => Storage::disk('local')->download((string) $record->signed_pdf_path)),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanningClarifications::route('/'),
            'create' => CreatePlanningClarification::route('/create'),
            'edit' => EditPlanningClarification::route('/{record}/edit'),
        ];
    }
}
