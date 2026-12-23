<?php

use App\Http\Controllers\Admin\BatchVerifikasiGrsUploadController;
use App\Http\Controllers\Admin\CashierTransmittalPrintController;
use App\Http\Controllers\Admin\ChunkedImportUploadController;
use App\Http\Controllers\Admin\CombinedGrsVerificationController;
use App\Http\Controllers\Admin\MaterialIssuePrintController;
use App\Http\Controllers\Admin\QCTransmittalPrintController;
use App\Http\Controllers\Admin\SparepartMirPrintController;
use App\Http\Controllers\Admin\TransmittalPrintController;
use App\Http\Controllers\Admin\UserImpersonationController;
use App\Http\Controllers\InternalChatAttachmentController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\QRCodeController;
use App\Http\Controllers\SparepartStockLabelController;
use App\Livewire\Frontend\DepartmentClarificationPortal;
use App\Livewire\Frontend\Home;
use App\Livewire\Frontend\PdNonstockList;
use App\Livewire\Frontend\PublicMaterialIssueForm;
use App\Livewire\Frontend\PublicSparepartMirForm;
use App\Livewire\Frontend\VendorPoTracking;
use App\Models\User;
use App\Services\PortalAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/lang/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

Route::get('/internal-chat/attachments/{message}', [InternalChatAttachmentController::class, 'show'])
    ->middleware(['web', 'auth'])
    ->name('internal-chat.attachments.show');

Route::get('/internal-chat/attachments/{message}/preview', [InternalChatAttachmentController::class, 'preview'])
    ->middleware(['web', 'auth'])
    ->name('internal-chat.attachments.preview');

Route::get('/internal-chat/e2ee/my-key', [InternalChatAttachmentController::class, 'myKey'])
    ->middleware(['web', 'auth'])
    ->name('internal-chat.e2ee.my-key');

Route::post('/internal-chat/typing', [InternalChatAttachmentController::class, 'typing'])
    ->middleware(['web', 'auth'])
    ->name('internal-chat.typing');

Route::get('/', Home::class)->name('home');

Route::get('/pengambilan-barang/mir', PublicMaterialIssueForm::class)->name('frontend.mir.create');
Route::get('/pengambilan-barang/mir-sparepart', PublicSparepartMirForm::class)->name('frontend.mir-sparepart.create');
Route::get('/pergudangan-sparepart/sparepart-issues/{sparepartIssue}/print', [SparepartMirPrintController::class, 'print'])
    ->middleware(['web', 'auth'])
    ->name('filament.warehouse_sparepart.issues.print');
Route::get('/list-material', PdNonstockList::class)->name('frontend.list-material');
Route::get('/lacak-po-vendor', VendorPoTracking::class)->name('frontend.vendor.tracking');
Route::get('/layanan-perencanaan/klarifikasi', DepartmentClarificationPortal::class)
    ->middleware(['web', 'auth'])
    ->name('frontend.planning.clarifications');

