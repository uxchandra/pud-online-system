<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestRegistrationController;
use App\Http\Controllers\SecurityController;

use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

Route::get('/guest-list', [DashboardController::class , 'index'])->name('guest-list');
Route::get('/api/dashboard-data', [DashboardController::class , 'getData'])->name('dashboard.data');
Route::post('/guest/store', [GuestRegistrationController::class , 'store'])->name('guest.store');

Route::get('/dashboard', function () {
    $roleName = auth()->user()->role->name;

    if ($roleName === 'admin') {
        return redirect()->route('admin.dashboard');
    } elseif ($roleName === 'security') {
        return redirect()->route('security.index');
    } elseif ($roleName === 'supplier') {
        return redirect()->route('po-release.index');
    } elseif ($roleName === 'reception') {
        return redirect()->route('reception.index');
    }

    // Role custom: buka Dashboard bila punya menunya, kalau tidak menu admin pertama yang dimiliki
    $role = auth()->user()->role;
    if ($role->hasMenuAccess('admin_dashboard')) {
        return redirect()->route('admin.dashboard');
    }

    $menuPertama = $role->menus()->where('key', 'like', 'admin_%')->whereNotNull('route_name')->get()
        ->first(fn ($menu) => Route::has($menu->route_name));
    if ($menuPertama) {
        return redirect()->route($menuPertama->route_name);
    }

    // Tidak ada menu yang di-assign sama sekali
    return redirect()->route('profile.edit')->with('info', 'Role Anda belum memiliki halaman utama. Hubungi administrator.');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class , 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class , 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class , 'destroy'])->name('profile.destroy');
});

// Supplier Routes
Route::middleware(['auth', 'role:supplier'])->group(function () {
    // Harus sebelum resource supaya tidak tertangkap tickets/{ticket}
    Route::get('tickets/import-template', [TicketController::class , 'importTemplate'])->name('tickets.import-template');
    Route::post('tickets/import-excel', [TicketController::class , 'importExcel'])->name('tickets.import-excel');
    Route::resource('tickets', TicketController::class);
    Route::get('tickets/{ticket}/print', [TicketController::class , 'print'])->name('tickets.print');
    Route::get('tickets/{ticket}/download', [TicketController::class , 'download'])->name('tickets.download');

    // PO Release Routes
    Route::get('po-release', [TicketController::class , 'poRelease'])->name('po-release.index');
    Route::get('po-release/{purchaseOrder}', [TicketController::class , 'poReleaseShow'])->name('po-release.show');
    Route::get('po-release/{purchaseOrder}/signed', [TicketController::class , 'poReleaseSigned'])->name('po-release.signed');

    // Surat jalan (delivery) untuk PO warehouse
    Route::prefix('deliveries')->name('deliveries.')->controller(App\Http\Controllers\DeliveryController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create/{po}', 'create')->name('create');
        Route::post('/create/{po}', 'store')->name('store');
    });
    // Surat jalan untuk PO General (dikonfirmasi department penerima di menu Penerimaan Barang)
    Route::prefix('deliveries/general')->name('deliveries.general.')->controller(App\Http\Controllers\GeneralDeliveryController::class)->group(function () {
        Route::get('/create/{po}', 'create')->name('create');
        Route::post('/create/{po}', 'store')->name('store');
        Route::get('/{generalDelivery}', 'show')->name('show');
        Route::get('/{generalDelivery}/print', 'print')->name('print');
        Route::post('/{generalDelivery}/cancel', 'cancel')->name('cancel');
    });
    Route::prefix('deliveries')->name('deliveries.')->controller(App\Http\Controllers\DeliveryController::class)->group(function () {
        Route::get('/{delivery}', 'show')->name('show');
        Route::get('/{delivery}/print', 'print')->name('print');
        Route::post('/{delivery}/cancel', 'cancel')->name('cancel');
    });

    Route::prefix('invoices')->name('invoices.')->controller(App\Http\Controllers\InvoiceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{invoice}/edit', 'edit')->name('edit');
        Route::put('/{invoice}', 'update')->name('update');
        Route::get('/{invoice}/payment-proof', 'paymentProof')->name('payment-proof');
    });
});


