<?php

namespace App\Filament\Imports;

use App\Models\PurchaseOrderIssued;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

class PurchaseOrderIssuedImporter extends Importer
{
    protected static ?string $model = PurchaseOrderIssued::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('purchase_order_and_item')
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['nullable', 'max:20']),
            ImportColumn::make('material_type')
                ->castStateUsing(fn (?string $state): ?string => self::normalizeMaterialType($state))
                ->rules(['nullable', 'max:5']),
            ImportColumn::make('mrp_type')
                ->requiredMapping()
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['required', 'max:10']),
            ImportColumn::make('purchase_order_no')
                ->requiredMapping()
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['required', 'max:12']),
            ImportColumn::make('item_no')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): mixed => self::parseIntegerState($state))
                ->rules(['required', 'integer']),
            ImportColumn::make('material_code')
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['nullable', 'max:20']),
            ImportColumn::make('aac')
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['nullable', 'max:1']),
            ImportColumn::make('abc_indicator')
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['nullable', 'max:1']),
            ImportColumn::make('description')
                ->requiredMapping()
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['required']),
            ImportColumn::make('qty_po')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): mixed => self::parseLocalizedNumberState($state))
                ->rules(['required', 'numeric']),
            ImportColumn::make('uoi')
                ->requiredMapping()
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['required', 'max:5']),
            ImportColumn::make('vendor_id')
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['nullable', 'max:20']),
            ImportColumn::make('vendor_name')
                ->requiredMapping()
                ->castStateUsing(fn (?string $state): ?string => PurchaseOrderIssued::cleanVendorName(self::normalizeNullableString($state)))
                ->rules(['required', 'max:100']),
            ImportColumn::make('date_create')
                ->requiredMapping()
                ->castStateUsing(fn (?string $state): ?string => self::parseDateState($state))
                ->rules(['required', 'date']),
            ImportColumn::make('delivery_date_po')
                ->castStateUsing(fn (?string $state): ?string => self::parseDateState($state))
                ->rules(['nullable', 'date']),
            ImportColumn::make('po_status')
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['nullable', 'max:2']),
            ImportColumn::make('incoterm')
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['nullable', 'max:100']),
            ImportColumn::make('currency')
                ->castStateUsing(fn (?string $state): string => strtoupper(self::normalizeNullableString($state) ?? 'IDR'))
                ->rules(['nullable', 'max:5']),
            ImportColumn::make('net_price')
                ->castStateUsing(fn (mixed $state): mixed => self::parseLocalizedNumberState($state, defaultWhenEmpty: 0.0))
                ->rules(['nullable', 'numeric']),
            ImportColumn::make('total_amount_in_lc')
                ->requiredMapping()
                ->castStateUsing(fn (mixed $state): mixed => self::parseLocalizedNumberState($state))
                ->rules(['required', 'numeric']),
            ImportColumn::make('requisitioner')
                ->requiredMapping()
                ->castStateUsing(fn (?string $state): ?string => self::normalizeNullableString($state))
                ->rules(['required', 'max:100']),
        ];
    }

    public function resolveRecord(): ?PurchaseOrderIssued
    {
        $poNo = $this->data['purchase_order_no'] ?? null;
        $itemNo = $this->data['item_no'] ?? null;
        $poAndItem = $this->data['purchase_order_and_item'] ?? null;

        if ($poAndItem === null && filled($poNo) && is_numeric($itemNo)) {
            $poAndItem = "{$poNo}-{$itemNo}";
            $this->data['purchase_order_and_item'] = $poAndItem;
        }

        // 1. Logika "Create if not exist, otherwise Update"
        $record = filled($poAndItem)
            ? PurchaseOrderIssued::firstOrNew([
                'purchase_order_and_item' => $poAndItem,
            ])
            : new PurchaseOrderIssued;

        // 2. Pertahankan kode SAP material_type eksisting bila CSV hanya berisi nilai non-SAP (mis. INVESTASI -> null)
        $incomingMaterialType = $this->data['material_type'] ?? null;
        if ($record->exists && $incomingMaterialType === null && filled($record->material_type)) {
            $incomingMaterialType = $record->material_type;
            $this->data['material_type'] = $incomingMaterialType;
        }

        // 3. Cek perubahan hanya jika seluruh kolom wajib sudah bertipe valid agar tidak men-skip baris yang wajib gagal validasi
        if (
            $record->exists
            && filled($poNo)
            && is_numeric($itemNo)
            && filled($this->data['mrp_type'] ?? null)
            && filled($this->data['description'] ?? null)
            && is_numeric($this->data['qty_po'] ?? null)
            && filled($this->data['uoi'] ?? null)
            && filled($this->data['vendor_name'] ?? null)
            && self::isValidIsoDate($this->data['date_create'] ?? null)
            && ($this->data['delivery_date_po'] === null || self::isValidIsoDate($this->data['delivery_date_po']))
            && is_numeric($this->data['net_price'] ?? 0)
            && is_numeric($this->data['total_amount_in_lc'] ?? null)
            && filled($this->data['requisitioner'] ?? null)
        ) {
            $probe = clone $record;
            $probe->fill([
                'purchase_order_and_item' => $poAndItem,
                'material_type' => $incomingMaterialType,
                'mrp_type' => $this->data['mrp_type'],
                'aac' => $this->data['aac'] ?? null,
                'abc_indicator' => $this->data['abc_indicator'] ?? null,
                'purchase_order_no' => $poNo,
                'item_no' => (int) $itemNo,
                'material_code' => $this->data['material_code'] ?? null,
                'description' => $this->data['description'],
                'qty_po' => (float) $this->data['qty_po'],
                'uoi' => $this->data['uoi'],
                'vendor_id' => $this->data['vendor_id'] ?? null,
                'vendor_name' => $this->data['vendor_name'],
                'date_create' => $this->data['date_create'],
                'delivery_date_po' => $this->data['delivery_date_po'] ?? null,
                'po_status' => $this->data['po_status'] ?? null,
                'incoterm' => $this->data['incoterm'] ?? null,
                'currency' => $this->data['currency'] ?? 'IDR',
                'net_price' => (float) ($this->data['net_price'] ?? 0),
                'total_amount_in_lc' => (float) $this->data['total_amount_in_lc'],
                'requisitioner' => $this->data['requisitioner'],
            ]);

            if (! $probe->isDirty()) {
                return null;
            }
        }

        return $record;
    }

    /**
     * Menormalkan Material Type ke kode SAP valid (maks. 5 karakter, mis. ZSP/ZPM/ZRM/ZSM/ZFP)
     * atau null jika kosong, placeholder, atau berisi nilai non-Material-Type seperti INVESTASI/NONSTOCK/MRP Type.
     */
    public static function normalizeMaterialType(?string $value): ?string
    {
        $clean = strtoupper(trim((string) $value));

        if ($clean === '' || in_array($clean, ['-', 'NULL', 'NONE', 'N/A', '#N/A', 'KOSONG', 'NOT FOUND'], true)) {
            return null;
        }

        if (in_array($clean, ['INVESTASI', 'NONSTOCK', 'NON STOCK', 'NON-STOCK', 'PD', 'ND', 'V1', 'VB', 'ZM', 'X0'], true)) {
            return null;
        }

        if (preg_match('/^[A-Z0-9]{2,5}$/', $clean) === 1) {
            return $clean;
        }

        return null;
    }

    /**
     * Mengurai angka dari format ribuan bertitik Indonesia (101.000.000 / 107.500.000 / 1.250,50),
     * berkoma internasional (101,000,000 / 1,250.50), maupun angka polos secara akurat.
     */
    public static function parseLocalizedNumberState(mixed $value, ?float $defaultWhenEmpty = null): mixed
    {
        if ($value === null) {
            return $defaultWhenEmpty;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $clean = trim((string) $value);
        $clean = (string) preg_replace('/^\s*(?:rp\.?|idr|usd|eur|\$)\s*/i', '', $clean);
        $clean = trim($clean);

        if ($clean === '' || in_array(strtoupper($clean), ['-', 'N/A', '#N/A', 'NULL', 'NONE'], true)) {
            return $defaultWhenEmpty;
        }

        // Hapus spasi pemisah ribuan (mis. "101 000 000")
        $compact = str_replace(' ', '', $clean);

        // Angka bulat murni (mis. "39000000", "-150")
        if (preg_match('/^-?\d+$/', $compact) === 1) {
            return (float) $compact;
        }

        $hasDot = str_contains($compact, '.');
        $hasComma = str_contains($compact, ',');

        // Mengandung titik DAN koma -> pemisah terakhir adalah pemisah desimal
        if ($hasDot && $hasComma) {
            $lastDot = strrpos($compact, '.');
            $lastComma = strrpos($compact, ',');

            if ($lastComma > $lastDot) {
                // Format Indonesia/Eropa: 107.500.000,50
                $normalized = str_replace(',', '.', str_replace('.', '', $compact));
            } else {
                // Format Internasional: 107,500,000.50
                $normalized = str_replace(',', '', $compact);
            }

            return is_numeric($normalized) ? (float) $normalized : $clean;
        }

        // Hanya mengandung titik
        if ($hasDot) {
            // Lebih dari 1 titik (mis. "101.000.000", "107.500.000") -> pasti pemisah ribuan Indonesia
            if (substr_count($compact, '.') > 1) {
                if (preg_match('/^-?\d{1,3}(?:\.\d{3})+$/', $compact) === 1) {
                    return (float) str_replace('.', '', $compact);
                }

                return $clean;
            }

            // 1 titik dengan pola ribuan 3 digit (mis. "500.000", "1.250", bukan "0.500" atau "1.0000")
            if (preg_match('/^-?[1-9]\d{0,2}\.\d{3}$/', $compact) === 1) {
                return (float) str_replace('.', '', $compact);
            }

            // Desimal titik biasa (mis. "12.5", "0.500", "1.0000")
            return is_numeric($compact) ? (float) $compact : $clean;
        }

        // Hanya mengandung koma
        if ($hasComma) {
            // Lebih dari 1 koma (mis. "101,000,000", "50,500,000") -> pasti pemisah ribuan internasional
            if (substr_count($compact, ',') > 1) {
                if (preg_match('/^-?\d{1,3}(?:,\d{3})+$/', $compact) === 1) {
                    return (float) str_replace(',', '', $compact);
                }

                return $clean;
            }

            // 1 koma dengan pola ribuan 3 digit (mis. "500,000", "15,000")
            if (preg_match('/^-?[1-9]\d{0,2},\d{3}$/', $compact) === 1) {
                return (float) str_replace(',', '', $compact);
            }

            // Desimal koma Indonesia (mis. "12,5", "0,500", "100,25")
            $normalized = str_replace(',', '.', $compact);

            return is_numeric($normalized) ? (float) $normalized : $clean;
        }

        return is_numeric($compact) ? (float) $compact : $clean;
    }

    /**
     * Mengurai angka bulat (mis. item_no) secara aman tanpa memotong atau merusak validasi bila bukan angka.
     */
    public static function parseIntegerState(mixed $value): mixed
    {
        $parsed = self::parseLocalizedNumberState($value);

        if (is_float($parsed) && floor($parsed) === $parsed) {
            return (int) $parsed;
        }

        return $parsed;
    }

    /**
     * Mengurai tanggal dari format dd.mm.yyyy (28.09.2026), dd/mm/yyyy (28/09/2026),
     * dd-mm-yyyy, yyyy-mm-dd, maupun nomor seri tanggal Excel menjadi Y-m-d.
     */
    public static function parseDateState(?string $date): ?string
    {
        $clean = trim((string) $date);

        if ($clean === '' || in_array(strtoupper($clean), ['-', 'N/A', '#N/A', 'NULL', 'NONE'], true)) {
            return null;
        }

        // Nomor seri tanggal Excel (mis. 46293)
        if (preg_match('/^\d{5}(?:\.\d+)?$/', $clean) === 1) {
            $serialDays = (int) $clean;
            if ($serialDays >= 35000 && $serialDays <= 65000) {
                return Carbon::create(1899, 12, 30)->addDays($serialDays)->format('Y-m-d');
            }
        }

        $formats = [
            'Y-m-d',
            'Y/m/d',
            'd.m.Y',
            'j.n.Y',
            'd/m/Y',
            'j/n/Y',
            'd-m-Y',
            'j-n-Y',
            'd.m.y',
            'd/m/y',
            'd-m-y',
        ];

        foreach ($formats as $format) {
            try {
                $parsed = Carbon::createFromFormat("!{$format}", $clean);
                $errors = Carbon::getLastErrors();
                $hasWarnings = is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0);
                if ($parsed !== false && ! $hasWarnings && $parsed->year >= 2000 && $parsed->year <= 2099) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable) {
                // Coba format berikutnya
            }
        }

        // Jika berpola tanggal numerik namun gagal di seluruh format ketat (mis. 31.02.2026),
        // jangan fallback ke Carbon::parse yang bisa menggeser tanggal tidak valid secara diam-diam.
        if (preg_match('/^\d{1,4}[.\/-]\d{1,2}[.\/-]\d{1,4}$/', $clean) === 1) {
            return $clean;
        }

        try {
            $parsed = Carbon::parse($clean);
            $errors = Carbon::getLastErrors();
            $hasWarnings = is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0);
            if (! $hasWarnings && $parsed->year >= 2000 && $parsed->year <= 2099) {
                return $parsed->format('Y-m-d');
            }
        } catch (\Throwable) {
            // Biarkan mengembalikan string asli agar aturan validasi 'date' melaporkan pesan error yang jelas
        }

        return $clean;
    }

    protected static function normalizeNullableString(?string $value): ?string
    {
        $clean = trim((string) $value);

        if ($clean === '' || in_array(strtoupper($clean), ['-', 'N/A', '#N/A', 'NULL', 'NONE'], true)) {
            return null;
        }

        return $clean;
    }

    protected static function isValidIsoDate(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import Purchase Order Terbit selesai. '.Number::format($import->successful_rows).' data berhasil diimpor.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' data gagal.';
        }

        return $body;
    }

    public function getJobMiddleware(): array
    {
        return [];
    }
}
