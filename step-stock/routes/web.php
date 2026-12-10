<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ManajemenUserController;
use App\Http\Controllers\HakAksesController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\JenisController;
use App\Http\Controllers\BarangMasukController;
use App\Http\Controllers\BarangKeluarController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanPermintaanController;
use App\Http\Controllers\LaporanStokController;
use App\Http\Controllers\LaporanBarangMasukController;
use App\Http\Controllers\LaporanBarangKeluarController;
use App\Http\Controllers\LaporanPermintaanDepartmentController;
use App\Http\Controllers\LaporanBudgetingController;
use App\Http\Controllers\MasterEventController;
use App\Http\Controllers\ScanLabelController;
use App\Http\Controllers\StoItemController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\DepartmentBudgetController;
use App\Http\Controllers\PbInController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\AccountSupplierController;
use App\Http\Controllers\SuratJalanController;
use App\Http\Controllers\BarangNGController;
use App\Http\Controllers\TokenController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\HistoryOrderController;
use App\Http\Controllers\ControlPbController;
use App\Http\Controllers\PenerimaanPbController;

Route::get('/', [AuthenticatedSessionController::class, 'create']);

// Token System Routes (untuk halaman login)
Route::post('/system/validate-token', [TokenController::class, 'validateToken']);


Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'sto.check'])
    ->name('dashboard');

// STO Blocked Page Route (tidak pakai middleware sto.check untuk hindari loop)
Route::get('/sto-blocked', function () {
    return view('sto.blocked');
})->middleware(['auth'])->name('sto.blocked');