// Admin Routes
Route::middleware(['auth', 'admin.or.menu'])->prefix('admin')->name('admin.')->group(function () {
    // Setiap halaman dijaga per menu (middleware menu:<key>, admin selalu lolos); aksi di dalam menu dijaga izin (can:<permission>)
    Route::get('/dashboard', [AdminDashboardController::class , 'index'])->name('dashboard')->middleware('menu:admin_dashboard');
    Route::middleware('menu:admin_permintaan_warehouse')->group(function () {
        Route::get('/permintaan-barang/warehouse', [App\Http\Controllers\Admin\PermintaanBarangController::class, 'warehouse'])->name('permintaan-barang.warehouse');
        Route::get('/permintaan-barang/warehouse/{pb}', [App\Http\Controllers\Admin\PermintaanBarangController::class, 'warehouseShow'])->name('permintaan-barang.warehouse.show');
    });
    Route::prefix('permintaan-barang/general')->name('permintaan-barang.general')->controller(App\Http\Controllers\Admin\PermintaanBarangController::class)->group(function () {
        Route::middleware('menu:admin_permintaan_general')->group(function () {
            Route::get('/', 'general');
            Route::get('/create', 'generalCreate')->name('.create');
            Route::get('/{pb}/edit', 'generalEdit')->name('.edit');
        });
        // Tanpa cek menu: approver dari role lain membuka PB lewat tautan; hak lihat dicek PbGeneral::bisaDilihat
        Route::get('/{pb}', 'generalShow')->name('.show');
    });
    Route::view('/kategori', 'admin.kategori')->name('kategori.index')->middleware('menu:admin_kategori');
    Route::view('/barang', 'admin.barang')->name('barang.index')->middleware('menu:admin_barang');
    Route::view('/approval-flows', 'admin.approval-flows')->name('approval-flows.index')->middleware('menu:admin_approval_flows');
    Route::prefix('po-warehouse')->name('po-warehouse.')->middleware('menu:admin_po_warehouse')->controller(App\Http\Controllers\Admin\PoWarehouseController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/select', 'select')->name('select');
        Route::get('/create', 'create')->name('create');
        Route::get('/{po}/print', 'print')->name('print');
        Route::get('/{po}/signed', 'signed')->name('signed');
    });
    Route::prefix('delivery')->name('delivery.')->controller(App\Http\Controllers\Admin\DeliveryController::class)->group(function () {
        Route::get('/outstanding', 'outstanding')->name('outstanding')->middleware('menu:admin_delivery_outstanding');
        Route::get('/surat-jalan', 'index')->name('index')->middleware('menu:admin_delivery_list');
        Route::get('/surat-jalan/{delivery}/print', 'print')->name('print')->middleware('menu:admin_delivery_list,admin_delivery_outstanding');
        Route::get('/surat-jalan/general/{generalDelivery}/print', 'printGeneral')->name('general.print')->middleware('menu:admin_delivery_list');
        Route::get('/surat-jalan/general/{generalDelivery}/foto', 'fotoGeneral')->name('general.foto')->middleware('menu:admin_delivery_list');
    });
    // Penerimaan barang PO General oleh department (konfirmasi: izin penerimaan.confirm, dicek di komponen)
    Route::prefix('penerimaan-barang')->name('penerimaan.')->middleware('menu:admin_penerimaan')->controller(App\Http\Controllers\Admin\PenerimaanBarangController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{generalDelivery}/foto', 'foto')->name('foto');
        Route::get('/{generalDelivery}/print', 'print')->name('print');
    });
    Route::prefix('invoices')->name('invoices.')->middleware('menu:admin_invoices')->controller(App\Http\Controllers\Admin\InvoiceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/payment-template', 'paymentTemplate')->name('payment-template');
        // Menu lama (Verifikasi & Pembayaran) digabung ke menu Invoice
        Route::redirect('/verification', '/admin/invoices')->name('verification');
        Route::redirect('/payment', '/admin/invoices')->name('payment');
        Route::get('/{invoice}/payment-proof', 'paymentProof')->name('payment-proof');
    });
    Route::middleware('menu:admin_tickets')->group(function () {
        Route::get('/tickets', [AdminDashboardController::class , 'tickets'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [AdminDashboardController::class , 'show'])->name('tickets.show');
        Route::get('/admin/dashboard/export', [AdminDashboardController::class , 'export'])->name('dashboard.export');
    });
    Route::middleware('menu:admin_laporan')->group(function () {
        Route::get('/laporan', [App\Http\Controllers\Admin\LaporanController::class , 'index'])->name('laporan.index');
        Route::get('/laporan/export', [App\Http\Controllers\Admin\LaporanController::class , 'export'])->name('laporan.export');
        Route::get('/laporan/file/{invoice}/{type}', [App\Http\Controllers\Admin\LaporanController::class , 'file'])
            ->where('type', 'invoice|faktur')->name('laporan.file');
    });
    Route::middleware('menu:admin_laporan_department')->group(function () {
        Route::view('/laporan/department', 'admin.laporan.department')->name('laporan.department');
        Route::get('/laporan/department/export', [App\Http\Controllers\Admin\LaporanDepartmentController::class, 'export'])->name('laporan.department.export');
    });
    Route::middleware('menu:admin_po_list')->group(function () {
        Route::get('/purchase-orders', [PurchaseOrderController::class , 'index'])->name('purchase-orders.index');
        // Simpan / edit / close / hapus PO lewat komponen Livewire (PurchaseOrderCreate & PurchaseOrderList)
        Route::get('/purchase-orders/create', [PurchaseOrderController::class , 'create'])->name('purchase-orders.create')->middleware('can:po.create');
        Route::get('/purchase-orders/{purchaseOrder}',[PurchaseOrderController::class , 'show'])->name('purchase-orders.show');
    });

    // Guest Registration Management
    Route::middleware('menu:admin_guests')->group(function () {
        Route::get('/guests', [App\Http\Controllers\Admin\GuestRegistrationController::class , 'index'])->name('guests.index');
        // Simpan & hapus tamu lewat komponen Livewire (GuestEdit & GuestList)
        Route::get('/guests/{guestRegistration}/edit', [App\Http\Controllers\Admin\GuestRegistrationController::class , 'edit'])->name('guests.edit');
    });

    // User Management
    // Tambah / edit / hapus user lewat komponen Livewire App\Livewire\Admin\UserList
    Route::get('users', [App\Http\Controllers\Admin\UsersController::class, 'index'])->name('users.index')->middleware('menu:admin_users');
    // Karyawan, Departments & Roles: simpan/hapus lewat komponen Livewire (App\Livewire\Admin\*List & *Form)
    Route::resource('karyawan', App\Http\Controllers\Admin\KaryawanController::class)->only(['index', 'create', 'edit'])->middleware('menu:admin_karyawan');
    Route::resource('departments', App\Http\Controllers\Admin\DepartmentsController::class)->only(['index', 'create', 'edit'])->middleware('menu:admin_departments');
    Route::middleware('menu:admin_roles')->group(function () {
        Route::resource('roles', App\Http\Controllers\Admin\RolesController::class)->only(['index', 'create', 'edit']);
        // Menu & izin aksi per role
        Route::get('/roles/{role}/permissions', [App\Http\Controllers\Admin\MenuPermissionController::class, 'index'])->name('roles.permissions');
    });
    // Supplier & kategori supplier: semua aksi lewat komponen Livewire App\Livewire\Admin\SupplierList
    Route::get('companies', [App\Http\Controllers\Admin\CompanyController::class, 'index'])->name('companies.index')->middleware('menu:admin_companies');
});