Route::get('/receiving/material-issues/print-bulk', [MaterialIssuePrintController::class, 'printBulk'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.material-issues.print_bulk');

Route::get('/receiving/material-issues/{materialIssue:mir_number}/print', [MaterialIssuePrintController::class, 'print'])
    ->where('materialIssue', '.*')
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.material-issues.print');

Route::get('/receiving/warehouse-transmittals/{transmittal:transmittal_no}/print', [TransmittalPrintController::class, 'print'])
    ->where('transmittal', '.*')
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.warehouse-transmittals.print');

Route::get('/receiving/transmittals/{transmittal:transmittal_no}/print-qc', [QCTransmittalPrintController::class, 'print'])
    ->where('transmittal', '.*')
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.transmittals.print_qc');

Route::get('/receiving/warehouse-transmittals/print-bulk', [TransmittalPrintController::class, 'printBulk'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.warehouse-transmittals.print_bulk');

Route::get('/receiving/print-bulk-do-qr', [QRCodeController::class, 'bulkPrint'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.delivery-order-receipts.bulk_print_qr');

Route::get('/receiving/delivery-order-receipts/{deliveryOrderReceipt:document_code}/print-qr', [QRCodeController::class, 'print'])
    ->where('deliveryOrderReceipt', '.*')
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.delivery-order-receipts.print_qr');

Route::get('/pergudangan-sparepart/sparepart-stocks/print-labels-bulk', [SparepartStockLabelController::class, 'bulkPrint'])
    ->middleware(['web', 'auth'])
    ->name('filament.sparepart-warehouse.resources.sparepart-stocks.bulk_print_label');

Route::get('/pergudangan-sparepart/sparepart-stocks/{sparepartStock}/print-label', [SparepartStockLabelController::class, 'print'])
    ->middleware(['web', 'auth'])
    ->name('filament.sparepart-warehouse.resources.sparepart-stocks.print_label');

Route::get('/pergudangan-sparepart/sparepart-receipts/print-labels-bulk', [SparepartStockLabelController::class, 'bulkPrintReceipts'])
    ->middleware(['web', 'auth'])
    ->name('filament.sparepart-warehouse.resources.sparepart-receipts.bulk_print_label');

Route::get('/pergudangan-sparepart/sparepart-receipts/{sparepartReceipt}/print-label', [SparepartStockLabelController::class, 'printReceipt'])
    ->middleware(['web', 'auth'])
    ->name('filament.sparepart-warehouse.resources.sparepart-receipts.print_label');

Route::get('/pergudangan-sparepart/transmittal-items/print-labels-bulk', [SparepartStockLabelController::class, 'bulkPrintTransmittalItems'])
    ->middleware(['web', 'auth'])
    ->name('filament.sparepart-warehouse.resources.transmittal-items.bulk_print_label');

Route::get('/pergudangan-sparepart/transmittal-items/{warehouseTransmittalItem}/print-label', [SparepartStockLabelController::class, 'printTransmittalItem'])
    ->middleware(['web', 'auth'])
    ->name('filament.sparepart-warehouse.resources.transmittal-items.print_label');

Route::get('/receiving/invoicing-receipts/print-cashier-transmittal', [CashierTransmittalPrintController::class, 'print'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.invoicing-receipts.print_cashier_transmittal');

Route::get('/receiving/cashier-transmittals/{cashierTransmittal:transmittal_no}/print', [CashierTransmittalPrintController::class, 'printTransmittal'])
    ->where('cashierTransmittal', '.*')
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.cashier-transmittals.print');

Route::post('/receiving/invoicing-receipts/import-chunks', [ChunkedImportUploadController::class, 'store'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.invoicing-receipts.import_chunks');

Route::post('/receiving/invoicing-receipts/upload-verifikasi-grs-ocr', [BatchVerifikasiGrsUploadController::class, 'uploadAndVerify'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.invoicing-receipts.upload_verifikasi_grs_ocr');

Route::post('/receiving/grs-rdtv/combined-upload/inspect', [CombinedGrsVerificationController::class, 'inspect'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.grs-rdtv.combined_upload.inspect');

Route::post('/receiving/grs-rdtv/combined-upload/precheck', [CombinedGrsVerificationController::class, 'precheck'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.grs-rdtv.combined_upload.precheck');

Route::post('/receiving/grs-rdtv/combined-upload/commit', [CombinedGrsVerificationController::class, 'commit'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.grs-rdtv.combined_upload.commit');

Route::post('/receiving/grs-rdtv/combined-upload/resend-email', [CombinedGrsVerificationController::class, 'resendEmail'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.grs-rdtv.combined_upload.resend_email');

Route::delete('/receiving/invoicing-receipts/import-chunks', [ChunkedImportUploadController::class, 'destroy'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.resources.invoicing-receipts.import_chunks.destroy');

Route::post('/receiving/impersonate/leave', [UserImpersonationController::class, 'leave'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.impersonate.leave');

Route::post('/receiving/impersonate/{user}', [UserImpersonationController::class, 'start'])
    ->middleware(['web', 'auth'])
    ->name('filament.admin.impersonate.start');

// Pintu Login Tunggal Departemen PP&P (/portal/login) + Kompatibilitas URL Login Lama
Route::get('/login', fn () => redirect()->to('/portal/login'))->name('login');
Route::get('/portal', function () {
    $user = Auth::user();
    if ($user instanceof User) {
        return redirect()->to(app(PortalAccessService::class)->resolvePostLoginUrl($user));
    }

    return redirect()->to('/portal/login');
})->name('portal.entry');

Route::get('/receiving/login', fn () => redirect()->to('/portal/login'))->name('legacy.receiving.login');
Route::get('/perencanaan-non-sp/login', fn () => redirect()->to('/portal/login'))->name('legacy.planning.login');
Route::get('/pergudangan-sparepart/login', fn () => redirect()->to('/portal/login'))->name('legacy.warehouse_sparepart.login');
Route::get('/admin/login', fn () => redirect()->to('/portal/login'))->name('legacy.admin.login');

// Jaring Pengaman Kompatibilitas URL & Kode QR Lama (/admin -> /receiving)
Route::get('/admin', function (Request $request) {
    $qs = $request->getQueryString();

    return redirect()->to('/receiving'.($qs !== null && $qs !== '' ? '?'.$qs : ''));
})->name('legacy.admin.root');

Route::get('/admin/{any}', function (Request $request, string $any) {
    $qs = $request->getQueryString();

    return redirect()->to('/receiving/'.ltrim($any, '/').($qs !== null && $qs !== '' ? '?'.$qs : ''));
})->where('any', '.*')->name('legacy.admin.redirect');
