<?php

use App\Modules\Accounting\Controllers\AccountingController;
use App\Modules\AuditLog\Controllers\AuditController;
use App\Modules\Business\Controllers\DashboardController;
use App\Modules\Business\Controllers\MasterBusinessController;
use App\Modules\HR\Controllers\HrController;
use App\Modules\Inventory\Controllers\InventoryController;
use App\Modules\Prescription\Controllers\PrescriptionController;
use App\Modules\Product\Controllers\ProductController;
use App\Modules\Purchasing\Controllers\DefectaController;
use App\Modules\Purchasing\Controllers\InvoiceController;
use App\Modules\Purchasing\Controllers\InvoiceScanController;
use App\Modules\Purchasing\Controllers\OrderController;
use App\Modules\Purchasing\Controllers\PayableController;
use App\Modules\Purchasing\Controllers\ReturnController as PurchasingReturnController;
use App\Modules\Reporting\Controllers\ReportingController;
use App\Modules\Sales\Controllers\PharmacyCareController;
use App\Modules\Sales\Controllers\SalesController;
use App\Modules\User\Controllers\AuthController;
use App\Modules\User\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Redirect root
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Authentication routes
Route::get('/credentials-pdf', [AuthController::class, 'credentialsPdf'])->name('credentials.pdf');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::view('/panduan', 'modules.guide.index')->name('guide.index');
    Route::get('/dashboard/charts', [DashboardController::class, 'charts'])->middleware('perm:dashboard.charts')->name('dashboard.charts');
    Route::post('/switch-branch', [AuthController::class, 'switchBranch'])->name('switch.branch');
    Route::post('/settings/menu-mode', [UserController::class, 'switchMenuMode'])->name('settings.menu_mode');

    // 1. Master Produk
    Route::get('/products', [ProductController::class, 'index'])->middleware('perm:products.view')->name('products.index');
    Route::get('/products/min-max', [ProductController::class, 'minMax'])->middleware('perm:products.view')->name('products.min_max');
    Route::post('/products/{product}/min-max', [ProductController::class, 'updateMinMax'])->middleware('perm:products.manage')->name('products.min_max.update');
    Route::get('/products/pricing', [ProductController::class, 'pricing'])->middleware('perm:products.view')->name('products.pricing');
    Route::post('/products/{product}/pricing', [ProductController::class, 'updatePricing'])->middleware('perm:products.manage')->name('products.pricing.update');
    Route::get('/products/hpp-correction', [ProductController::class, 'hppCorrection'])->middleware('perm:products.manage')->name('products.hpp_correction');
    Route::post('/products/hpp-correction', [ProductController::class, 'storeHppCorrection'])->middleware('perm:products.manage')->name('products.hpp_correction.store');
    Route::get('/products/hpp-history', [ProductController::class, 'hppHistory'])->middleware('perm:products.view')->name('products.hpp_history');
    Route::get('/products/consignment', [ProductController::class, 'consignment'])->middleware('perm:products.view')->name('products.consignment');
    Route::post('/products/consignment', [ProductController::class, 'toggleConsignment'])->middleware('perm:products.manage')->name('products.consignment.toggle');
    Route::get('/products/units', [ProductController::class, 'units'])->middleware('perm:products.view')->name('products.units');
    Route::post('/products/units', [ProductController::class, 'storeUnit'])->middleware('perm:products.manage')->name('products.units.store');
    Route::get('/products/margin-categories', [ProductController::class, 'marginCategories'])->middleware('perm:products.view')->name('products.margin_categories');
    Route::post('/products/margin-categories', [ProductController::class, 'storeMarginCategory'])->middleware('perm:products.manage')->name('products.margin_categories.store');
    Route::put('/products/margin-categories/{marginCategory}', [ProductController::class, 'updateMarginCategory'])->middleware('perm:products.manage')->name('products.margin_categories.update');
    Route::delete('/products/margin-categories/{marginCategory}', [ProductController::class, 'destroyMarginCategory'])->middleware('perm:products.manage')->name('products.margin_categories.destroy');
    Route::get('/products/categories', [ProductController::class, 'categories'])->middleware('perm:products.view')->name('products.categories');
    Route::post('/products/categories', [ProductController::class, 'storeCategory'])->middleware('perm:products.manage')->name('products.categories.store');
    Route::put('/products/categories/{productCategory}', [ProductController::class, 'updateCategory'])->middleware('perm:products.manage')->name('products.categories.update');
    Route::delete('/products/categories/{productCategory}', [ProductController::class, 'destroyCategory'])->middleware('perm:products.manage')->name('products.categories.destroy');
    Route::get('/products/classes', [ProductController::class, 'classes'])->middleware('perm:products.view')->name('products.classes');
    Route::post('/products/classes', [ProductController::class, 'storeClass'])->middleware('perm:products.manage')->name('products.classes.store');
    Route::put('/products/classes/{productClass}', [ProductController::class, 'updateClass'])->middleware('perm:products.manage')->name('products.classes.update');
    Route::delete('/products/classes/{productClass}', [ProductController::class, 'destroyClass'])->middleware('perm:products.manage')->name('products.classes.destroy');
    Route::get('/products/create', [ProductController::class, 'create'])->middleware('perm:products.manage')->name('products.create');
    Route::get('/products/import', [ProductController::class, 'importForm'])->middleware('perm:products.manage')->name('products.import');
    Route::get('/products/import/template', [ProductController::class, 'downloadImportTemplate'])->middleware('perm:products.manage')->name('products.import.template');
    Route::post('/products/import', [ProductController::class, 'importProcess'])->middleware('perm:products.manage')->name('products.import.process');
    Route::get('/products/export', [ProductController::class, 'exportCsv'])->middleware('perm:products.view')->middleware('throttle:10,1')->name('products.export');
    Route::post('/products', [ProductController::class, 'store'])->middleware('perm:products.manage')->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->middleware('perm:products.manage')->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->middleware('perm:products.manage')->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->middleware('perm:products.delete')->name('products.destroy');

    // 2. Inventory & FEFO
    Route::get('/inventory/price-check', [InventoryController::class, 'priceCheck'])->middleware('perm:inventory.price_check')->name('inventory.price_check');
    Route::middleware('perm:inventory.stock')->group(function () {
        Route::get('/inventory/batches', [InventoryController::class, 'batches'])->name('inventory.batches');
        Route::get('/inventory/opening-stock', [InventoryController::class, 'openingStock'])->name('inventory.opening_stock');
        Route::get('/inventory/opening-stock/template', [InventoryController::class, 'downloadOpeningStockTemplate'])->name('inventory.opening_stock.template');
        Route::post('/inventory/opening-stock', [InventoryController::class, 'storeOpeningStock'])->name('inventory.opening_stock.store');
        Route::post('/inventory/opening-stock/import', [InventoryController::class, 'importOpeningStock'])->name('inventory.opening_stock.import');
        Route::get('/inventory/stock-card', [InventoryController::class, 'stockCard'])->name('inventory.stock_card');
        Route::get('/inventory/opname', [InventoryController::class, 'opname'])->name('inventory.opname');
        Route::get('/inventory/opname/create', [InventoryController::class, 'createOpname'])->name('inventory.opname.create');
        Route::post('/inventory/opname', [InventoryController::class, 'storeOpname'])->name('inventory.opname.store');
        Route::get('/inventory/opname/{opname}', [InventoryController::class, 'showOpname'])->name('inventory.opname.show');
        Route::post('/inventory/opname/{opname}/reconcile', [InventoryController::class, 'reconcileOpname'])->name('inventory.opname.reconcile');
        Route::post('/inventory/opname/{opname}/add-batch', [InventoryController::class, 'addOpnameBatch'])->name('inventory.opname.add_batch');
        Route::post('/inventory/opname/{opname}/items/{item}/split-batch', [InventoryController::class, 'splitOpnameBatch'])->name('inventory.opname.split_batch');
        Route::delete('/inventory/opname/{opname}/items/{item}', [InventoryController::class, 'removeOpnameItem'])->name('inventory.opname.remove_item');
        Route::get('/inventory/adjustments', [InventoryController::class, 'adjustments'])->name('inventory.adjustments');
        Route::get('/inventory/adjustments/create', [InventoryController::class, 'createAdjustment'])->name('inventory.adjustments.create');
        Route::post('/inventory/adjustments', [InventoryController::class, 'storeAdjustment'])->name('inventory.adjustments.store');
        Route::get('/inventory/transfers', [InventoryController::class, 'transfers'])->name('inventory.transfers');
        Route::get('/inventory/transfers/create', [InventoryController::class, 'createTransfer'])->name('inventory.transfers.create');
        Route::post('/inventory/transfers', [InventoryController::class, 'storeTransfer'])->name('inventory.transfers.store');
        Route::post('/inventory/transfers/{transfer}/receive', [InventoryController::class, 'receiveTransfer'])->name('inventory.transfers.receive');
        Route::get('/inventory/transfers/{transfer}/surat-jalan', [InventoryController::class, 'transferSuratJalan'])->name('inventory.transfers.surat_jalan');
    });

    // 3. Purchasing & Supplier Payables
    Route::middleware('perm:purchasing.defecta')->group(function () {
        Route::get('/purchasing/defecta', [DefectaController::class, 'index'])->name('purchasing.defecta');
        Route::get('/purchasing/defecta/create', [DefectaController::class, 'create'])->name('purchasing.defecta.create');
        Route::post('/purchasing/defecta', [DefectaController::class, 'store'])->name('purchasing.defecta.store');
        Route::post('/purchasing/defecta/auto-generate', [DefectaController::class, 'autoGenerate'])->name('purchasing.defecta.auto_generate');
        Route::get('/purchasing/defecta/to-order', [DefectaController::class, 'createOrderFromDefecta'])->name('purchasing.defecta.to_order.create');
        Route::post('/purchasing/defecta/to-order', [DefectaController::class, 'toOrder'])->name('purchasing.defecta.to_order');
        Route::get('/purchasing/price-compare', [DefectaController::class, 'priceCompare'])->name('purchasing.price_compare');
    });
    Route::middleware('perm:purchasing.orders')->group(function () {
        Route::get('/purchasing/orders', [OrderController::class, 'index'])->name('purchasing.orders');
        Route::get('/purchasing/orders/create', [OrderController::class, 'create'])->name('purchasing.orders.create');
        Route::post('/purchasing/orders', [OrderController::class, 'store'])->name('purchasing.orders.store');
        Route::get('/purchasing/orders/{order}/pdf', [OrderController::class, 'pdf'])->name('purchasing.orders.pdf');
        Route::get('/purchasing/orders/{order}/excel', [OrderController::class, 'excel'])->name('purchasing.orders.excel');
        Route::patch('/purchasing/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('purchasing.orders.status');
    });
    Route::middleware('perm:purchasing.invoices')->group(function () {
        Route::get('/purchasing/invoices', [InvoiceController::class, 'index'])->name('purchasing.invoices');
        Route::get('/purchasing/invoices/scan', [InvoiceScanController::class, 'showForm'])->name('purchasing.invoices.scan');
        Route::post('/purchasing/invoices/scan', [InvoiceScanController::class, 'process'])->name('purchasing.invoices.scan.process');
        Route::post('/purchasing/invoices/parse-text', [InvoiceScanController::class, 'parseText'])->name('purchasing.invoices.parse_text');
        Route::get('/purchasing/products/{product}/purchase-history', [InvoiceScanController::class, 'productHistory'])->name('purchasing.products.history');
        Route::get('/purchasing/invoices/create', [InvoiceController::class, 'create'])->name('purchasing.invoices.create');
        Route::get('/purchasing/invoices/products', [InvoiceController::class, 'searchProducts'])->name('purchasing.invoices.products');
        Route::post('/purchasing/invoices', [InvoiceController::class, 'store'])->name('purchasing.invoices.store');
        Route::get('/purchasing/invoices/{invoice}', [InvoiceController::class, 'show'])->name('purchasing.invoices.show');
        Route::put('/purchasing/invoices/{invoice}', [InvoiceController::class, 'update'])->name('purchasing.invoices.update');
    });
    Route::middleware('perm:purchasing.payables')->group(function () {
        Route::get('/purchasing/payables', [PayableController::class, 'index'])->name('purchasing.payables');
        Route::get('/purchasing/payables/{invoice}/pay', [PayableController::class, 'showPayForm'])->name('purchasing.payables.pay.form');
        Route::post('/purchasing/payables/{invoice}/pay', [PayableController::class, 'pay'])->name('purchasing.payables.pay');
    });
    Route::middleware('perm:purchasing.returns')->group(function () {
        Route::get('/purchasing/returns', [PurchasingReturnController::class, 'index'])->name('purchasing.returns');
        Route::get('/purchasing/returns/create', [PurchasingReturnController::class, 'create'])->name('purchasing.returns.create');
        Route::post('/purchasing/returns', [PurchasingReturnController::class, 'store'])->name('purchasing.returns.store');
    });

    // 4. Sales & POS
    Route::middleware('perm:sales.pos')->group(function () {
        Route::get('/sales/pos', [SalesController::class, 'pos'])->name('sales.pos');
        Route::get('/sales/pos/products', [SalesController::class, 'searchProducts'])->name('sales.pos.products');
        Route::get('/sales/pos/customers', [SalesController::class, 'searchCustomers'])->name('sales.pos.customers');
        Route::post('/sales/checkout', [SalesController::class, 'checkout'])->name('sales.checkout');
        Route::post('/sales/hold', [SalesController::class, 'holdCart'])->name('sales.hold');
        Route::delete('/sales/hold/{heldCart}', [SalesController::class, 'destroyHeldCart'])->name('sales.hold.destroy');
        Route::post('/sales/validate-voucher', [SalesController::class, 'validateVoucher'])->name('sales.voucher.validate');
    });
    Route::middleware('perm:sales.receivables')->group(function () {
        Route::get('/sales/receivables', [SalesController::class, 'receivables'])->name('sales.receivables');
        Route::get('/sales/receivables/{sale}/pay', [SalesController::class, 'payReceivableForm'])->name('sales.receivables.pay.form');
        Route::post('/sales/receivables/{sale}/pay', [SalesController::class, 'payReceivable'])->name('sales.receivables.pay');
    });
    Route::middleware('perm:sales.missed')->group(function () {
        Route::get('/sales/missed', [SalesController::class, 'missedSales'])->name('sales.missed');
        Route::get('/sales/missed/create', [SalesController::class, 'createMissedSale'])->name('sales.missed.create');
        Route::post('/sales/missed', [SalesController::class, 'storeMissedSale'])->name('sales.missed.store');
        Route::post('/sales/missed/{missedSale}/defecta', [SalesController::class, 'convertMissedToDefecta'])->name('sales.missed.defecta');
    });
    Route::middleware('perm:marketing.vouchers')->group(function () {
        Route::get('/marketing/vouchers', [SalesController::class, 'vouchers'])->name('marketing.vouchers');
        Route::get('/marketing/vouchers/create', [SalesController::class, 'createVoucher'])->name('marketing.vouchers.create');
        Route::post('/marketing/vouchers', [SalesController::class, 'storeVoucher'])->name('marketing.vouchers.store');
        Route::post('/marketing/vouchers/{voucher}/toggle', [SalesController::class, 'toggleVoucher'])->name('marketing.vouchers.toggle');
        Route::post('/marketing/broadcast-wa', [SalesController::class, 'sendBroadcastWa'])->name('marketing.broadcast_wa.store');
    });
    Route::middleware('perm:sales.view')->group(function () {
        Route::get('/sales', [SalesController::class, 'index'])->name('sales.index');
        Route::get('/sales/pharmacy-care', [PharmacyCareController::class, 'index'])->name('sales.pharmacy_care');
        Route::post('/sales/pharmacy-care', [PharmacyCareController::class, 'store'])->name('sales.pharmacy_care.store');
        Route::put('/sales/pharmacy-care/{record}', [PharmacyCareController::class, 'update'])->name('sales.pharmacy_care.update');
        Route::delete('/sales/pharmacy-care/{record}', [PharmacyCareController::class, 'destroy'])->name('sales.pharmacy_care.destroy');
        Route::get('/sales/{sale}/receipt', [SalesController::class, 'receipt'])->name('sales.receipt');
        Route::get('/sales/{sale}/etiket', [SalesController::class, 'etiket'])->name('sales.etiket');
    });
    Route::middleware('perm:sales.returns')->group(function () {
        Route::get('/sales/returns', [SalesController::class, 'returns'])->name('sales.returns');
        Route::get('/sales/returns/create', [SalesController::class, 'createReturn'])->name('sales.returns.create');
        Route::post('/sales/returns', [SalesController::class, 'storeReturn'])->name('sales.returns.store');
    });
    Route::middleware('perm:sales.shifts')->group(function () {
        Route::get('/shifts', [SalesController::class, 'shifts'])->name('shifts.index');
        Route::get('/shifts/open', [SalesController::class, 'showOpenShift'])->name('shifts.open.form');
        Route::post('/shifts/open', [SalesController::class, 'openShift'])->name('shifts.open');
        Route::get('/shifts/{shift}/close', [SalesController::class, 'showCloseShift'])->name('shifts.close.form');
        Route::post('/shifts/{shift}/close', [SalesController::class, 'closeShift'])->name('shifts.close');
    });

    // 5. Prescription & Farmasi
    Route::middleware('perm:prescriptions.manage')->group(function () {
        Route::get('/prescriptions', [PrescriptionController::class, 'index'])->name('prescriptions.index');
        Route::get('/prescriptions/create', [PrescriptionController::class, 'create'])->name('prescriptions.create');
        Route::post('/prescriptions', [PrescriptionController::class, 'store'])->name('prescriptions.store');
        Route::post('/prescriptions/{prescription}/validate', [PrescriptionController::class, 'validatePrescription'])->name('prescriptions.validate');
        Route::get('/prescriptions/{prescription}/etiket', [PrescriptionController::class, 'etiket'])->name('prescriptions.etiket');
    });

    Route::middleware('perm:accounting.expenses')->group(function () {
        Route::get('/accounting/expenses', [AccountingController::class, 'expenses'])->name('accounting.expenses');
        Route::get('/accounting/expenses/create', [AccountingController::class, 'createExpense'])->name('accounting.expenses.create');
        Route::post('/accounting/expenses', [AccountingController::class, 'storeExpense'])->name('accounting.expenses.store');
    });

    // 6. Accounting (Owner / Keuangan / Hak Akses Per Fitur)
    Route::middleware('perm:accounting.coa')->group(function () {
        Route::get('/accounting/coa', [AccountingController::class, 'coa'])->name('accounting.coa');
        Route::get('/accounting/coa/create', [AccountingController::class, 'createCoa'])->name('accounting.coa.create');
        Route::post('/accounting/coa', [AccountingController::class, 'storeCoa'])->name('accounting.coa.store');
    });
    Route::middleware('perm:accounting.journals')->group(function () {
        Route::get('/accounting/journals', [AccountingController::class, 'journals'])->name('accounting.journals');
        Route::get('/accounting/journals/create', [AccountingController::class, 'createJournal'])->name('accounting.journals.create');
        Route::post('/accounting/journals', [AccountingController::class, 'storeJournal'])->name('accounting.journals.store');
    });
    Route::middleware('perm:accounting.trial_balance')->group(function () {
        Route::get('/accounting/ledger', [AccountingController::class, 'ledger'])->name('accounting.ledger');
        Route::get('/accounting/trial-balance', [AccountingController::class, 'trialBalance'])->name('accounting.trial_balance');
    });
    Route::get('/accounting/cash-flow', [AccountingController::class, 'cashFlow'])->middleware('perm:accounting.cash_flow')->name('accounting.cash_flow');
    Route::middleware('perm:accounting.reports')->group(function () {
        Route::get('/accounting/income-statement', [AccountingController::class, 'incomeStatement'])->name('accounting.income_statement');
        Route::get('/accounting/balance-sheet', [AccountingController::class, 'balanceSheet'])->name('accounting.balance_sheet');
    });
    Route::middleware('perm:accounting.fixed_assets')->group(function () {
        Route::get('/accounting/fixed-assets', [AccountingController::class, 'fixedAssets'])->name('accounting.fixed_assets');
        Route::get('/accounting/fixed-assets/create', [AccountingController::class, 'createFixedAsset'])->name('accounting.fixed_assets.create');
        Route::post('/accounting/fixed-assets', [AccountingController::class, 'storeFixedAsset'])->name('accounting.fixed_assets.store');
        Route::post('/accounting/fixed-assets/{fixedAsset}/depreciate', [AccountingController::class, 'depreciateFixedAsset'])->name('accounting.fixed_assets.depreciate');
    });

    // 7. Master Business & Targets & Customization & Access Control
    Route::middleware('perm:master.branches')->group(function () {
        Route::get('/targets', [MasterBusinessController::class, 'targets'])->name('targets.index');
        Route::post('/targets', [MasterBusinessController::class, 'storeTarget'])->name('targets.store');
        Route::get('/branches', [MasterBusinessController::class, 'branches'])->name('branches.index');
        Route::get('/branches/create', [MasterBusinessController::class, 'createBranch'])->name('branches.create');
        Route::post('/branches', [MasterBusinessController::class, 'storeBranch'])->name('branches.store');
    });
    Route::middleware('perm:settings.customization')->group(function () {
        Route::get('/settings/customization', [MasterBusinessController::class, 'customization'])->name('settings.customization');
        Route::post('/settings/customization', [MasterBusinessController::class, 'saveCustomization'])->name('settings.customization.save');
        Route::post('/settings/backup/run', [MasterBusinessController::class, 'runBackupNow'])->middleware('throttle:3,1')->name('settings.backup.run');
        Route::post('/settings/backup/download-now', [MasterBusinessController::class, 'downloadBackupNow'])->middleware('throttle:3,1')->name('settings.backup.download_now');
    });
    Route::middleware('perm:settings.access_control')->group(function () {
        Route::get('/settings/access-control', [UserController::class, 'accessControl'])->name('settings.access_control');
        Route::post('/settings/access-control/toggle', [UserController::class, 'toggleAccessSetting'])->name('settings.access_control.toggle');
        Route::post('/settings/access-control/supervisor', [UserController::class, 'createSupervisorRole'])->name('settings.access_control.supervisor');
    });
    Route::middleware('perm:master.contacts')->group(function () {
        Route::get('/suppliers', [MasterBusinessController::class, 'suppliers'])->name('suppliers.index');
        Route::get('/suppliers/create', [MasterBusinessController::class, 'createSupplier'])->name('suppliers.create');
        Route::post('/suppliers', [MasterBusinessController::class, 'storeSupplier'])->name('suppliers.store');
        Route::get('/customers', [MasterBusinessController::class, 'customers'])->name('customers.index');
        Route::get('/customers/create', [MasterBusinessController::class, 'createCustomer'])->name('customers.create');
        Route::post('/customers', [MasterBusinessController::class, 'storeCustomer'])->name('customers.store');
        Route::get('/customers/points', [MasterBusinessController::class, 'customerPoints'])->name('customers.points');
        Route::post('/customers/{customer}/points', [MasterBusinessController::class, 'adjustCustomerPoints'])->name('customers.points.adjust');
        Route::get('/doctors', [MasterBusinessController::class, 'doctors'])->name('doctors.index');
        Route::get('/doctors/create', [MasterBusinessController::class, 'createDoctor'])->name('doctors.create');
        Route::post('/doctors', [MasterBusinessController::class, 'storeDoctor'])->name('doctors.store');
        Route::get('/pharmacists', [MasterBusinessController::class, 'pharmacists'])->name('pharmacists.index');
        Route::get('/pharmacists/create', [MasterBusinessController::class, 'createPharmacist'])->name('pharmacists.create');
        Route::post('/pharmacists', [MasterBusinessController::class, 'storePharmacist'])->name('pharmacists.store');
    });
    Route::middleware('perm:master.shifts')->group(function () {
        Route::get('/master/shifts', [MasterBusinessController::class, 'workShifts'])->name('work_shifts.index');
        Route::post('/master/shifts', [MasterBusinessController::class, 'storeWorkShift'])->name('work_shifts.store');
        Route::post('/master/shifts/{workShift}', [MasterBusinessController::class, 'updateWorkShift'])->name('work_shifts.update');
        Route::delete('/master/shifts/{workShift}', [MasterBusinessController::class, 'destroyWorkShift'])->name('work_shifts.destroy');
    });
    Route::middleware('perm:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');
    });

    // 8. Reports & Audit
    Route::get('/reports/daily', [ReportingController::class, 'daily'])->middleware('perm:reports.sales')->name('reports.daily');
    Route::get('/reports/daily/export', [ReportingController::class, 'exportDailyExcel'])->middleware('perm:reports.sales')->middleware('throttle:10,1')->name('reports.daily.export');
    Route::get('/reports/cash-flow', [ReportingController::class, 'cashFlow'])->middleware('perm:reports.sales')->name('reports.cash_flow');
    Route::get('/reports/cash-flow/export', [ReportingController::class, 'exportCashFlowExcel'])->middleware('perm:reports.sales')->middleware('throttle:10,1')->name('reports.cash_flow.export');
    Route::get('/reports/sales', [ReportingController::class, 'sales'])->middleware('perm:reports.sales')->name('reports.sales');
    Route::get('/reports/sales/export', [ReportingController::class, 'exportSalesExcel'])->middleware('perm:reports.sales')->middleware('throttle:10,1')->name('reports.sales.export');
    Route::get('/reports/product-sales', [ReportingController::class, 'productSales'])->middleware('perm:reports.sales')->name('reports.product_sales');
    Route::get('/reports/product-sales/export', [ReportingController::class, 'exportProductSalesExcel'])->middleware('perm:reports.sales')->middleware('throttle:10,1')->name('reports.product_sales.export');
    Route::get('/reports/kpi', [ReportingController::class, 'kpi'])->middleware('perm:reports.kpi')->name('reports.kpi');
    Route::get('/reports/kpi/export', [ReportingController::class, 'exportKpiExcel'])->middleware('perm:reports.kpi')->middleware('throttle:10,1')->name('reports.kpi.export');
    Route::post('/reports/kpi/bonus-tiers', [ReportingController::class, 'updateKpiBonusTiers'])->middleware('perm:reports.kpi')->name('reports.kpi.bonus_tiers');
    Route::get('/reports/inventory', [ReportingController::class, 'inventory'])->middleware('perm:reports.inventory')->name('reports.inventory');
    Route::get('/reports/financial', [ReportingController::class, 'financial'])->middleware('perm:reports.financial')->name('reports.financial');
    Route::get('/reports/revenue', [ReportingController::class, 'revenue'])->middleware('perm:reports.financial')->name('reports.revenue');
    Route::get('/reports/regulatory', [ReportingController::class, 'regulatory'])->middleware('perm:reports.regulatory')->name('reports.regulatory');
    Route::get('/reports/regulatory/export', [ReportingController::class, 'exportRegulatoryExcel'])->middleware('perm:reports.regulatory')->middleware('throttle:10,1')->name('reports.regulatory.export');
    Route::get('/reports/ageing', [ReportingController::class, 'ageing'])->middleware('perm:reports.regulatory')->name('reports.ageing');
    Route::get('/audit', [AuditController::class, 'index'])->middleware('perm:audit.view')->name('audit.index');

    // 9. HR & Karyawan (Absensi, Cuti, Penggajian)
    Route::middleware('perm:hr.attendance')->group(function () {
        Route::get('/hr/attendances', [HrController::class, 'attendances'])->name('hr.attendances');
        Route::post('/hr/attendances/clock-in', [HrController::class, 'clockIn'])->name('hr.attendances.clock_in');
        Route::post('/hr/attendances/{attendance}/clock-out', [HrController::class, 'clockOut'])->name('hr.attendances.clock_out');
        Route::get('/hr/leaves', [HrController::class, 'leaves'])->name('hr.leaves');
        Route::post('/hr/leaves', [HrController::class, 'storeLeave'])->name('hr.leaves.store');
    });
    Route::middleware('perm:hr.manage')->group(function () {
        Route::post('/hr/attendances/manual', [HrController::class, 'storeAttendanceManual'])->name('hr.attendances.manual');
        Route::post('/hr/leaves/{leave}/status', [HrController::class, 'updateLeaveStatus'])->name('hr.leaves.status');
        Route::get('/hr/payroll', [HrController::class, 'payroll'])->name('hr.payroll');
        Route::post('/hr/payroll/generate', [HrController::class, 'generatePayroll'])->name('hr.payroll.generate');
        Route::post('/hr/payroll/{payroll}', [HrController::class, 'updatePayroll'])->name('hr.payroll.update');
        Route::post('/hr/payroll/{payroll}/paid', [HrController::class, 'markPayrollPaid'])->name('hr.payroll.paid');
        Route::get('/hr/employees', [HrController::class, 'employees'])->name('hr.employees');
        Route::post('/hr/employees', [HrController::class, 'storeEmployee'])->name('hr.employees.store');
        Route::post('/hr/employees/{employee}', [HrController::class, 'updateEmployee'])->name('hr.employees.update');
    });
});