// Security Routes
Route::middleware(['auth', 'role:security'])->prefix('security')->name('security.')->group(function () {
    Route::get('/', [SecurityController::class , 'index'])->name('index');
    Route::get('/api/data', [SecurityController::class , 'getData'])->name('data');
    Route::post('/tap-in/{id}', [SecurityController::class , 'tapIn'])->name('tap-in');
    Route::post('/tap-out/{id}', [SecurityController::class , 'tapOut'])->name('tap-out');
    Route::post('/tap-in-invoice/{id}', [SecurityController::class , 'tapInInvoice'])->name('tap-in-invoice');
    Route::post('/tap-out-invoice/{id}', [SecurityController::class , 'tapOutInvoice'])->name('tap-out-invoice');
});

// Reception Routes (PUBLIC - Tanpa Auth untuk Lobby PC)
Route::prefix('reception')->name('reception.')->group(function () {
    // Public routes (tidak perlu login)
    Route::get('/', [ReceptionController::class , 'index'])->name('index');
    Route::post('/scan', [ReceptionController::class , 'scan'])->name('scan');
    Route::get('/confirm/{ticket}', [ReceptionController::class , 'confirm'])->name('confirm');
    Route::post('/receive/{ticket}', [ReceptionController::class , 'receive'])->name('receive');
    Route::get('/receipt/{ticket}', [ReceptionController::class , 'receipt'])->name('receipt');
    Route::get('/receipt/{ticket}/print', [ReceptionController::class , 'printReceipt'])->name('print-receipt');
    Route::get('/already-received/{ticket}', [ReceptionController::class , 'alreadyReceived'])->name('already-received');
});

require __DIR__ . '/auth.php';