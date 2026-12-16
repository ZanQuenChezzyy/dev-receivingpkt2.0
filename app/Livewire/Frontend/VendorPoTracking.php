<?php

namespace App\Livewire\Frontend;

use App\Filament\Resources\DeliveryOrderReceipts\DeliveryOrderReceiptResource;
use App\Models\DeliveryOrderReceipt;
use App\Models\DeliveryOrderReceiptDetail;
use App\Models\GrsRdtvItem;
use App\Models\InvoicingReceipt;
use App\Models\PurchaseOrderIssued;
use App\Models\RdtvCompliance;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WarehouseTransmittalItem;
use Carbon\Carbon;
use Filament\Actions\Action as NotificationAction;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class VendorPoTracking extends Component
{
    use WithFileUploads;

    public const INVOICE_CHECKLIST = [
        'po_asli' => [
            'number' => 1,
            'name' => 'PO ASLI',
            'desc' => 'Purchase Order asli bertanda tangan & cap resmi dari Pupuk Kaltim dan Vendor.',
            'badge' => 'Wajib',
            'badge_color' => 'rose',
            'required' => true,
        ],
        'invoice' => [
            'number' => 2,
            'name' => 'INVOICE (NOTA PENJUALAN)',
            'desc' => 'Kwitansi / Nota Penjualan resmi bermaterai cukup dan bernomor invoice.',
            'badge' => 'Wajib',
            'badge_color' => 'rose',
            'required' => true,
        ],
        'grs' => [
            'number' => 3,
            'name' => 'GRS (GOODS RECEIPT SLIP)',
            'desc' => 'Salinan lembar GRS resmi yang telah diunduh dari sistem Receiving.',
            'badge' => 'Wajib',
            'badge_color' => 'rose',
            'required' => true,
        ],
        'do' => [
            'number' => 4,
            'name' => 'DO (DELIVERY ORDER)',
            'desc' => 'Surat Jalan (DO) asli / legalisir cap basah penerimaan oleh petugas Receiving.',
            'badge' => 'Wajib',
            'badge_color' => 'rose',
            'required' => true,
        ],
        'faktur_pajak' => [
            'number' => 5,
            'name' => 'FAKTUR PAJAK',
            'desc' => 'Faktur Pajak elektronik (e-Faktur) dengan barcode / QR code DJP valid.',
            'badge' => 'Wajib',
            'badge_color' => 'rose',
            'required' => true,
        ],
        'enofa' => [
            'number' => 6,
            'name' => 'ENOFA (NO. SERI FAKTUR PAJAK ONLINE)',
            'desc' => 'Surat konfirmasi alokasi Nomor Seri Faktur Pajak Online dari DJP.',
            'badge' => 'Pelengkap',
            'badge_color' => 'amber',
            'required' => false,
        ],
        'sppkp' => [
            'number' => 7,
            'name' => 'SPPKP (SURAT PENGUKUHAN PENGUSAHA KENA PAJAK)',
            'desc' => 'Salinan Surat Pengukuhan Pengusaha Kena Pajak yang masih berlaku.',
            'badge' => 'Pelengkap',
            'badge_color' => 'amber',
            'required' => false,
        ],
        'bank_garansi' => [
            'number' => 8,
            'name' => 'BANK GARANSI (JAMINAN PELAKSANA)',
            'desc' => 'Surat Jaminan Pelaksanaan dari Bank (apabila dipersyaratkan dalam klausul PO).',
            'badge' => 'Kondisional',
            'badge_color' => 'indigo',
            'required' => false,
        ],
        'skf' => [
            'number' => 9,
            'name' => 'SKF (SURAT KETERANGAN FISKAL)',
            'desc' => 'Surat Keterangan Fiskal dari Kantor Pelayanan Pajak yang masih aktif.',
            'badge' => 'Pelengkap',
            'badge_color' => 'amber',
            'required' => false,
        ],
        'surat_pernyataan' => [
            'number' => 10,
            'name' => 'SURAT PERNYATAAN',
            'desc' => 'Surat pernyataan keabsahan dokumen / bebas sanksi bermaterai Rp 10.000.',
            'badge' => 'Pelengkap',
            'badge_color' => 'amber',
            'required' => false,
        ],
        'lpkb' => [
            'number' => 11,
            'name' => 'LPKB (LAPORAN PEMERIKSAAN KUALITAS BARANG)',
            'desc' => 'Khusus pengadaan Bahan Baku & Chemical dari tim penguji/QC.',
            'badge' => 'Bahan Baku & Chemical',
            'badge_color' => 'teal',
            'required' => false,
        ],
        'coa' => [
            'number' => 12,
            'name' => 'COA (CERTIFICATE OF ANALYSIS)',
            'desc' => 'Khusus Batubara, Bahan Baku Impor, Methanol, dan Karung.',
            'badge' => 'Batubara / Impor / Methanol / Karung',
            'badge_color' => 'teal',
            'required' => false,
        ],
        'bill_of_lading' => [
            'number' => 13,
            'name' => 'BILL OF LADING (B/L)',
            'desc' => 'Khusus moda transportasi laut / pengapalan Batubara.',
            'badge' => 'Khusus Batubara',
            'badge_color' => 'sky',
            'required' => false,
        ],
        'penyesuaian_harga' => [
            'number' => 14,
            'name' => 'KETERANGAN PENYESUAIAN HARGA',
            'desc' => 'Khusus pengadaan Batubara & BBM jika terdapat penyesuaian indeks kalori/harga.',
            'badge' => 'Batubara / BBM',
            'badge_color' => 'sky',
            'required' => false,
        ],
        'jadwal_pengiriman' => [
            'number' => 15,
            'name' => 'JADWAL PENGIRIMAN',
            'desc' => 'Khusus komitmen jadwal pengapalan / pengiriman berkala Batubara.',
            'badge' => 'Khusus Batubara',
            'badge_color' => 'sky',
            'required' => false,
        ],
        'ba_transfering' => [
            'number' => 16,
            'name' => 'BA TRANSFERING',
            'desc' => 'Berita Acara Transfering tangki/aliran khusus material Methanol.',
            'badge' => 'Khusus Methanol',
            'badge_color' => 'purple',
            'required' => false,
        ],
    ];

    #[Url(as: 'po')]
    public string $poNumber = '';

    public ?string $activePo = null;

    public ?string $verifiedEmail = null;

    public ?string $verifiedVendorNumber = null;

    public ?int $verifiedVendorId = null;

    public string $verificationEmail = '';

    public bool $showVerificationModal = false;

    public bool $isVerified = false;

    public ?string $verificationError = null;

    public ?string $searchError = null;

    /**
     * @var array{name?: string, vendor_number?: string, masked_emails?: array<string>, has_registered_email?: bool, error_message?: string}
     */
    public array $vendorInfo = [];

    /**
     * @var array<string, mixed>
     */
    public array $trackingData = [];

    public string $activeDoTab = '';

    /**
     * Single uploaded dossier file for complete invoice submission
     *
     * @var mixed
     */
    public $berkasPenagihanFile = null;

    /**
     * Uploaded file for RDTV compliance (COO, COA, certificate)
     *
     * @var mixed
     */
    public $rdtvComplianceFile = null;

    public string $rdtvComplianceNotes = '';

    public ?int $selectedRdtvDoId = null;

    /**
     * Temporary uploaded files for checklist (backward compatibility)
     *
     * @var array<string, mixed>
     */
    public array $tempUploads = [];

    public function mount(): void
    {
        $this->restoreVerificationFromSession();

        if ($this->attemptSignedEmailAutoVerify()) {
            return;
        }

        if (! empty($this->poNumber)) {
            $this->initiateSearch();
        }
    }

    /**
     * Memverifikasi otomatis vendor saat membuka tautan bertanda tangan (signed URL) dari email GRS/RDTV.
     */
    protected function attemptSignedEmailAutoVerify(): bool
    {
        $request = request();

        if ((string) $request->query('auto') !== '1' || ! $request->hasValidSignature()) {
            return false;
        }

        $targetPo = trim((string) ($request->query('po') ?: $this->poNumber));
        if ($targetPo === '') {
            return false;
        }

        $po = PurchaseOrderIssued::where('purchase_order_no', $targetPo)->first();
        if (! $po) {
            $this->poNumber = $targetPo;
            $this->initiateSearch();

            return true;
        }

        $this->poNumber = $po->purchase_order_no;
        $this->activePo = $po->purchase_order_no;
        $this->resolvePoAndVendor($po->purchase_order_no);

        $vendor = $this->resolveVendorForPo($po);
        $registeredEmails = $this->extractEmailsFromVendor($vendor);
        $fallbackReceiptEmail = null;

        if ($registeredEmails === []) {
            $receiptEmailRaw = InvoicingReceipt::query()
                ->where('no_po', $po->purchase_order_no)
                ->whereNotNull('email_vendor')
                ->latest('id')
                ->value('email_vendor');
            $fallbackReceiptEmail = Vendor::parseEmails($receiptEmailRaw)[0] ?? null;
        }

        $verifiedEmail = $registeredEmails[0]
            ?? ($fallbackReceiptEmail ? strtolower($fallbackReceiptEmail) : 'verified-email@receivingpkt.local');

        $this->isVerified = true;
        $this->verifiedEmail = $verifiedEmail;
        $this->verifiedVendorNumber = $vendor?->vendor_number ?? $po->vendor_id;
        $this->verifiedVendorId = $vendor?->id;
        $this->showVerificationModal = false;
        $this->verificationError = null;
        $this->searchError = null;
        $this->persistVerificationToSession($po->purchase_order_no);
        $this->loadTrackingData();

        return true;
    }

    public function selectSamplePo(string $po): void
    {
        $this->poNumber = trim($po);
        $poItems = PurchaseOrderIssued::where('purchase_order_no', $this->poNumber)->get();

        if ($poItems->isNotEmpty() && $this->isPoVerified($poItems->first())) {
            $this->activePo = $this->poNumber;
            $this->resolvePoAndVendor($this->poNumber);
            $this->isVerified = true;
            $this->showVerificationModal = false;
            $this->verificationError = null;
            $this->searchError = null;
            $this->persistVerificationToSession($this->activePo);
            $this->loadTrackingData();

            return;
        }

        $this->resolvePoAndVendor($this->poNumber);
        $this->isVerified = false;
        $this->trackingData = [];
        $this->verificationEmail = '';
        $this->verificationError = null;
        $this->searchError = null;
        $this->showVerificationModal = true;
    }

    public function openTrackingModal(?string $po = null): void
    {
        if (! empty($po)) {
            $this->selectSamplePo($po);
        } else {
            $this->showVerificationModal = true;
        }
    }

    public function updatedPoNumber(): void
    {
        $trimmedPo = trim($this->poNumber);
        $this->verificationError = null;
        $this->searchError = null;

        if (empty($trimmedPo)) {
            $this->activePo = null;
            $this->vendorInfo = [];

            return;
        }

        if (! $this->resolvePoAndVendor($trimmedPo)) {
            $this->verificationError = __('Nomor PO ":po" tidak ditemukan dalam sistem.', ['po' => $trimmedPo]);
            $this->isVerified = false;
            $this->trackingData = [];

            return;
        }

        $po = PurchaseOrderIssued::where('purchase_order_no', $trimmedPo)->first();
        if ($po && ! $this->isPoVerified($po)) {
            $this->isVerified = false;
            $this->trackingData = [];
            $this->verificationEmail = '';
        }
    }

    public function initiateSearch(): void
    {
        $this->searchError = null;
        $this->verificationError = null;

        $trimmedPo = trim($this->poNumber);

        if (empty($trimmedPo)) {
            $this->searchError = __('Harap masukkan nomor Purchase Order (PO).');

            return;
        }

        $poItems = PurchaseOrderIssued::where('purchase_order_no', $trimmedPo)->get();

        if ($poItems->isEmpty()) {
            $this->searchError = __('Nomor PO ":po" tidak ditemukan dalam sistem. Harap periksa kembali nomor PO yang Anda masukkan.', ['po' => $trimmedPo]);
            $this->isVerified = false;
            $this->activePo = null;
            $this->trackingData = [];

            return;
        }

        $firstPo = $poItems->first();
        $this->activePo = $firstPo->purchase_order_no;
        $this->poNumber = $firstPo->purchase_order_no;
        $this->resolvePoAndVendor($trimmedPo);

        // Jika user sudah terverifikasi untuk vendor yang sama dengan email yang valid, langsung tampilkan data
        if ($this->isPoVerified($firstPo)) {
            $this->isVerified = true;
            $this->showVerificationModal = false;
            $this->persistVerificationToSession($this->activePo);
            $this->loadTrackingData();

            return;
        }

        // Jika PO berasal dari vendor yang berbeda atau belum terverifikasi:
        $this->isVerified = false;
        $this->trackingData = [];
        $this->verificationEmail = '';
        $this->showVerificationModal = true;
    }

    /**
     * Check if a given PO is already verified for the current session/vendor
     */
    protected function isPoVerified(PurchaseOrderIssued $firstPo): bool
    {
        if (! $this->isVerified || empty($this->verifiedEmail)) {
            return false;
        }

        $sessionVerified = session('vendor_po_tracking.verified');
        if (
            is_array($sessionVerified)
            && ! empty($sessionVerified['email'])
            && strtolower(trim($sessionVerified['email'])) === strtolower(trim($this->verifiedEmail))
            && ! empty($sessionVerified['po_number'])
            && trim($sessionVerified['po_number']) === trim($firstPo->purchase_order_no)
        ) {
            return true;
        }

        $vendor = $this->resolveVendorForPo($firstPo);
        $registeredEmails = $this->extractEmailsFromVendor($vendor);

        if (empty($registeredEmails) || ! in_array(strtolower(trim($this->verifiedEmail)), $registeredEmails, true)) {
            return false;
        }

        $currentVendorNumber = $vendor?->vendor_number ?? $firstPo->vendor_id;

        if (! empty($this->verifiedVendorNumber) && ! empty($currentVendorNumber)) {
            return $this->verifiedVendorNumber === $currentVendorNumber;
        }

        if (! empty($this->verifiedVendorId) && ! empty($vendor?->id)) {
            return $this->verifiedVendorId === $vendor->id;
        }

        return true;
    }

    protected function resolvePoAndVendor(string $poNumber): bool
    {
        $trimmedPo = trim($poNumber);

        if (empty($trimmedPo)) {
            $this->activePo = null;
            $this->vendorInfo = [];

            return false;
        }

        $poItems = PurchaseOrderIssued::where('purchase_order_no', $trimmedPo)->get();

        if ($poItems->isEmpty()) {
            $this->activePo = null;
            $this->vendorInfo = [];

            return false;
        }

        $firstPo = $poItems->first();
        $this->activePo = $firstPo->purchase_order_no;

        $vendor = $this->resolveVendorForPo($firstPo);
        $registeredEmails = $this->extractEmailsFromVendor($vendor);

        if (empty($registeredEmails)) {
            $this->vendorInfo = [
                'name' => $vendor?->name ?? $firstPo->vendor_name,
                'vendor_number' => $vendor?->vendor_number ?? $firstPo->vendor_id,
                'masked_emails' => [],
                'has_registered_email' => false,
                'error_message' => __('Vendor untuk PO ini belum memiliki kontak email resmi yang terdaftar pada sistem Master Data Pupuk Kaltim. Silakan hubungi Tim Receiving / Pengadaan PKT untuk validasi berkas.'),
            ];
        } else {
            $masked = array_map(fn (string $email): string => $this->maskEmail($email), $registeredEmails);

            $this->vendorInfo = [
                'name' => $vendor?->name ?? $firstPo->vendor_name,
                'vendor_number' => $vendor?->vendor_number ?? $firstPo->vendor_id,
                'masked_emails' => $masked,
                'has_registered_email' => true,
                'error_message' => null,
            ];
        }

        return true;
    }

    public function verifyVendorEmail(): void
    {
        $this->verificationError = null;

        $targetPo = trim($this->poNumber ?: ($this->activePo ?? ''));

        if (empty($targetPo)) {
            $this->verificationError = __('Harap masukkan nomor Purchase Order (PO).');

            return;
        }

        if ($this->activePo !== $targetPo) {
            if (! $this->resolvePoAndVendor($targetPo)) {
                $this->verificationError = __('Nomor PO ":po" tidak ditemukan dalam sistem.', ['po' => $targetPo]);

                return;
            }
        }

        $inputEmail = strtolower(trim($this->verificationEmail));

        if (empty($inputEmail) || ! filter_var($inputEmail, FILTER_VALIDATE_EMAIL)) {
            $this->verificationError = __('Harap masukkan format alamat email yang valid.');

            return;
        }

        $po = PurchaseOrderIssued::where('purchase_order_no', $this->activePo)->first();

        if (! $po) {
            $this->verificationError = __('Data PO tidak ditemukan.');

            return;
        }

        $vendor = $this->resolveVendorForPo($po);
        $registeredEmails = $this->extractEmailsFromVendor($vendor);

        if (empty($registeredEmails)) {
            $this->verificationError = __('Tidak ada email terdaftar untuk vendor ini. Silakan hubungi administrator Receiving PKT.');

            return;
        }

        // Cek kecocokan email
        if (! in_array($inputEmail, $registeredEmails, true)) {
            $this->verificationError = __('Email yang Anda masukkan tidak sesuai dengan email vendor terdaftar untuk PO ini. Pastikan Anda menggunakan email resmi yang didaftarkan ke Pupuk Kaltim.');

            return;
        }

        // Verifikasi berhasil!
        $this->isVerified = true;
        $this->verifiedEmail = $inputEmail;
        $this->verifiedVendorNumber = $vendor?->vendor_number ?? $po->vendor_id;
        $this->verifiedVendorId = $vendor?->id;
        $this->poNumber = $po->purchase_order_no;
        $this->activePo = $po->purchase_order_no;
        $this->showVerificationModal = false;
        $this->verificationError = null;
        $this->persistVerificationToSession($po->purchase_order_no);
        $this->loadTrackingData();
    }

    public function closeModal(): void
    {
        $this->showVerificationModal = false;
        $this->verificationError = null;
        $this->verificationEmail = '';

        if (! empty($this->activePo)) {
            $po = PurchaseOrderIssued::where('purchase_order_no', $this->activePo)->first();
            if (! $po || ! $this->isPoVerified($po)) {
                $this->isVerified = false;
                $this->trackingData = [];
            }
        }
    }

    public function resetSearch(): void
    {
        $this->poNumber = '';
        $this->activePo = null;
        $this->verifiedEmail = null;
        $this->verifiedVendorNumber = null;
        $this->verifiedVendorId = null;
        $this->isVerified = false;
        $this->trackingData = [];
        $this->searchError = null;
        $this->verificationError = null;
        $this->showVerificationModal = false;
        session()->forget('vendor_po_tracking.verified');
    }

    protected function persistVerificationToSession(string $poNumber): void
    {
        session([
            'vendor_po_tracking.verified' => [
                'email' => $this->verifiedEmail,
                'vendor_number' => $this->verifiedVendorNumber,
                'vendor_id' => $this->verifiedVendorId,
                'po_number' => $poNumber,
            ],
        ]);
    }

    protected function restoreVerificationFromSession(): void
    {
        $verified = session('vendor_po_tracking.verified');

        if (! is_array($verified) || empty($verified['email'])) {
            return;
        }

        $this->verifiedEmail = (string) $verified['email'];
        $this->verifiedVendorNumber = isset($verified['vendor_number']) && $verified['vendor_number'] !== ''
            ? (string) $verified['vendor_number']
            : null;
        $this->verifiedVendorId = isset($verified['vendor_id']) && $verified['vendor_id'] !== null
            ? (int) $verified['vendor_id']
            : null;
        $this->isVerified = true;

        if (! empty($verified['po_number'])) {
            if (empty($this->poNumber)) {
                $this->poNumber = (string) $verified['po_number'];
            }
            $this->activePo = (string) $verified['po_number'];
        }
    }

    public function selectDoTab(string $doId): void
    {
        $this->activeDoTab = $doId;
    }

    public function loadTrackingData(): void
    {
        if (empty($this->activePo)) {
            return;
        }

        Carbon::setLocale(app()->getLocale());

        $poItems = PurchaseOrderIssued::where('purchase_order_no', $this->activePo)->get();

        if ($poItems->isEmpty()) {
            return;
        }

        $firstPo = $poItems->first();
        $vendor = $this->resolveVendorForPo($firstPo);

        // Ambil semua detail DO terkait item-item PO ini
        $poItemIds = $poItems->pluck('id')->toArray();

        $details = DeliveryOrderReceiptDetail::with([
            'deliveryOrderReceipt.qcHistories.createdBy',
            'deliveryOrderReceipt.grsRdtvItems.grsRdtv.createdBy',
            'deliveryOrderReceipt.grsRdtvItems.invoicingReceipt',
            'deliveryOrderReceipt.invoicingReceipts',
            'deliveryOrderReceipt.delayLogs.createdBy',
            'deliveryOrderReceipt.termins',
            'deliveryOrderReceipt.receivedBy',
            'locationReceiving',
            'warehouseDestination',
            'materialIssueDetails.materialIssue',
        ])->whereIn('purchase_order_issued_id', $poItemIds)->get();

        // Kumpulkan DO receipts unik (urutkan berdasarkan tanggal kedatangan fisik / ID)
        /** @var Collection<int, DeliveryOrderReceipt> $uniqueDos */
        $uniqueDos = $details->pluck('deliveryOrderReceipt')
            ->unique('id')
            ->filter()
            ->sortBy(fn (DeliveryOrderReceipt $do): string => sprintf(
                '%s-%010d',
                Carbon::parse($do->physical_received_date ?? $do->received_date ?? $do->created_at)->format('Y-m-d H:i:s'),
                $do->id
            ))
            ->values();

        // Deduplikasi item GRS/RDTV per DO agar penerimaan yang sama hanya muncul 1x
        // (tetap mempertahankan penerimaan berbeda: beda DO, beda No. GRS parsial, atau multi-termin berbeda file)
        foreach ($uniqueDos as $do) {
            $do->setRelation('grsRdtvItems', $this->deduplicateGrsItemsForDo($do));
        }

        if ($uniqueDos->isNotEmpty() && empty($this->activeDoTab)) {
            $this->activeDoTab = (string) $uniqueDos->first()->id;
        }

        // Buat Timeline Komprehensif
        $timeline = [];

        // 1. PO Terbit
        if ($firstPo->date_create) {
            $timeline[] = [
                'do_order' => 0,
                'stage_order' => 10,
                'date' => $firstPo->date_create->copy()->locale(app()->getLocale())->translatedFormat('d M Y'),
                'time' => '08:00',
                'timestamp' => $firstPo->date_create->timestamp,
                'title' => __('Purchase Order (PO) Diterbitkan'),
                'short_title' => __('PO Terbit'),
                'badge' => __('PO Issued'),
                'badge_color' => 'blue',
                'desc' => __('Nomor PO: :po resmi diterbitkan oleh PT Pupuk Kalimantan Timur kepada :vendor (:count item material).', [
                    'po' => $firstPo->purchase_order_no,
                    'vendor' => $firstPo->vendor_name,
                    'count' => $poItems->count(),
                ]),
                'short_desc' => __('PO :po (:count item)', [
                    'po' => $firstPo->purchase_order_no,
                    'count' => $poItems->count(),
                ]),
                'icon' => 'document-check',
            ];
        }

        // 2. Timeline dari setiap Delivery Order (DO)
        foreach ($uniqueDos as $doIndex => $do) {
            $doOrder = $doIndex + 1;

            $arrDate = $do->physical_received_date ?? $do->received_date;
            if ($arrDate) {
                $cDate = Carbon::parse($arrDate)->locale(app()->getLocale());
                $penerima = $do->receivedBy->name ?? __('Staff Receiving');
                $mode = __($do->receipt_mode ?? 'Standard');
                $timeline[] = [
                    'do_order' => $doOrder,
                    'stage_order' => 20,
                    'date' => $cDate->translatedFormat('d M Y'),
                    'time' => $cDate->format('H:i') !== '00:00' ? $cDate->format('H:i') : '-',
                    'timestamp' => $cDate->timestamp,
                    'title' => __('Kedatangan Fisik Barang'),
                    'short_title' => __('DO & Fisik Tiba'),
                    'badge' => __('Receiving Entry'),
                    'badge_color' => 'emerald',
                    'desc' => __('Surat Jalan (DO) No: :do diterima di Pintu Receiving oleh :receiver (Mode: :mode, Kode: :code).', [
                        'do' => $do->delivery_order_no,
                        'receiver' => $penerima,
                        'mode' => $mode,
                        'code' => $do->document_code,
                    ]),
                    'short_desc' => __('DO :do • Pintu Receiving', [
                        'do' => $do->delivery_order_no,
                    ]),
                    'icon' => 'truck',
                ];
            }

            // Post 103 (Pengajuan QC)
            if ($do->post_103) {
                $pDate = Carbon::parse($do->post_103)->locale(app()->getLocale());
                $qr103Suffix = $do->qr_103_code
                    ? ' '.__('Terbit Kode QR 103: :code.', ['code' => $do->qr_103_code])
                    : '';
                $timeline[] = [
                    'do_order' => $doOrder,
                    'stage_order' => 30,
                    'date' => $pDate->translatedFormat('d M Y'),
                    'time' => $pDate->format('H:i') !== '00:00' ? $pDate->format('H:i') : '-',
                    'timestamp' => $pDate->timestamp,
                    'title' => __('Post 103 (Pengajuan QC)'),
                    'short_title' => __('Posting Penerimaan (103)'),
                    'badge' => __('Post 103 (Pengajuan QC)'),
                    'badge_color' => 'indigo',
                    'desc' => __('Pencatatan MIGO 103 (Pengajuan QC) di sistem gudang berhasil.').$qr103Suffix,
                    'short_desc' => $do->qr_103_code
                        ? __('MIGO 103 • QR :code', ['code' => $do->qr_103_code])
                        : __('Validasi sistem MIGO 103'),
                    'icon' => 'qr-code',
                ];
            }

            // Termin Post 103 (jika mode termin)
            if ($do->receipt_mode === 'Termin' && $do->termins->isNotEmpty()) {
                foreach ($do->termins as $termin) {
                    if ($termin->post_103) {
                        $tDate = Carbon::parse($termin->post_103)->locale(app()->getLocale());
                        $terminQrSuffix = $termin->qr_103_code
                            ? ' '.__('Kode QR: :code', ['code' => $termin->qr_103_code])
                            : '';
                        $timeline[] = [
                            'do_order' => $doOrder,
                            'stage_order' => 31,
                            'date' => $tDate->translatedFormat('d M Y'),
                            'time' => $tDate->format('H:i') !== '00:00' ? $tDate->format('H:i') : '-',
                            'timestamp' => $tDate->timestamp,
                            'title' => __('Post 103 (Pengajuan QC) - :stage (:percentage%)', [
                                'stage' => $termin->stage,
                                'percentage' => $termin->percentage,
                            ]),
                            'short_title' => __('Termin Post 103'),
                            'badge' => __('Termin Post 103'),
                            'badge_color' => 'indigo',
                            'desc' => __('Tahapan :stage dengan porsi :percentage% berhasil di-post 103.', [
                                'stage' => $termin->stage,
                                'percentage' => $termin->percentage,
                            ]).$terminQrSuffix,
                            'short_desc' => __(':stage (:percentage%)', [
                                'stage' => $termin->stage,
                                'percentage' => $termin->percentage,
                            ]),
                            'icon' => 'chart-pie',
                        ];
                    }
                }
            }

            // QC Histories (Transmittal Kirim & Kembali)
            foreach ($do->qcHistories as $qc) {
                $qcDate = Carbon::parse($qc->created_at)->locale(app()->getLocale());
                $isKirim = $qc->status === 'Kirim';
                $petugas = $qc->createdBy->name ?? __('Staff Receiving');

                $timeline[] = [
                    'do_order' => $doOrder,
                    'stage_order' => $isKirim ? 40 : 50,
                    'date' => $qcDate->translatedFormat('d M Y'),
                    'time' => $qcDate->format('H:i'),
                    'timestamp' => $qcDate->timestamp,
                    'title' => $isKirim
                        ? __('Dokumen Dikirim dari Receiving ke ISTEK (Transmittal QC Kirim)')
                        : __('Dokumen Kembali dari ISTEK ke Receiving (Transmittal QC Kembali)'),
                    'short_title' => $isKirim
                        ? __('Inspeksi QC — Kirim ke ISTEK')
                        : __('Inspeksi QC — Kembali dari ISTEK'),
                    'badge' => $isKirim ? __('Transmittal QC Kirim') : __('Transmittal QC Kembali'),
                    'badge_color' => $isKirim ? 'sky' : 'purple',
                    'desc' => $isKirim
                        ? __('Berkas Surat Jalan diserahkan dari Receiving ke tim ISTEK (Inspeksi Teknik) untuk proses uji mutu & kesesuaian fisik oleh :officer.', ['officer' => $petugas])
                        : __('Pemeriksaan mutu oleh ISTEK selesai dan dokumen telah dikembalikan dari ISTEK ke Gudang Receiving oleh :officer.', ['officer' => $petugas]),
                    'short_desc' => $isKirim
                        ? __('Uji mutu ISTEK • DO :do', ['do' => $do->delivery_order_no])
                        : __('Selesai uji mutu ISTEK • DO :do', ['do' => $do->delivery_order_no]),
                    'icon' => 'beaker',
                ];
            }

            // GRS / RDTV
            foreach ($do->grsRdtvItems as $item) {
                if ($item->grsRdtv) {
                    $grsDate = Carbon::parse($item->grsRdtv->transaction_date ?? $item->created_at)->locale(app()->getLocale());
                    $cat = $item->grsRdtv->category;
                    $petugas = $item->grsRdtv->createdBy->name ?? __('Staff Gudang');
                    $reasonSuffix = $item->reason
                        ? ' '.__('Catatan: :reason', ['reason' => $item->reason])
                        : '';

                    $timeline[] = [
                        'do_order' => $doOrder,
                        'stage_order' => 60,
                        'date' => $grsDate->translatedFormat('d M Y'),
                        'time' => $grsDate->format('H:i') !== '00:00' ? $grsDate->format('H:i') : '-',
                        'timestamp' => $grsDate->timestamp,
                        'title' => __('Dokumen :category Terbit', ['category' => $cat]),
                        'short_title' => $cat === 'GRS' ? __('Slip GRS (105) Terbit') : __('Slip RDTV (Retur) Terbit'),
                        'badge' => __('Dokumen :category Terbit', ['category' => $cat]),
                        'badge_color' => $cat === 'GRS' ? 'emerald' : 'rose',
                        'desc' => __('Dokumen :category (105) resmi terbit dan ditautkan ke sistem penagihan oleh :officer.', [
                            'category' => $cat,
                            'officer' => $petugas,
                        ]).$reasonSuffix,
                        'short_desc' => $item->reason
                            ? __('Catatan: :reason', ['reason' => Str::limit($item->reason, 80)])
                            : ($cat === 'GRS' ? __('Siap proses penagihan') : __('Material ditolak / retur')),
                        'icon' => 'clipboard-check',
                    ];
                }
            }

            // Delay / Pending Logs
            foreach ($do->delayLogs as $log) {
                $logDate = Carbon::parse($log->created_at)->locale(app()->getLocale());
                $isClear = $log->delay_reason === 'Penundaan Selesai (Clear)';
                $notesSuffix = $log->delay_notes ? " - {$log->delay_notes}" : '';
                $timeline[] = [
                    'do_order' => $doOrder,
                    'stage_order' => 35,
                    'date' => $logDate->translatedFormat('d M Y'),
                    'time' => $logDate->format('H:i'),
                    'timestamp' => $logDate->timestamp,
                    'title' => $isClear ? __('Status Pending Diselesaikan') : __('Catatan Penundaan (Pending Status)'),
                    'short_title' => $isClear ? __('Pending Selesai') : __('Status Pending'),
                    'badge' => $isClear ? __('Pending Resolved') : __('Pending'),
                    'badge_color' => $isClear ? 'emerald' : 'amber',
                    'desc' => $isClear
                        ? __('Status penundaan telah diselesaikan, alur penerimaan dilanjutkan kembali.')
                        : __('Penundaan: :reason', ['reason' => __($log->delay_reason)]).$notesSuffix,
                    'short_desc' => $isClear
                        ? __('Proses penerimaan dilanjutkan')
                        : __($log->delay_reason).($log->delay_notes ? ' — '.Str::limit($log->delay_notes, 60) : ''),
                    'icon' => 'clock',
                ];
            }

            // Pengiriman ke Gudang (Warehouse Transmittal)
            $detailIds = $do->deliveryOrderReceiptDetails->pluck('id')->filter()->all();
            if (! empty($detailIds)) {
                $whTransmittalItems = WarehouseTransmittalItem::whereIn('delivery_order_receipt_detail_id', $detailIds)
                    ->with(['transmittal.destination', 'transmittal.createdBy'])
                    ->get()
                    ->groupBy('warehouse_transmittal_id');

                foreach ($whTransmittalItems as $tId => $items) {
                    $transmittal = $items->first()?->transmittal;
                    if ($transmittal) {
                        $tDate = Carbon::parse($items->first()->created_at ?? ($transmittal->tanggal ?? $transmittal->created_at))->locale(app()->getLocale());
                        $destName = $transmittal->destination?->name ?? __('Gudang Tujuan');
                        $petugas = $transmittal->createdBy?->name ?? __('Petugas Gudang');
                        $count = $items->count();

                        $timeline[] = [
                            'do_order' => $doOrder,
                            'stage_order' => 65,
                            'date' => $tDate->translatedFormat('d M Y'),
                            'time' => $tDate->format('H:i') !== '00:00' ? $tDate->format('H:i') : '-',
                            'timestamp' => $tDate->timestamp,
                            'title' => __('Dikirim Ke Gudang'),
                            'short_title' => __('Dikirim ke Gudang'),
                            'badge' => __('Pengiriman Gudang'),
                            'badge_color' => 'teal',
                            'desc' => __(':destination - Oleh: :officer', [
                                'destination' => $destName,
                                'officer' => $petugas,
                            ]),
                            'short_desc' => $destName,
                            'icon' => 'truck',
                        ];
                    }
                }
            }

            // Material Issues (MIR)
            foreach ($do->deliveryOrderReceiptDetails as $dDetail) {
                foreach ($dDetail->materialIssueDetails as $miDetail) {
                    if ($miDetail->materialIssue) {
                        $miDate = Carbon::parse($miDetail->materialIssue->tanggal ?? $miDetail->created_at)->locale(app()->getLocale());
                        $timeline[] = [
                            'do_order' => $doOrder,
                            'stage_order' => 70,
                            'date' => $miDate->translatedFormat('d M Y'),
                            'time' => $miDate->format('H:i') !== '00:00' ? $miDate->format('H:i') : '-',
                            'timestamp' => $miDate->timestamp,
                            'title' => __('Pengambilan Barang (MIR: :mir)', ['mir' => $miDetail->materialIssue->mir_number]),
                            'short_title' => __('Pengambilan Barang (MIR)'),
                            'badge' => __('Material Issued'),
                            'badge_color' => 'teal',
                            'desc' => __("Material ':material' sebanyak :qty :uoi diserahkan kepada :recipient (Stage: :stage).", [
                                'material' => $dDetail->description,
                                'qty' => $miDetail->diserahkan,
                                'uoi' => $dDetail->uoi,
                                'recipient' => $miDetail->materialIssue->diminta_oleh,
                                'stage' => $miDetail->stage_when_issued,
                            ]),
                            'short_desc' => __('MIR :mir • :qty :uoi', [
                                'mir' => $miDetail->materialIssue->mir_number,
                                'qty' => $miDetail->diserahkan,
                                'uoi' => $dDetail->uoi,
                            ]),
                            'icon' => 'arrow-right-on-rectangle',
                        ];
                    }
                }
            }

            // Invoicing Receipts
            foreach ($do->invoicingReceipts as $inv) {
                if ($inv->hasInvoiceData()) {
                    $rawInvDate = $inv->tanggal_terima_koreksi_invoice
                        ?? $inv->tanggal_invoice
                        ?? $inv->tanggal_terima_grs
                        ?? $inv->updated_at
                        ?? $inv->created_at;
                    $invDate = Carbon::parse($rawInvDate)->locale(app()->getLocale());

                    $timeline[] = [
                        'do_order' => $doOrder,
                        'stage_order' => 80,
                        'date' => $invDate->translatedFormat('d M Y'),
                        'time' => '-',
                        'timestamp' => $invDate->timestamp,
                        'title' => __('Penerimaan Berkas Penagihan (Invoicing)'),
                        'short_title' => __('Berkas Penagihan Diterima'),
                        'badge' => __('Invoicing Entry'),
                        'badge_color' => 'cyan',
                        'desc' => __('Berkas penagihan untuk DO :do diterima oleh Bagian Penerimaan Invoice. No Invoice: :invoice', [
                            'do' => $inv->no_do,
                            'invoice' => $inv->no_invoice,
                        ]),
                        'short_desc' => __('Bagian Invoice • No. :invoice', ['invoice' => $inv->no_invoice]),
                        'icon' => 'currency-dollar',
                    ];
                }

                if ($inv->tanggal_kirim_kasir) {
                    $kasirDate = Carbon::parse($inv->tanggal_kirim_kasir)->locale(app()->getLocale());
                    $timeline[] = [
                        'do_order' => $doOrder,
                        'stage_order' => 90,
                        'date' => $kasirDate->translatedFormat('d M Y'),
                        'time' => '-',
                        'timestamp' => $kasirDate->timestamp,
                        'title' => __('Berkas Dikirim ke Kasir untuk Pembayaran'),
                        'short_title' => __('Dikirim ke Kasir'),
                        'badge' => __('Kasir / Payment'),
                        'badge_color' => 'emerald',
                        'desc' => __('Dokumen penagihan telah diverifikasi dan diserahkan ke bagian Kasir untuk proses pembayaran.'),
                        'short_desc' => __('Proses pembayaran Kasir'),
                        'icon' => 'banknotes',
                    ];
                }
            }
        }

        // Urutkan timeline berdasarkan urutan DO, tahapan SOP alur proses, lalu timestamp
        usort($timeline, function (array $a, array $b): int {
            return ($a['do_order'] <=> $b['do_order'])
                ?: ($a['stage_order'] <=> $b['stage_order'])
                ?: ($a['timestamp'] <=> $b['timestamp']);
        });

        // Tentukan Current Pipeline Stage
        $currentStageIndex = 1;
        $currentStageLabel = __('PO Diterbitkan');
        $isRdtvStage = false;

        if ($uniqueDos->isNotEmpty()) {
            $currentStageIndex = 2;
            $currentStageLabel = __('Fisik Tiba di Receiving');

            $hasPost103 = $uniqueDos->contains(fn (DeliveryOrderReceipt $do): bool => $do->post_103 !== null);
            if ($hasPost103) {
                $currentStageIndex = 3;
                $currentStageLabel = __('Posting MIGO 103 Selesai');
            }

            $hasQcKirim = $uniqueDos->contains(fn (DeliveryOrderReceipt $do): bool => $do->qcHistories->where('status', 'Kirim')->isNotEmpty());
            if ($hasQcKirim) {
                $currentStageIndex = 4;
                $currentStageLabel = __('Inspeksi ISTEK (QC)');
            }

            $hasQcKembali = $uniqueDos->contains(fn (DeliveryOrderReceipt $do): bool => $do->qcHistories->where('status', 'Kembali')->isNotEmpty());
            if ($hasQcKembali) {
                $currentStageIndex = 4;
                $currentStageLabel = __('Inspeksi ISTEK Selesai');
            }

            $hasGrs = $uniqueDos->contains(fn (DeliveryOrderReceipt $do): bool => $do->grsRdtvItems->where('grsRdtv.category', 'GRS')->isNotEmpty() || $do->status === 'GRS');
            $hasRdtv = $uniqueDos->contains(fn (DeliveryOrderReceipt $do): bool => $do->grsRdtvItems->where('grsRdtv.category', 'RDTV')->isNotEmpty() || $do->status === 'RDTV');

            if ($hasGrs) {
                $currentStageIndex = 5;
                $currentStageLabel = __('GRS Terbit (105)');
            } elseif ($hasRdtv) {
                $currentStageIndex = 5;
                $currentStageLabel = __('RDTV Terbit (Retur Material)');
                $isRdtvStage = true;
            }
        }

        // Kumpulkan alasan-alasan penolakan RDTV jika ada
        $rdtvReasons = [];
        foreach ($uniqueDos as $do) {
            $rdtvItems = $do->grsRdtvItems->filter(fn (GrsRdtvItem $item): bool => $item->grsRdtv?->category === 'RDTV');
            if ($rdtvItems->isNotEmpty() || $do->status === 'RDTV') {
                $reasons = $rdtvItems->pluck('reason')->filter()->unique()->values()->all();
                if (empty($reasons) && ! empty($do->delay_notes)) {
                    $reasons[] = $do->delay_notes;
                }
                $rdtvReasons[] = [
                    'do_no' => $do->delivery_order_no ?: $do->document_code,
                    'reason' => ! empty($reasons) ? implode('; ', $reasons) : __('Alasan tidak disebutkan'),
                ];
            }
        }

        $activeDo = $uniqueDos->firstWhere('id', (int) $this->activeDoTab) ?? $uniqueDos->first();
        $activeDoIsRdtv = $activeDo && ($activeDo->status === 'RDTV' || $activeDo->grsRdtvItems->where('grsRdtv.category', 'RDTV')->isNotEmpty());
        $hasAnyRdtv = ! empty($rdtvReasons) || $uniqueDos->contains(fn (DeliveryOrderReceipt $do): bool => $do->status === 'RDTV');
        $hasAnyGrs = $uniqueDos->contains(fn (DeliveryOrderReceipt $do): bool => $do->grsRdtvItems->where('grsRdtv.category', 'GRS')->isNotEmpty() || $do->status === 'GRS');

        $rdtvCompliances = RdtvCompliance::whereIn('delivery_order_receipt_id', $uniqueDos->pluck('id'))
            ->with(['deliveryOrderReceipt', 'reviewedBy'])
            ->latest()
            ->get();

        if (empty($this->selectedRdtvDoId) && $hasAnyRdtv) {
            $rdtvDo = $activeDoIsRdtv ? $activeDo : $uniqueDos->first(fn (DeliveryOrderReceipt $do): bool => $do->status === 'RDTV' || $do->grsRdtvItems->where('grsRdtv.category', 'RDTV')->isNotEmpty());
            $this->selectedRdtvDoId = $rdtvDo?->id;
        }

        // Format Material Items & Fulfillment
        $materialItems = [];
        foreach ($poItems as $item) {
            $receivedQty = (float) $details->where('purchase_order_issued_id', $item->id)->sum('quantity');
            $poQty = (float) $item->qty_po;

            $statusText = __('Belum Diterima');
            $statusColor = 'gray';

            if ($receivedQty >= $poQty && $poQty > 0) {
                $statusText = __('Diterima Lengkap');
                $statusColor = 'emerald';
            } elseif ($receivedQty > 0) {
                $statusText = __('Diterima Parsial');
                $statusColor = 'amber';
            }

            // Lokasi penyimpanan aktual
            $itemLocations = $details->where('purchase_order_issued_id', $item->id)
                ->map(fn (DeliveryOrderReceiptDetail $d): string => $d->locationReceiving->name ?? '-')
                ->unique()
                ->values()
                ->toArray();

            $materialItems[] = [
                'item_no' => $item->item_no,
                'material_code' => $item->material_code ?? '-',
                'description' => $item->description,
                'qty_po' => $poQty,
                'qty_received' => $receivedQty,
                'uoi' => $item->uoi,
                'mrp_type' => $item->mrp_type,
                'material_type' => $item->material_type ?? '-',
                'status_text' => $statusText,
                'status_color' => $statusColor,
                'locations' => ! empty($itemLocations) ? implode(', ', $itemLocations) : __('Belum diatur'),
            ];
        }

        // Invoicing & GRS Documents
        $invoicingReceipt = $this->resolveOrCreateInvoicingReceipt();
        $grsItems = $uniqueDos->flatMap(fn (DeliveryOrderReceipt $do) => $do->grsRdtvItems)->unique('id')->values();

        // Single dossier file info
        $dossierInfo = null;
        if ($invoicingReceipt && ! empty($invoicingReceipt->dokumen_invoice)) {
            $kelengkapan = $invoicingReceipt->dokumen_kelengkapan;
            $dossierInfo = (is_array($kelengkapan) && isset($kelengkapan['file_path']))
                ? $kelengkapan
                : [
                    'file_path' => $invoicingReceipt->dokumen_invoice,
                    'original_name' => basename($invoicingReceipt->dokumen_invoice),
                    'file_size' => null,
                    'uploaded_at' => $invoicingReceipt->updated_at?->format('Y-m-d H:i:s'),
                ];
        }

        $this->trackingData = [
            'po' => [
                'number' => $firstPo->purchase_order_no,
                'vendor_id' => $firstPo->vendor_id,
                'vendor_name' => $vendor?->name ?? $firstPo->vendor_name,
                'date_create' => $firstPo->date_create?->copy()->locale(app()->getLocale())->translatedFormat('d M Y') ?? '-',
                'delivery_date_po' => $firstPo->delivery_date_po?->copy()->locale(app()->getLocale())->translatedFormat('d M Y') ?? '-',
                'po_status' => __($firstPo->po_status ?? 'Active'),
                'requisitioner' => $firstPo->requisitioner,
                'currency' => $firstPo->currency ?? 'IDR',
                'total_amount' => (float) $firstPo->total_amount_in_lc,
                'total_items' => $poItems->count(),
            ],
            'pipeline' => [
                'current_stage_index' => $currentStageIndex,
                'current_stage_label' => $currentStageLabel,
                'is_rdtv' => $isRdtvStage,
                'has_rdtv' => $hasAnyRdtv,
            ],
            'has_rdtv' => $hasAnyRdtv,
            'is_rdtv_only' => $hasAnyRdtv && ! $hasAnyGrs,
            'active_do_is_rdtv' => $activeDoIsRdtv,
            'rdtv_reasons' => $rdtvReasons,
            'rdtv_compliances' => $rdtvCompliances,
            'unique_dos' => $uniqueDos,
            'details' => $details,
            'material_items' => $materialItems,
            'timeline' => $timeline,
            'invoicing_receipt' => $invoicingReceipt,
            'grs_items' => $grsItems,
            'checklist_definitions' => $this->getTranslatedChecklistDefinitions(),
            'dossier_file' => $dossierInfo,
            'has_dossier' => ! empty($invoicingReceipt?->dokumen_invoice),
            'uploaded_checklist' => $invoicingReceipt?->dokumen_kelengkapan ?? [],
            'uploaded_count' => ! empty($invoicingReceipt?->dokumen_invoice) ? 1 : 0,
        ];
    }

    /**
     * Menyaring duplikat GrsRdtvItem pada satu DeliveryOrderReceipt agar 1 penerimaan hanya tampil 1x,
     * sambil tetap mempertahankan beberapa penerimaan sah (beda No. GRS parsial atau multi-termin berbeda berkas).
     *
     * @return Collection<int, GrsRdtvItem>
     */
    protected function deduplicateGrsItemsForDo(DeliveryOrderReceipt $do): Collection
    {
        $items = $do->grsRdtvItems->filter(fn (GrsRdtvItem $it): bool => $it->grsRdtv !== null);
        if ($items->count() <= 1) {
            return $items->values();
        }

        $result = collect();
        $byCategory = $items->groupBy(fn (GrsRdtvItem $it): string => strtoupper((string) ($it->grsRdtv?->category ?? 'GRS')));

        foreach ($byCategory as $category => $catItems) {
            if ($catItems->count() === 1) {
                $result->push($catItems->first());

                continue;
            }

            // Prioritaskan item kanonik: punya InvoicingReceipt & No. GRS/RDTV > punya file fisik eksis > ID terbaru
            $sorted = $catItems->sortByDesc(function (GrsRdtvItem $it) use ($category): array {
                $docNo = $category === 'RDTV'
                    ? trim((string) ($it->invoicingReceipt?->no_rdtv ?? ''))
                    : trim((string) ($it->invoicingReceipt?->no_grs ?? ''));
                $hasFile = filled($it->file_path) && Storage::disk('public')->exists((string) $it->file_path);

                return [
                    $it->invoicingReceipt !== null ? 1 : 0,
                    $docNo !== '' ? 1 : 0,
                    $hasFile ? 1 : 0,
                    (int) $it->id,
                ];
            })->values();

            // Jika kategori GRS memiliki lebih dari 1 nomor GRS berbeda yang valid (penerimaan parsial), pertahankan 1 per No. GRS
            if ($category === 'GRS') {
                $withDistinctNoGrs = $sorted
                    ->filter(fn (GrsRdtvItem $it): bool => trim((string) ($it->invoicingReceipt?->no_grs ?? '')) !== '')
                    ->unique(fn (GrsRdtvItem $it): string => strtoupper(trim((string) $it->invoicingReceipt->no_grs)))
                    ->values();

                if ($withDistinctNoGrs->count() > 1) {
                    foreach ($withDistinctNoGrs as $partialItem) {
                        $result->push($partialItem);
                    }

                    continue;
                }

                // Jika mode Termin dan memiliki berkas PDF berbeda untuk tiap termin, pertahankan 1 per file_path unik
                if ($do->receipt_mode === 'Termin') {
                    $distinctFiles = $sorted
                        ->filter(fn (GrsRdtvItem $it): bool => filled($it->file_path))
                        ->unique(fn (GrsRdtvItem $it): string => (string) $it->file_path)
                        ->values();

                    if ($distinctFiles->count() > 1) {
                        foreach ($distinctFiles as $terminItem) {
                            $result->push($terminItem);
                        }

                        continue;
                    }
                }
            }

            // Selain kasus penerimaan terpisah di atas, ambil hanya 1 item kanonik untuk DO & kategori ini
            $result->push($sorted->first());
        }

        return $result->sortBy('id')->values();
    }

    /**
     * Return the invoice checklist definitions translated for the active locale.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function getTranslatedChecklistDefinitions(): array
    {
        return array_map(static function (array $item): array {
            return [
                ...$item,
                'name' => __($item['name']),
                'desc' => __($item['desc']),
                'badge' => __($item['badge']),
            ];
        }, self::INVOICE_CHECKLIST);
    }

    public function uploadBerkasPenagihan(): void
    {
        $this->validate([
            'berkasPenagihanFile' => ['required', 'file', 'mimes:pdf,zip,rar,jpg,jpeg,png', 'max:25600'],
        ], [
            'berkasPenagihanFile.required' => __('Harap pilih berkas penagihan invoice terlebih dahulu.'),
            'berkasPenagihanFile.file' => __('Berkas tidak valid.'),
            'berkasPenagihanFile.mimes' => __('Format berkas wajib berupa PDF, ZIP, RAR, JPG, JPEG, atau PNG.'),
            'berkasPenagihanFile.max' => __('Ukuran berkas maksimal 25 MB.'),
        ]);

        $invoicingReceipt = $this->resolveOrCreateInvoicingReceipt();
        if (! $invoicingReceipt) {
            session()->flash('upload_error', __('Gagal menemukan atau membuat berkas penagihan untuk PO ini.'));

            return;
        }

        if ($invoicingReceipt->jenis === 'RDTV' && empty($invoicingReceipt->no_grs)) {
            session()->flash('upload_error', __('Pengajuan penagihan ditangguhkan karena dokumen ini berstatus RDTV (Retur / Penolakan). Silakan hubungi Tim Pengadaan PKT.'));

            return;
        }

        $file = $this->berkasPenagihanFile;
        $ext = $file->getClientOriginalExtension();
        $origName = $file->getClientOriginalName();
        $size = $file->getSize();

        $safeFilename = "berkas_penagihan_{$this->activePo}_".time().'_'.Str::random(6).".{$ext}";
        $storedPath = $file->storeAs("berkas-penagihan/{$this->activePo}", $safeFilename, 'public');

        $invoicingReceipt->dokumen_invoice = $storedPath;
        $invoicingReceipt->dokumen_kelengkapan = [
            'file_path' => $storedPath,
            'original_name' => $origName,
            'file_size' => $size,
            'uploaded_at' => now()->format('Y-m-d H:i:s'),
        ];
        $invoicingReceipt->save();

        $this->berkasPenagihanFile = null;
        $this->loadTrackingData();

        session()->flash('upload_success', __('Berkas penagihan invoice ":name" berhasil diunggah.', ['name' => $origName]));
    }

    public function downloadBerkasPenagihan(): mixed
    {
        $invoicingReceipt = $this->resolveOrCreateInvoicingReceipt();
        $path = $invoicingReceipt?->dokumen_invoice;

        if (empty($path)) {
            session()->flash('download_error', __('Berkas penagihan invoice belum diunggah.'));

            return null;
        }

        if (! Storage::disk('public')->exists($path)) {
            session()->flash('download_error', __('File tidak ditemukan di penyimpanan server.'));

            return null;
        }

        $kelengkapan = $invoicingReceipt->dokumen_kelengkapan;
        $filename = (is_array($kelengkapan) && isset($kelengkapan['original_name']))
            ? $kelengkapan['original_name']
            : basename($path);

        return $this->publicDisk()->download($path, $filename);
    }

    public function deleteBerkasPenagihan(): void
    {
        $invoicingReceipt = $this->resolveOrCreateInvoicingReceipt();
        if (! $invoicingReceipt) {
            return;
        }

        $path = $invoicingReceipt->dokumen_invoice;
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        $invoicingReceipt->dokumen_invoice = null;
        $invoicingReceipt->dokumen_kelengkapan = null;
        $invoicingReceipt->save();

        $this->loadTrackingData();

        session()->flash('upload_success', __('Berkas dokumen penagihan berhasil dihapus.'));
    }

    // Backward-compatibility methods for checklist calls
    public function uploadChecklistDoc(string $key): void
    {
        if (isset($this->tempUploads[$key])) {
            $this->berkasPenagihanFile = $this->tempUploads[$key];
            $this->uploadBerkasPenagihan();
            unset($this->tempUploads[$key]);
        }
    }

    public function deleteChecklistDoc(?string $key = null): void
    {
        $this->deleteBerkasPenagihan();
    }

    public function downloadChecklistDoc(?string $key = null): mixed
    {
        return $this->downloadBerkasPenagihan();
    }

    public function downloadVerifikasiGrs(?int $invoicingReceiptId = null): mixed
    {
        $receipt = $invoicingReceiptId
            ? InvoicingReceipt::find($invoicingReceiptId)
            : $this->resolveOrCreateInvoicingReceipt();

        $grsPath = $receipt?->dokumen_grs ?: $receipt?->grsRdtvItem?->file_path;
        if (! $receipt || empty($receipt->dokumen_verifikasi_grs) || ($grsPath && $grsPath === $receipt->dokumen_verifikasi_grs)) {
            session()->flash('download_error', __('Surat Verifikasi GRS belum diunggah oleh Tim Penerimaan Invoice.'));

            return null;
        }

        if (! Storage::disk('public')->exists($receipt->dokumen_verifikasi_grs)) {
            session()->flash('download_error', __('File Surat Verifikasi GRS tidak ditemukan di penyimpanan server.'));

            return null;
        }

        $safeName = "Surat_Verifikasi_GRS_PO_{$this->activePo}.pdf";

        return $this->publicDisk()->download($receipt->dokumen_verifikasi_grs, $safeName);
    }

    public function downloadDokumenGrs(?int $invoicingReceiptId = null): mixed
    {
        $receipt = $invoicingReceiptId
            ? InvoicingReceipt::find($invoicingReceiptId)
            : $this->resolveOrCreateInvoicingReceipt();

        $path = $receipt?->dokumen_grs ?: $receipt?->grsRdtvItem?->file_path;

        if (! $receipt || empty($path)) {
            session()->flash('download_error', __('Dokumen GRS belum diunggah.'));

            return null;
        }

        if (! Storage::disk('public')->exists($path)) {
            session()->flash('download_error', __('File Dokumen GRS tidak ditemukan di penyimpanan server.'));

            return null;
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';
        $safeName = "Dokumen_GRS_PO_{$this->activePo}.{$ext}";

        return $this->publicDisk()->download($path, $safeName);
    }

    public function downloadGrsReceiving(int $grsItemId): mixed
    {
        $item = GrsRdtvItem::find($grsItemId);

        if (! $item || empty($item->file_path)) {
            session()->flash('download_error', __('Berkas GRS belum diunggah oleh Tim Receiving.'));

            return null;
        }

        if (! Storage::disk('public')->exists($item->file_path)) {
            session()->flash('download_error', __('File Berkas GRS tidak ditemukan di penyimpanan server.'));

            return null;
        }

        $filename = basename($item->file_path);

        return $this->publicDisk()->download($item->file_path, $filename);
    }

    public function submitRdtvCompliance(): void
    {
        $this->validate([
            'rdtvComplianceFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:20480'],
            'selectedRdtvDoId' => ['required', 'integer', 'exists:delivery_order_receipts,id'],
            'rdtvComplianceNotes' => ['nullable', 'string', 'max:1000'],
        ], [
            'rdtvComplianceFile.required' => __('Harap pilih berkas sertifikat / dokumen pemenuhan terlebih dahulu.'),
            'rdtvComplianceFile.file' => __('Berkas tidak valid.'),
            'rdtvComplianceFile.mimes' => __('Format berkas wajib berupa PDF, JPG, JPEG, atau PNG.'),
            'rdtvComplianceFile.max' => __('Ukuran berkas maksimal 20 MB.'),
            'selectedRdtvDoId.required' => __('Pilih surat jalan (DO) yang akan diajukan dokumen susulan.'),
        ]);

        $do = DeliveryOrderReceipt::find($this->selectedRdtvDoId);
        if (! $do) {
            session()->flash('rdtv_error', __('Surat jalan tidak ditemukan.'));

            return;
        }

        $file = $this->rdtvComplianceFile;
        $ext = $file->getClientOriginalExtension();
        $origName = $file->getClientOriginalName();
        $size = $file->getSize();

        $safeFilename = "rdtv_compliance_{$do->delivery_order_no}_".time().'_'.Str::random(6).".{$ext}";
        $storedPath = $file->storeAs("rdtv-compliances/{$this->activePo}", $safeFilename, 'public');

        $detail = $do->deliveryOrderReceiptDetails->first();
        $detectedDoc = $this->getDetectedRdtvDocumentName();
        $docType = ! empty($detectedDoc) ? $detectedDoc : 'COO / Sertifikat';

        $compliance = RdtvCompliance::create([
            'delivery_order_receipt_id' => $do->id,
            'purchase_order_issued_id' => $detail?->purchase_order_issued_id,
            'vendor_id' => $this->verifiedVendorId,
            'document_type' => $docType,
            'file_path' => $storedPath,
            'original_filename' => $origName,
            'file_size' => $size,
            'vendor_notes' => ! empty($this->rdtvComplianceNotes) ? trim($this->rdtvComplianceNotes) : null,
            'status' => 'Menunggu Review',
        ]);

        // Catat pada log penundaan DO
        $do->delayLogs()->create([
            'delay_reason' => 'Dokumen Susulan Diunggah',
            'delay_notes' => 'Vendor mengunggah dokumen pemenuhan: '.$origName.(! empty($this->rdtvComplianceNotes) ? ' (Catatan: '.$this->rdtvComplianceNotes.')' : ''),
        ]);

        // Kirim notifikasi lonceng Filament ke petugas Receiving agar segera memproses pengajuan ulang
        $this->notifyReceivingTeamOfRdtvCompliance($do, $compliance, $docType, $origName);

        $this->rdtvComplianceFile = null;
        $this->rdtvComplianceNotes = '';
        $this->loadTrackingData();

        session()->flash('rdtv_success', __('Dokumen pemenuhan ":name" berhasil diunggah dan sedang menunggu verifikasi Tim Receiving / QC.', ['name' => $origName]));
    }

    protected function notifyReceivingTeamOfRdtvCompliance(
        DeliveryOrderReceipt $do,
        RdtvCompliance $compliance,
        string $docType,
        string $origName
    ): void {
        if (! Schema::hasTable('notifications') || ! Schema::hasTable('users')) {
            return;
        }

        try {
            $recipients = collect();

            // Prioritaskan penerima DO & pembuat DO
            $directIds = array_values(array_filter([$do->received_by, $do->created_by]));
            if (! empty($directIds)) {
                $directUsers = User::whereIn('id', $directIds)
                    ->when(Schema::hasColumn('users', 'is_active'), fn ($q) => $q->where('is_active', true))
                    ->get();
                $recipients = $recipients->merge($directUsers);
            }

            // Tambahkan petugas Receiving / Admin yang aktif
            if (Schema::hasTable('roles') && Schema::hasTable('model_has_roles')) {
                $receivingRoles = [
                    'Developer',
                    'Administrator',
                    'AVP Receiving',
                    'Admin Receiving',
                    'Admin Sparepart',
                    'Admin Chemical',
                    'Admin Bahan Baku',
                    'Staff Receiving',
                ];

                $roleUsers = User::query()
                    ->when(Schema::hasColumn('users', 'is_active'), fn ($q) => $q->where('is_active', true))
                    ->whereHas('roles', fn ($q) => $q->whereIn('name', $receivingRoles))
                    ->get();

                $recipients = $recipients->merge($roleUsers);
            }

            if ($recipients->isEmpty()) {
                $recipients = User::query()
                    ->when(Schema::hasColumn('users', 'is_active'), fn ($q) => $q->where('is_active', true))
                    ->get();
            }

            $recipients = $recipients->unique('id')->values();
            if ($recipients->isEmpty()) {
                return;
            }

            $poNo = $this->activePo ?: ($do->deliveryOrderReceiptDetails->first()?->purchaseOrderIssued?->purchase_order_no ?? '-');
            $viewUrl = DeliveryOrderReceiptResource::getUrl('view', ['record' => $do->id]);

            FilamentNotification::make()
                ->title("Softcopy Sertifikat Masuk — PO {$poNo}")
                ->body("Vendor mengunggah softcopy {$docType} ({$origName}) untuk DO {$do->delivery_order_no}. Harap segera periksa di Penerimaan DO dan ajukan ulang.")
                ->icon('heroicon-o-document-arrow-up')
                ->warning()
                ->actions([
                    NotificationAction::make('lihat_do')
                        ->label('Cek di Penerimaan DO')
                        ->button()
                        ->url($viewUrl),
                ])
                ->sendToDatabase($recipients);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function downloadRdtvCompliance(int $complianceId): mixed
    {
        $compliance = RdtvCompliance::find($complianceId);

        if (! $compliance || empty($compliance->file_path)) {
            session()->flash('download_error', __('Berkas dokumen pemenuhan tidak ditemukan.'));

            return null;
        }

        if (! Storage::disk('public')->exists($compliance->file_path)) {
            session()->flash('download_error', __('File dokumen pemenuhan tidak ditemukan di penyimpanan server.'));

            return null;
        }

        return $this->publicDisk()->download($compliance->file_path, $compliance->original_filename);
    }

    /**
     * Format document name with Title Case while preserving uppercase for technical acronyms.
     */
    public function formatRdtvDocumentName(string $name): string
    {
        $acronyms = [
            'COO', 'COA', 'MSDS', 'SDS', 'MTC', 'TDS', 'COC', 'LPKB',
            'PO', 'DO', 'BA', 'BAPP', 'BATE', 'SIK', 'ISO', 'QC', 'QA',
            'QR', 'SNI', 'ASTM', 'ASME', 'API', 'DIN', 'JIS', 'BS', 'EN', 'CE',
        ];

        return preg_replace_callback('/\b[a-zA-Z0-9]+\b/', function ($matches) use ($acronyms) {
            $word = $matches[0];
            $upper = strtoupper($word);
            if (in_array($upper, $acronyms, true)) {
                return $upper;
            }

            return ucfirst(strtolower($word));
        }, trim($name));
    }

    /**
     * Get the detected document name from rejection reason.
     */
    public function getDetectedRdtvDocumentName(): ?string
    {
        $reason = $this->getSelectedRdtvReason();

        if (empty($reason)) {
            return null;
        }

        $trimmed = trim($reason);

        // Strip prefixes like "Tidak melampirkan", "Belum melampirkan", "Tanpa", "Tidak ada"
        if (preg_match('/^(?:tidak\s+melampirkan|belum\s+melampirkan|tidak\s+ada|belum\s+ada|tanpa|kurang|missing|without)\s+(?:certificate(?!\s+of)\s+|sertifikat(?!\s+of)\s+|dokumen\s+|berkas\s+|surat\s+|lembar\s+|file\s+)?(.+)$/i', $trimmed, $matches)) {
            $doc = rtrim(trim($matches[1]), '.,; ');
            if (! empty($doc)) {
                return $this->formatRdtvDocumentName($doc);
            }
        }

        // If the reason mentions known document types
        if (preg_match('/\b(coo|coa|msds|sds|mtc|tds|coc|lpkb|sertifikat|certificate)\b/i', $trimmed)) {
            return $this->formatRdtvDocumentName($trimmed);
        }

        return null;
    }

    /**
     * Resolve dynamic upload title based on rejection reason.
     */
    public function getRdtvUploadTitle(): string
    {
        $doc = $this->getDetectedRdtvDocumentName();

        if (! empty($doc)) {
            return __('Unggah Softfile Sertifikat / Dokumen :doc', ['doc' => $doc]);
        }

        return __('Unggah Softfile / Dokumen Pemenuhan');
    }

    /**
     * Get the rejection reason for the currently selected or active RDTV DO.
     */
    public function getSelectedRdtvReason(): ?string
    {
        $uniqueDos = $this->trackingData['unique_dos'] ?? collect();

        $targetDo = null;
        if (! empty($this->selectedRdtvDoId)) {
            $targetDo = $uniqueDos->firstWhere('id', (int) $this->selectedRdtvDoId);
        }

        if (! $targetDo) {
            $targetDo = $uniqueDos->first(fn (DeliveryOrderReceipt $do): bool => $do->status === 'RDTV' || $do->grsRdtvItems->where('grsRdtv.category', 'RDTV')->isNotEmpty());
        }

        if (! $targetDo) {
            return null;
        }

        $rdtvItem = $targetDo->grsRdtvItems->firstWhere('grsRdtv.category', 'RDTV');

        return $rdtvItem?->reason ?: $targetDo->delay_notes;
    }

    /**
     * Get the public storage disk adapter with full FilesystemAdapter typing.
     */
    protected function publicDisk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return $disk;
    }

    protected function resolveOrCreateInvoicingReceipt(): ?InvoicingReceipt
    {
        if (empty($this->activePo)) {
            return null;
        }

        $poItems = PurchaseOrderIssued::where('purchase_order_no', $this->activePo)->get();
        if ($poItems->isEmpty()) {
            return null;
        }

        $poItemIds = $poItems->pluck('id')->toArray();

        // 1. Cek apakah ada InvoicingReceipt yang match dengan active DO
        if (! empty($this->activeDoTab)) {
            $matchedDoReceipt = InvoicingReceipt::where('delivery_order_receipt_id', (int) $this->activeDoTab)
                ->latest()
                ->first();
            if ($matchedDoReceipt) {
                return $matchedDoReceipt;
            }
        }

        // 2. Cek apakah ada InvoicingReceipt berdasarkan no_po atau purchase_order_issued_id
        $existing = InvoicingReceipt::where('no_po', $this->activePo)
            ->orWhereIn('purchase_order_issued_id', $poItemIds)
            ->latest()
            ->first();

        if ($existing) {
            return $existing;
        }

        // 3. Jika belum ada, buat record baru
        $firstPo = $poItems->first();
        $vendor = $this->resolveVendorForPo($firstPo);

        $detail = DeliveryOrderReceiptDetail::with(['deliveryOrderReceipt.grsRdtvItems'])
            ->whereIn('purchase_order_issued_id', $poItemIds)
            ->first();
        $do = $detail?->deliveryOrderReceipt;
        $grsItem = $do?->grsRdtvItems?->first();

        return InvoicingReceipt::create([
            'no_po' => $this->activePo,
            'purchase_order_issued_id' => $firstPo->id,
            'delivery_order_receipt_id' => $do?->id,
            'grs_rdtv_item_id' => $grsItem?->id,
            'vendor_id' => $vendor?->id,
            'vendor_name' => $vendor?->name ?? $firstPo->vendor_name,
            'email_vendor' => is_array($vendor?->email) ? implode(', ', $vendor->email) : $vendor?->email,
            'no_do' => $do?->delivery_order_no ?? '-',
            'material_type' => InvoicingReceipt::normalizeMaterialType($detail?->material_type ?? $firstPo->material_type),
            'jenis' => 'GRS',
            'status' => 'Menunggu Verifikasi',
            'keterangan' => 'Didaftarkan melalui Portal Tracking Vendor (Self-service penagihan)',
            'tanggal_terima_grs' => now(),
            'dokumen_kelengkapan' => [],
        ]);
    }

    protected function resolveVendorForPo(PurchaseOrderIssued $po): ?Vendor
    {
        if (! empty($po->vendor_id)) {
            $vendor = Vendor::where('vendor_number', $po->vendor_id)->first();
            if ($vendor) {
                return $vendor;
            }
        }

        if (! empty($po->vendor_name)) {
            $vendor = Vendor::where('name', $po->vendor_name)->first();
            if ($vendor) {
                return $vendor;
            }

            $cleaned = trim((string) preg_replace('/(Pusat|Cabang|\bPT\b|\bCV\b)/i', '', $po->vendor_name));
            if (! empty($cleaned)) {
                $vendor = Vendor::where('name', 'like', "%{$cleaned}%")->first();
                if ($vendor) {
                    return $vendor;
                }
            }
        }

        return null;
    }

    /**
     * @return array<string>
     */
    protected function extractEmailsFromVendor(?Vendor $vendor): array
    {
        if (! $vendor) {
            return [];
        }

        $emails = [];
        $rawList = is_array($vendor->email) ? $vendor->email : [$vendor->email];

        foreach ($rawList as $item) {
            if (is_string($item)) {
                preg_match_all('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $item, $matches);
                if (! empty($matches[0])) {
                    foreach ($matches[0] as $match) {
                        $emails[] = strtolower(trim($match));
                    }
                }
            }
        }

        return array_values(array_unique($emails));
    }

    protected function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }

        $name = $parts[0];
        $domain = $parts[1];
        $len = strlen($name);

        if ($len <= 2) {
            $maskedName = substr($name, 0, 1).'*';
        } elseif ($len <= 5) {
            $maskedName = substr($name, 0, 1).'***'.substr($name, -1);
        } else {
            $maskedName = substr($name, 0, 2).str_repeat('*', min(6, $len - 3)).substr($name, -1);
        }

        return $maskedName.'@'.$domain;
    }

    #[Layout('components.layouts.frontend')]
    public function render()
    {
        if ($this->isVerified && ! empty($this->activePo)) {
            $this->loadTrackingData();
        }

        /** @var mixed $view */
        $view = view('livewire.frontend.vendor-po-tracking');

        return $view->title(__('Lacak Pergerakan Dokumen PO - Portal Vendor Pupuk Kalimantan Timur'));
    }
}
