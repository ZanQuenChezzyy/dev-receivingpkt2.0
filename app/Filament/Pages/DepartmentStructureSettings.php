<?php

namespace App\Filament\Pages;

use App\Services\PortalAccessService;
use App\Support\DepartmentStructureCatalog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class DepartmentStructureSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|UnitEnum|null $navigationGroup = 'Kelola Pengguna';

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'pengaturan-struktur-ppp';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::BuildingOffice2;

    protected string $view = 'filament.pages.department-structure-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return __('Kelola Pengguna');
    }

    public static function getNavigationLabel(): string
    {
        return __('Struktur Organisasi PP&P');
    }

    public function getTitle(): string|Htmlable
    {
        return __('Pengaturan Struktur Organisasi PP&P');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('Kelola daftar jabatan, nomor SKD, fungsi pendukung, serta opsi tampilan nama pejabat yang muncul di halaman Beranda tanpa mengubah kode.');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        return $user->hasAnyRole([
            PortalAccessService::ROLE_DEVELOPER,
            'Super Admin',
            PortalAccessService::ROLE_VP_PPP,
        ]);
    }

    public function mount(): void
    {
        $this->form->fill(DepartmentStructureCatalog::toFormData());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identitas Departemen & Tampilan Pejabat')
                    ->description('Secara bawaan halaman Beranda hanya menampilkan jabatan dan lingkup fungsi agar tetap relevan saat mutasi. Aktifkan opsi nama pejabat bila ingin menampilkannya.')
                    ->schema([
                        Toggle::make('show_official_names')
                            ->label('Tampilkan Nama Pejabat di Halaman Beranda')
                            ->helperText('Jika nonaktif, hanya nama jabatan & ruang lingkup unit yang ditampilkan di Beranda. Nama pejabat yang diisi tetap tersimpan aman di pengaturan.')
                            ->onColor('primary'),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('compartment')
                                    ->label('Nama Kompartemen')
                                    ->required()
                                    ->maxLength(150)
                                    ->placeholder('Kompartemen Manajemen Logistik'),

                                TextInput::make('skd_number')
                                    ->label('Nomor SKD Struktur Organisasi (Opsional)')
                                    ->maxLength(120)
                                    ->placeholder('SKD No. 55/DIR/X.24')
                                    ->helperText('Kosongkan apabila tidak ingin menampilkan badge nomor SKD di Beranda.'),

                                TextInput::make('department_title')
                                    ->label('Jabatan Pimpinan Departemen')
                                    ->required()
                                    ->maxLength(160)
                                    ->placeholder('VP Perencanaan, Penerimaan & Pergudangan'),

                                TextInput::make('vp_name')
                                    ->label('Nama Pejabat VP (Opsional)')
                                    ->maxLength(120)
                                    ->placeholder('Kosongkan bila tidak ditampilkan')
                                    ->helperText('Hanya muncul di Beranda jika tombol "Tampilkan Nama Pejabat" aktif.'),
                            ]),
                    ]),

                Section::make('Susunan Jabatan AVP per Unit Kerja')
                    ->description('Ubah nama jabatan, ruang lingkup, tambah atau hapus posisi AVP apabila terjadi perubahan struktur organisasi di kemudian hari.')
                    ->schema([
                        Repeater::make('perencanaan_positions')
                            ->label('Unit Perencanaan')
                            ->schema($this->positionFields())
                            ->columns(3)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Jabatan Perencanaan')
                            ->reorderableWithButtons()
                            ->collapsible(),

                        Repeater::make('receiving_positions')
                            ->label('Unit Penerimaan (Receiving)')
                            ->schema($this->positionFields())
                            ->columns(3)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Jabatan Receiving')
                            ->reorderableWithButtons()
                            ->collapsible(),

                        Repeater::make('pergudangan_positions')
                            ->label('Unit Pergudangan')
                            ->schema($this->positionFields())
                            ->columns(3)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah Jabatan Pergudangan')
                            ->reorderableWithButtons()
                            ->collapsible(),
                    ]),

                Section::make('Fungsi Pendukung Departemen')
                    ->description('Daftar fungsi pendukung yang tampil pada bagian bawah tab Struktur Organisasi di Beranda.')
                    ->schema([
                        TagsInput::make('support_roles')
                            ->label('Daftar Fungsi Pendukung')
                            ->placeholder('Ketik fungsi lalu tekan Enter')
                            ->helperText('Contoh: Sekretaris, Staff Administrasi, Staff Identifikasi & Standarisasi Material (ISM), Staff Vendor Management.'),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openHomeStructure')
                ->label('Lihat di Beranda')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(route('home').'#alur-kerja-ppp', shouldOpenInNewTab: true),

            Action::make('resetDefaults')
                ->label('Reset Bawaan')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Kembalikan Struktur ke Bawaan?')
                ->modalDescription('Struktur organisasi akan dikembalikan ke daftar jabatan bawaan Departemen PP&P tanpa nama pejabat.')
                ->action(function (): void {
                    DepartmentStructureCatalog::resetToDefaults();
                    $this->form->fill(DepartmentStructureCatalog::toFormData());

                    Notification::make()
                        ->title('Struktur Dikembalikan ke Bawaan')
                        ->body('Pengaturan struktur organisasi PP&P telah dikembalikan ke posisi standar berbasis jabatan.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();
        DepartmentStructureCatalog::save(DepartmentStructureCatalog::fromFormData($state));
        $this->form->fill(DepartmentStructureCatalog::toFormData());

        Notification::make()
            ->title('Struktur Organisasi Tersimpan')
            ->body('Perubahan struktur organisasi Departemen PP&P langsung diperbarui di halaman Beranda.')
            ->success()
            ->send();
    }

    /**
     * @return list<TextInput>
     */
    private function positionFields(): array
    {
        return [
            TextInput::make('title')
                ->label('Nama Jabatan')
                ->required()
                ->maxLength(160)
                ->placeholder('AVP ...'),

            TextInput::make('scope')
                ->label('Ruang Lingkup Singkat')
                ->maxLength(200)
                ->placeholder('Ringkasan tugas utama unit'),

            TextInput::make('official_name')
                ->label('Nama Pejabat (Opsional)')
                ->maxLength(120)
                ->placeholder('Opsional — tampil jika opsi aktif'),
        ];
    }
}