Route::middleware(['auth', 'sto.check'])->group(function () {
    Route::get('/mobile-dashboard', [DashboardController::class, 'mobile'])->name('mobile.dashboard');
    Route::get('/spending-dashboard', [DashboardController::class, 'spending'])->name('dashboard-spending');
    Route::get('/procurement-dashboard', [DashboardController::class, 'procurement'])->name('dashboard-procurement');
    Route::get('/debug-expenses', [DashboardController::class, 'debugExpenses']);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');

    Route::get('/data-pengguna', [ManajemenUserController::class, 'index'])->name('data-pengguna.index');

    Route::get('/barang/print', [BarangController::class, 'printBarcode'])->name('barang.print');
    Route::get('/barang/export', [BarangController::class, 'export'])->name('barang.export');
    Route::get('/barang-division', [BarangController::class, 'indexForDivision'])->name('barang.division');
    Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');

    Route::get('/jenis-barang', [JenisController::class, 'index'])->name('jenis-barang.index');

    Route::get('/get-departments', [DepartmentController::class, 'getDepartments']);
    Route::get('/department', [DepartmentController::class, 'index'])->name('department.index');

    Route::get('/hak-akses', [HakAksesController::class, 'index'])->name('hak-akses.index');

    Route::get('/supplier', [SupplierController::class, 'index'])->name('supplier.index');

    Route::get('/budget-dept', [DepartmentBudgetController::class, 'index'])->name('budget-dept.index');

    Route::get('/barang/kode/{kode}', [BarangMasukController::class, 'getBarangByKode'])->name('barang.getByKode');

    Route::get('/barang/kode/{kode}', [BarangMasukController::class, 'getBarangByKode']);
    Route::get('/barang-masuk', [BarangMasukController::class, 'index'])->name('barang-masuk.index');
    Route::get('/barang-masuk/create', [BarangMasukController::class, 'create'])->name('barang-masuk.create');

    Route::get('/barang-ng', [BarangNGController::class, 'index'])->name('barang-ng.index');
    Route::get('/barang-ng/create', [BarangNGController::class, 'create'])->name('barang-ng.create');

    // Define specific routes BEFORE resource to ensure they take precedence
    Route::get('/orders/notification-counts', [OrderController::class, 'getNotificationCounts'])->name('orders.notification-counts');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
    Route::get('/orders/scan/{id}', [OrderController::class, 'scan'])->name('orders.scan');
    Route::get('/orders/{id}/print', [OrderController::class, 'print'])->name('orders.print');
    Route::get('/orders/{id}/manage-rejection', [OrderController::class, 'manageRejection'])->name('orders.manageRejection');
    Route::get('/orders/{id}/return', [OrderController::class, 'showReturn'])->name('orders.return');


    Route::get('/barang-keluar', [BarangKeluarController::class, 'index'])->name('barang-keluar.index');
    Route::get('/barang-keluar/create', [BarangKeluarController::class, 'create'])->name('barang-keluar.create');
    Route::get('/barang-keluar/{barangKeluar}/edit', [BarangKeluarController::class, 'edit'])->name('barang-keluar.edit');

    Route::get('/laporan-permintaan', [LaporanPermintaanController::class, 'index']);
    Route::get('/laporan-permintaan/print', [LaporanPermintaanController::class, 'printPermintaan']);

    Route::get('/laporan-stok/print-stok', [LaporanStokController::class, 'printStok']);
    Route::get('/laporan-stok/export-excel', [LaporanStokController::class, 'exportExcel'])->name('laporan-stok.export-excel');
    Route::resource('/laporan-stok', LaporanStokController::class);

    Route::get('/laporan-barang-masuk/print-barang-masuk', [LaporanBarangMasukController::class, 'printBarangMasuk']);
    Route::get('/laporan-barang-masuk/export-excel', [LaporanBarangMasukController::class, 'exportExcel']);
    Route::resource('/laporan-barang-masuk', LaporanBarangMasukController::class);

    Route::get('/laporan-barang-keluar/print-barang-keluar', [LaporanBarangKeluarController::class, 'printBarangKeluar']);
    Route::get('/laporan-barang-keluar/export-excel', [LaporanBarangKeluarController::class, 'exportExcel']);
    Route::resource('/laporan-barang-keluar', LaporanBarangKeluarController::class);

    Route::resource('/laporan-permintaan-department', LaporanPermintaanDepartmentController::class);

    Route::get('/laporan-budgeting', [LaporanBudgetingController::class, 'index']);
    Route::get('/laporan-budgeting/detail', [LaporanBudgetingController::class, 'detail'])->name('laporan-budgeting.detail');
    Route::get('/laporan-budgeting/export-excel', [LaporanBudgetingController::class, 'exportExcel']);

    // History Orders routes
    Route::get('/history-orders', [HistoryOrderController::class, 'index'])->name('history-orders.index');

    // History Stok routes
    Route::get('/history-stok', [\App\Http\Controllers\HistoryStokController::class, 'index'])->name('history-stok.index');
    Route::get('/history-stok/export', [\App\Http\Controllers\HistoryStokController::class, 'export'])->name('history-stok.export');

    // Control PB routes
    Route::get('/control-pb', [\App\Http\Controllers\ControlPbController::class, 'index'])->name('control-pb.index');
    Route::get('/control-pb/input-no-po', [\App\Http\Controllers\ControlPbController::class, 'inputNoPo'])->name('control-pb.input-no-po');
    Route::post('/control-pb/input-no-po', [\App\Http\Controllers\ControlPbController::class, 'storeInputNoPo'])->name('control-pb.store-input-no-po');
    Route::get('/control-pb/{id}/edit', [\App\Http\Controllers\ControlPbController::class, 'edit'])->name('control-pb.edit');
    Route::post('/control-pb/{id}/update', [\App\Http\Controllers\ControlPbController::class, 'update'])->name('control-pb.update');
    Route::post('/control-pb/{id}/force-close', [\App\Http\Controllers\ControlPbController::class, 'forceClose'])->name('control-pb.force-close');

    // History Control PB routes
    Route::get('/history-control-pb', [\App\Http\Controllers\ControlPbController::class, 'historyIndex'])->name('history-control-pb.index');

    // Penerimaan PB routes
    Route::get('/penerimaan-pb', [PenerimaanPbController::class, 'index'])->name('penerimaan-pb.index');
    Route::get('/penerimaan-pb/{id}/detail', [PenerimaanPbController::class, 'getDetail'])->name('penerimaan-pb.detail');

    // Activity Log routes
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    Route::get('/master-event', [MasterEventController::class, 'index'])->name('master-event.index');

    Route::get('/scan-label', [ScanLabelController::class, 'index'])->name('scan.label.index');

    Route::get('/sto-items/export', [StoItemController::class, 'export'])->name('sto-items.export');
    Route::get('/sto-items/export-summary', [StoItemController::class, 'exportSummary'])->name('sto-items.export-summary');
    Route::get('/sto-items', [StoItemController::class, 'index'])->name('sto-items.index');

    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
    Route::get('/permissions/{role}/edit', [PermissionController::class, 'edit'])->name('permissions.edit');

    Route::get('pb-in', [PbInController::class, 'index'])->name('pb-in.index');
    Route::get('pb-in/create', [PbInController::class, 'create'])->name('pb-in.create');
    Route::get('pb-in/{id}/edit', [PbInController::class, 'edit'])->name('pb-in.edit');
    Route::get('pb-in/{id}/export', [PbInController::class, 'exportExcel'])->name('pb-in.export');
    Route::get('pb-in/{id}/print', [PbInController::class, 'printPdf'])->name('pb-in.print');

    // Purchase Order routes
    Route::get('purchase-order', [PurchaseOrderController::class, 'index'])->name('purchase-order.index');
    Route::get('purchase-order/create', [PurchaseOrderController::class, 'create'])->name('purchase-order.create');
    Route::get('purchase-order/{id}/print', [PurchaseOrderController::class, 'print'])->name('purchase-order.print');

    // Supplier delivery routes
    Route::get('purchase-order/{id}/delivery-form', [PurchaseOrderController::class, 'showDeliveryForm'])->name('purchase-order.delivery-form');
    Route::get('purchase-order/{id}/delivery-note/{deliveryNumber}/print', [PurchaseOrderController::class, 'printDeliveryNote'])->name('purchase-order.delivery-note.print');
    Route::get('purchase-order/{id}/deliveries', [PurchaseOrderController::class, 'deliveries'])->name('purchase-order.deliveries');
    Route::get('/purchase-order/{id}/view-signed', [PurchaseOrderController::class, 'viewSigned'])->name('purchase-order.view-signed');
    Route::get('/purchase-order/{id}/print-signed', [PurchaseOrderController::class, 'printSigned'])->name('purchase-order.print-signed');
    Route::get('/delivery', [PurchaseOrderController::class, 'history'])->name('delivery.history');

    // Account Supplier Routes
    Route::get('/account-supplier', [AccountSupplierController::class, 'index'])->name('account-supplier.index');

    Route::get('/surat-jalan/{pbToSupplierId}/{tanggal}', [SuratJalanController::class, 'show'])->name('surat-jalan.show');
    Route::get('/surat-jalan/{pbToSupplierId}/{tanggal}/print', [SuratJalanController::class, 'print'])->name('surat-jalan.print');

    // Scan Surat Jalan (Scan SJ)
    Route::get('/scan-sj', [\App\Http\Controllers\ScanSJController::class, 'index'])->name('scan-sj.index');
    Route::get('/scan-sj/scan', [\App\Http\Controllers\ScanSJController::class, 'scanForm'])->name('scan-sj.scan-form');

    // Delivery history untuk supplier


});

require __DIR__ . '/auth.php';

// Warehouse monitor display - public access, no auth required
Route::get('/warehouse-monitor', [OrderController::class, 'warehouseMonitor'])->name('warehouse.monitor');