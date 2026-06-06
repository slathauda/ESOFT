<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CashRegistryController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerTypeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GrnController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReturnController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Settings\BarcodeSettingController;
use App\Http\Controllers\Settings\InvoiceSettingController;
use App\Http\Controllers\Settings\OpeningBalanceImportController;
use App\Http\Controllers\Settings\PosSettingController;
use App\Http\Controllers\Settings\PrinterSettingController;
use App\Http\Controllers\Settings\ProductImportController;
use App\Http\Controllers\Settings\UserController as SettingsUserController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SubCategoryController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierPaymentController;
use Illuminate\Support\Facades\Route;

// ─── Guest routes ───────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// ─── Authenticated routes ────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {

    // Dashboard and stock: all authenticated users
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');

    // Cash registry routes: all authenticated users
    Route::get('/cash-registry', [CashRegistryController::class, 'index'])->name('cash-registry.index');
    Route::get('/cash-registry/open', [CashRegistryController::class, 'create'])->name('cash-registry.create');
    Route::post('/cash-registry', [CashRegistryController::class, 'store'])->name('cash-registry.store');
    Route::get('/cash-registry/{registry}/close', [CashRegistryController::class, 'close'])->name('cash-registry.close');
    Route::put('/cash-registry/{registry}', [CashRegistryController::class, 'update'])->name('cash-registry.update');
    Route::get('/cash-registry/{registry}', [CashRegistryController::class, 'show'])->name('cash-registry.show');

    // Invoice routes: all roles (cashier scoped by controller logic)
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/create', [InvoiceController::class, 'create'])->name('invoices.create')->middleware('cash-registry');
    Route::get('invoices/pos', [InvoiceController::class, 'pos'])->name('invoices.pos')->middleware('cash-registry');
    Route::post('invoices', [InvoiceController::class, 'store'])->name('invoices.store')->middleware('cash-registry');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('invoices/{invoice}/print-preview', [InvoiceController::class, 'printInvoicePreview'])->name('invoices.print.preview');
    Route::post('invoices/{invoice}/pay', [InvoiceController::class, 'pay'])->name('invoices.pay')->middleware('cash-registry');

    // Cancel: admin+ only
    Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])
        ->name('invoices.cancel')
        ->middleware('role:super_admin,admin');

    // AJAX endpoints for invoice creation
    Route::get('api/products/search', [InvoiceController::class, 'searchProducts'])->name('api.products.search');
    Route::get('api/products/{product}/batches', [InvoiceController::class, 'getProductBatches'])->name('api.products.batches');

    // AJAX customer search (available to all authenticated users incl. cashiers for POS)
    Route::get('api/customers/search', [CustomerController::class, 'search'])->name('api.customers.search');

    // AJAX: lookup a paid invoice by number for return processing
    Route::get('api/invoices/lookup-for-return', [InvoiceController::class, 'lookupForReturn'])->name('api.invoices.lookup-for-return');
    Route::get('api/invoices/search-for-return', [InvoiceController::class, 'searchInvoicesForReturn'])->name('api.invoices.search-for-return');

    // AJAX: POS recall last bill & all bills list
    Route::get('api/invoices/last', [InvoiceController::class, 'getLastInvoice'])->name('api.invoices.last');
    Route::get('api/invoices/pos-list', [InvoiceController::class, 'getPosInvoices'])->name('api.invoices.pos-list');

    // Returns management page
    Route::get('returns', [ProductReturnController::class, 'index'])->name('returns.index');

    // Profile: all authenticated users
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ─── Admin + Super Admin only ────────────────────────────────────────────
    Route::middleware('role:super_admin,admin')->group(function () {
        Route::resource('suppliers', SupplierController::class);
        Route::resource('customers', CustomerController::class)->except(['show']);
        Route::resource('customer-types', CustomerTypeController::class)->except(['show']);
        Route::resource('products', ProductController::class);
        Route::resource('grns', GrnController::class);
        Route::resource('categories', CategoryController::class);
        Route::resource('brands', BrandController::class);
        Route::resource('categories.subcategories', SubCategoryController::class)->except(['show']);

        Route::resource('banks', BankController::class)->except(['show']);
        Route::resource('supplier-payments', SupplierPaymentController::class)
            ->only(['index', 'create', 'store', 'destroy']);

        Route::resource('expense-categories', ExpenseCategoryController::class)->except(['show']);
        Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'destroy']);

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/profit-loss', [ReportController::class, 'profitLoss'])->name('reports.profit-loss');
        Route::get('/reports/cash-registry', [ReportController::class, 'cashRegistry'])->name('reports.cash-registry');
        Route::get('/reports/returns', [ReportController::class, 'returns'])->name('reports.returns');
        Route::get('/reports/reorder-level', [ReportController::class, 'reorderLevel'])->name('reports.reorder-level');
        Route::get('/reports/reorder-level/pdf', [ReportController::class, 'reorderLevelPdf'])->name('reports.reorder-level.pdf');

        // Invoice PDF print
        Route::get('invoices/{invoice}/print', [InvoiceController::class, 'printInvoice'])->name('invoices.print');
    });

    // ─── Super Admin only ────────────────────────────────────────────────────
    Route::middleware('role:super_admin')->prefix('settings')->name('settings.')->group(function () {
        Route::resource('users', SettingsUserController::class)->except(['show']);

        // Barcode settings
        Route::get('barcode', [BarcodeSettingController::class, 'index'])->name('barcode.index');
        Route::put('barcode', [BarcodeSettingController::class, 'update'])->name('barcode.update');

        // Printer settings
        Route::get('printer', [PrinterSettingController::class, 'index'])->name('printer.index');
        Route::put('printer', [PrinterSettingController::class, 'update'])->name('printer.update');

        // Invoice settings
        Route::get('invoice', [InvoiceSettingController::class, 'index'])->name('invoice.index');
        Route::put('invoice', [InvoiceSettingController::class, 'update'])->name('invoice.update');
        Route::post('invoice/logo', [InvoiceSettingController::class, 'uploadLogo'])->name('invoice.logo.upload');
        Route::delete('invoice/logo', [InvoiceSettingController::class, 'deleteLogo'])->name('invoice.logo.delete');

        // POS settings
        Route::get('pos', [PosSettingController::class, 'index'])->name('pos.index');
        Route::put('pos', [PosSettingController::class, 'update'])->name('pos.update');

        // Product Data Import
        Route::get('products/import', [ProductImportController::class, 'index'])->name('products.import');
        Route::get('products/import/template', [ProductImportController::class, 'template'])->name('products.import.template');
        Route::post('products/import', [ProductImportController::class, 'store'])->name('products.import.store');
        Route::get('products/import/progress/{jobId}', [ProductImportController::class, 'progress'])->name('products.import.progress');

        // Opening Balance Import
        Route::get('opening-balance/import', [OpeningBalanceImportController::class, 'index'])->name('opening-balance.import');
        Route::get('opening-balance/import/template', [OpeningBalanceImportController::class, 'template'])->name('opening-balance.import.template');
        Route::post('opening-balance/import', [OpeningBalanceImportController::class, 'store'])->name('opening-balance.import.store');
        Route::get('opening-balance/import/progress/{jobId}', [OpeningBalanceImportController::class, 'progress'])->name('opening-balance.import.progress');
    });
});
