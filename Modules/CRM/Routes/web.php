<?php

use Illuminate\Support\Facades\Route;
use Modules\CRM\Http\Controllers\BrandController;
use Modules\CRM\Http\Controllers\CityController;
use Modules\CRM\Http\Controllers\CrmController;
use Modules\CRM\Http\Controllers\CustomerController;
use Modules\CRM\Http\Controllers\DeviceBrandPageController;
use Modules\CRM\Http\Controllers\DeviceCategoryController;
use Modules\CRM\Http\Controllers\DeviceController;
use Modules\CRM\Http\Controllers\ImpersonateController;
use Modules\CRM\Http\Controllers\InvoiceController;
use Modules\CRM\Http\Controllers\LegacyImportController;
use Modules\CRM\Http\Controllers\OrderController;
use Modules\CRM\Http\Controllers\OrderItemController;
use Modules\CRM\Http\Controllers\PaymentController;
use Modules\CRM\Http\Controllers\ProvinceController;
use Modules\CRM\Http\Controllers\SmsTemplateController;
use Modules\CRM\Http\Controllers\SyncSettingsController;
use Modules\CRM\Http\Controllers\Tech\AuthController as TechAuthController;
use Modules\CRM\Http\Controllers\Tech\DashboardController as TechPanelDashboardController;
use Modules\CRM\Http\Controllers\TechDashboardController;
use Modules\CRM\Http\Controllers\TechnicianController;
use Modules\CRM\Http\Controllers\TechPanelSettingsController;
use Modules\CRM\Http\Controllers\TrainingAdminController;
use Modules\CRM\Http\Controllers\TrainingFileController;
use Modules\CRM\Http\Controllers\WalletController;

// ─── سرو تصاویر برند پنل تکنسین (لوگو/بنر/Hero) — عمومی، چون در صفحه
//     ورود قبل از احراز هویت استفاده می‌شوند. جایگزین asset('storage/...')
//     که روی هاست بدون symlink ۴۰۴ می‌شود. ─────────────────────────
Route::get('/tech-panel/image/{key}', [\Modules\CRM\Http\Controllers\TechPanelSettingsController::class, 'serve'])
    ->name('crm.tech-panel-settings.serve')
    ->where('key', 'tech_panel_logo|tech_panel_banner|tech_panel_hero|tech_panel_default_avatar');

// ─── سرو تصاویر تیکت‌های پشتیبانی — درون کنترلر دسترسی چک می‌شود
//     (ادمین با view-crm-tickets یا تکنسینِ مالک تیکت).
Route::middleware('web')->group(function () {
    Route::get('/crm/ticket-image/{kind}/{id}', [\Modules\CRM\Http\Controllers\TicketController::class, 'serveImage'])
        ->name('crm.tickets.image')
        ->where('kind', 'ticket|reply')
        ->where('id', '[0-9]+');
});

// ─── مسیرهای عمومی پرداخت (بدون نیاز به لاگین) ─────────────────────
Route::middleware('web')->group(function () {
    Route::get('/crm/pay/{invoiceCode}', [PaymentController::class, 'pay'])->name('crm.payment.pay');
    Route::post('/crm/pay/{invoiceCode}', [PaymentController::class, 'initiate'])->name('crm.payment.initiate');
    Route::match(['get', 'post'], '/crm/payment/callback', [PaymentController::class, 'callback'])->name('crm.payment.callback');

    // ─── لینک عمومی صورتحساب — برای ارسال به مشتری از طریق پیامک ────
    Route::get('/crm/receipt/{invoiceCode}', [\Modules\CRM\Http\Controllers\InvoiceController::class, 'publicReceipt'])
        ->name('crm.invoice.public');

    // سرو لوگو/مهر فاکتور — public چون داخل لینک عمومی فاکتور هم لازم
    // می‌شود. دارایی‌های حساس نیستند (فقط برند شرکت‌اند).
    Route::get('/crm/invoice-asset/{type}', [\Modules\CRM\Http\Controllers\InvoiceController::class, 'serveAsset'])
        ->where('type', 'logo|stamp')->name('crm.invoice.asset');

    // ─── فایل‌های آموزش (ویدیو + تامبنیل) — auth داخلی ─────────────
    Route::get('/crm/training/{video}/video', [TrainingFileController::class, 'streamVideo'])
        ->name('crm.training.file.video');
    Route::get('/crm/training/{video}/thumbnail', [TrainingFileController::class, 'streamThumbnail'])
        ->name('crm.training.file.thumbnail');
});

Route::middleware(['auth'])->prefix('admin/crm')->name('crm.')->group(function () {
    Route::get('/', [CrmController::class, 'dashboard'])
        ->middleware('can:view-crm-dashboard')
        ->name('dashboard');

    // ─── پنل تکنسین ───────────────────────────────────────────────
    Route::middleware('can:view-tech-dashboard')->prefix('tech')->name('tech.')->group(function () {
        Route::get('/', [TechDashboardController::class, 'index'])->name('dashboard');
        Route::get('wallet', [TechDashboardController::class, 'wallet'])->name('wallet');
        Route::get('invoices', [TechDashboardController::class, 'invoices'])->name('invoices');
        Route::get('profile', [TechDashboardController::class, 'profile'])->name('profile');

        Route::middleware('can:view-own-orders')->group(function () {
            Route::get('orders/{order}', [TechDashboardController::class, 'showOrder'])->name('orders.show');
        });
        Route::middleware('can:update-own-order-status')->group(function () {
            Route::post('orders/{order}/status', [TechDashboardController::class, 'updateStatus'])->name('orders.status');
        });
    });

    // ─── تاکسونومی ── برندها ───────────────────────────────────────
    Route::middleware('can:view-crm-taxonomies')->group(function () {
        Route::get('brands', [BrandController::class, 'index'])->name('brands.index');
    });
    Route::middleware('can:manage-crm-brands')->group(function () {
        Route::get('brands/create', [BrandController::class, 'create'])->name('brands.create');
        Route::post('brands', [BrandController::class, 'store'])->name('brands.store');
        Route::get('brands/{brand}/edit', [BrandController::class, 'edit'])->name('brands.edit');
        Route::put('brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
        Route::put('brands/{brand}/toggle/{flag}', [BrandController::class, 'toggle'])->whereIn('flag', ['is_active', 'is_featured'])->name('brands.toggle');
        Route::delete('brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
    });

    // ─── دسته‌بندی والد دستگاه‌ها ───────────────────────────────────
    Route::middleware('can:view-crm-taxonomies')->group(function () {
        Route::get('device-categories', [DeviceCategoryController::class, 'index'])->name('device-categories.index');
    });
    Route::middleware('can:manage-crm-devices')->group(function () {
        Route::get('device-categories/create', [DeviceCategoryController::class, 'create'])->name('device-categories.create');
        Route::post('device-categories', [DeviceCategoryController::class, 'store'])->name('device-categories.store');
        Route::get('device-categories/{devicecategory}/edit', [DeviceCategoryController::class, 'edit'])->name('device-categories.edit');
        Route::put('device-categories/{devicecategory}', [DeviceCategoryController::class, 'update'])->name('device-categories.update');
        Route::put('device-categories/{devicecategory}/toggle', [DeviceCategoryController::class, 'toggle'])->name('device-categories.toggle');
        Route::delete('device-categories/{devicecategory}', [DeviceCategoryController::class, 'destroy'])->name('device-categories.destroy');
    });

    // ─── تاکسونومی ── دستگاه‌ها ─────────────────────────────────────
    Route::middleware('can:view-crm-taxonomies')->group(function () {
        Route::get('devices', [DeviceController::class, 'index'])->name('devices.index');
    });
    Route::middleware('can:manage-crm-devices')->group(function () {
        Route::get('devices/create', [DeviceController::class, 'create'])->name('devices.create');
        Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::get('devices/{device}/edit', [DeviceController::class, 'edit'])->name('devices.edit');
        Route::put('devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
        Route::put('devices/{device}/toggle/{flag}', [DeviceController::class, 'toggle'])->whereIn('flag', ['is_active', 'is_featured'])->name('devices.toggle');
        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');
    });

    // ─── صفحه‌های ترکیبی (device, brand) ─── /devices/{slug}/{brand}
    Route::middleware('can:view-crm-taxonomies')->group(function () {
        Route::get('device-brand-pages', [DeviceBrandPageController::class, 'index'])->name('device-brand-pages.index');
    });
    Route::middleware('can:manage-crm-devices')->group(function () {
        Route::get('device-brand-pages/create', [DeviceBrandPageController::class, 'create'])->name('device-brand-pages.create');
        Route::post('device-brand-pages', [DeviceBrandPageController::class, 'store'])->name('device-brand-pages.store');
        Route::get('device-brand-pages/{devicebrandpage}/edit', [DeviceBrandPageController::class, 'edit'])->name('device-brand-pages.edit');
        Route::put('device-brand-pages/{devicebrandpage}', [DeviceBrandPageController::class, 'update'])->name('device-brand-pages.update');
        Route::delete('device-brand-pages/{devicebrandpage}', [DeviceBrandPageController::class, 'destroy'])->name('device-brand-pages.destroy');
    });

    // ─── تاکسونومی ── استان‌ها ──────────────────────────────────────
    Route::middleware('can:view-crm-taxonomies')->group(function () {
        Route::get('provinces', [ProvinceController::class, 'index'])->name('provinces.index');
    });
    Route::middleware('can:manage-crm-provinces')->group(function () {
        Route::get('provinces/create', [ProvinceController::class, 'create'])->name('provinces.create');
        Route::post('provinces', [ProvinceController::class, 'store'])->name('provinces.store');
        Route::get('provinces/{province}/edit', [ProvinceController::class, 'edit'])->name('provinces.edit');
        Route::put('provinces/{province}', [ProvinceController::class, 'update'])->name('provinces.update');
        Route::put('provinces/{province}/toggle-active', [ProvinceController::class, 'toggleActive'])->name('provinces.toggle-active');
        Route::delete('provinces/{province}', [ProvinceController::class, 'destroy'])->name('provinces.destroy');
    });

    // ─── تاکسونومی ── شهرها ────────────────────────────────────────
    Route::middleware('can:view-crm-taxonomies')->group(function () {
        Route::get('cities', [CityController::class, 'index'])->name('cities.index');
    });
    Route::middleware('can:manage-crm-cities')->group(function () {
        Route::get('cities/create', [CityController::class, 'create'])->name('cities.create');
        Route::post('cities', [CityController::class, 'store'])->name('cities.store');
        Route::get('cities/{city}/edit', [CityController::class, 'edit'])->name('cities.edit');
        Route::put('cities/{city}', [CityController::class, 'update'])->name('cities.update');
        Route::put('cities/{city}/toggle-active', [CityController::class, 'toggleActive'])->name('cities.toggle-active');
        Route::delete('cities/{city}', [CityController::class, 'destroy'])->name('cities.destroy');
    });

    // ─── تاکسونومی ── انواع خدمات ──────────────────────────────────
    Route::middleware('can:view-crm-taxonomies')->group(function () {
        Route::get('service-types', [\Modules\CRM\Http\Controllers\ServiceTypeController::class, 'index'])->name('service-types.index');
    });
    Route::middleware('can:manage-crm-taxonomies')->group(function () {
        Route::get('service-types/create', [\Modules\CRM\Http\Controllers\ServiceTypeController::class, 'create'])->name('service-types.create');
        Route::post('service-types', [\Modules\CRM\Http\Controllers\ServiceTypeController::class, 'store'])->name('service-types.store');
        Route::get('service-types/{serviceType}/edit', [\Modules\CRM\Http\Controllers\ServiceTypeController::class, 'edit'])->name('service-types.edit');
        Route::put('service-types/{serviceType}', [\Modules\CRM\Http\Controllers\ServiceTypeController::class, 'update'])->name('service-types.update');
        Route::put('service-types/{serviceType}/toggle-active', [\Modules\CRM\Http\Controllers\ServiceTypeController::class, 'toggleActive'])->name('service-types.toggle-active');
        Route::delete('service-types/{serviceType}', [\Modules\CRM\Http\Controllers\ServiceTypeController::class, 'destroy'])->name('service-types.destroy');
    });

    // ─── تاکسونومی ── ایرادات ──────────────────────────────────────
    Route::middleware('can:view-crm-taxonomies')->group(function () {
        Route::get('objections', [\Modules\CRM\Http\Controllers\ObjectionController::class, 'index'])->name('objections.index');
    });
    Route::middleware('can:manage-crm-taxonomies')->group(function () {
        Route::get('objections/create', [\Modules\CRM\Http\Controllers\ObjectionController::class, 'create'])->name('objections.create');
        Route::post('objections', [\Modules\CRM\Http\Controllers\ObjectionController::class, 'store'])->name('objections.store');
        Route::get('objections/{objection}/edit', [\Modules\CRM\Http\Controllers\ObjectionController::class, 'edit'])->name('objections.edit');
        Route::put('objections/{objection}', [\Modules\CRM\Http\Controllers\ObjectionController::class, 'update'])->name('objections.update');
        Route::put('objections/{objection}/toggle-active', [\Modules\CRM\Http\Controllers\ObjectionController::class, 'toggleActive'])->name('objections.toggle-active');
        Route::delete('objections/{objection}', [\Modules\CRM\Http\Controllers\ObjectionController::class, 'destroy'])->name('objections.destroy');
    });

    // ─── مشتری‌ها ──────────────────────────────────────────────────
    Route::middleware('can:view-crm-customers')->group(function () {
        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/export/{format}', [CustomerController::class, 'export'])
            ->where('format', 'csv|xlsx')->name('customers.export');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        // Endpoint Ajax برای لود شهرهای هر استان (فرم مشتری/سفارش در فازهای بعد)
        Route::get('provinces/{province}/cities', [CustomerController::class, 'citiesOfProvince'])
            ->name('provinces.cities');
    });
    Route::middleware('can:create-crm-customer')->group(function () {
        Route::get('customers/create/new', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
    });
    Route::middleware('can:edit-crm-customer')->group(function () {
        Route::get('customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    });
    Route::middleware('can:delete-crm-customer')->group(function () {
        Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    });

    // ─── تکنسین‌های فعال ──────────────────────────────────────────
    Route::middleware('can:view-crm-technicians')->group(function () {
        Route::get('technicians', [TechnicianController::class, 'index'])->name('technicians.index');
        Route::get('technicians/export/{format}', [TechnicianController::class, 'export'])
            ->where('format', 'csv|xlsx')->name('technicians.export');
        Route::get('technicians/{technician}', [TechnicianController::class, 'show'])->name('technicians.show');
    });
    Route::middleware('can:create-crm-technician')->group(function () {
        Route::get('technicians/create/new', [TechnicianController::class, 'create'])->name('technicians.create');
        Route::post('technicians', [TechnicianController::class, 'store'])->name('technicians.store');
    });
    Route::middleware('can:edit-crm-technician')->group(function () {
        Route::get('technicians/{technician}/edit', [TechnicianController::class, 'edit'])->name('technicians.edit');
        Route::put('technicians/{technician}', [TechnicianController::class, 'update'])->name('technicians.update');
        Route::post('technicians/{technician}/training-gate', [TechnicianController::class, 'toggleTrainingGate'])->name('technicians.training-gate');
    });
    Route::middleware('can:delete-crm-technician')->group(function () {
        Route::delete('technicians/{technician}', [TechnicianController::class, 'destroy'])->name('technicians.destroy');
    });

    // لینک/جدا کردن حساب کاربری تکنسین (برای دسترسی به پنل)
    Route::middleware('can:edit-crm-technician')->group(function () {
        Route::post('technicians/{technician}/provision-user', [TechnicianController::class, 'provisionUser'])->name('technicians.provision-user');
        Route::post('technicians/{technician}/unlink-user', [TechnicianController::class, 'unlinkUser'])->name('technicians.unlink-user');
        Route::post('technicians/{technician}/impersonate', [ImpersonateController::class, 'start'])->name('technicians.impersonate');

        // تنظیم دستی مانده کیف‌پول (مبنای محاسبات از این لحظه به بعد)
        Route::post('technicians/{technician}/wallet/set-balance', [TechnicianController::class, 'setWalletBalance'])
            ->name('technicians.wallet.set-balance');
    });

    // خروج از حالت impersonate (نیازی به permission ندارد چون فقط
    // session.impersonator_id را برمی‌گرداند به ادمین قبلی).
    Route::post('impersonate/leave', [ImpersonateController::class, 'leave'])->name('impersonate.leave');

    // ─── سفارش‌های تعمیر ─────────────────────────────────────────
    // داشبورد تکنسین: سفارش‌های خودم
    Route::get('my-orders', [OrderController::class, 'myOrders'])->name('orders.my');

    Route::middleware('can:view-crm-orders')->group(function () {
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/export/{format}', [OrderController::class, 'export'])
            ->where('format', 'csv|xlsx')->name('orders.export');
        // مسیر static باید قبل از orders/{order} باشد تا پارامتر اشتباه نشود
        Route::get('orders/missing-invoices', [OrderController::class, 'missingInvoices'])->name('orders.missing-invoices');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show')->whereNumber('order');

        // یادداشت‌های اپراتور — هر کاربری که می‌تواند سفارش را ببیند،
        // می‌تواند یادداشت اضافه/حذف کند (حذف فقط یادداشت خودش).
        Route::post('orders/{order}/notes', [OrderController::class, 'storeNote'])->name('orders.notes.store');
        Route::delete('orders/{order}/notes/{note}', [OrderController::class, 'destroyNote'])->name('orders.notes.destroy')->whereNumber('note');
    });
    Route::middleware('can:create-crm-order')->group(function () {
        Route::get('orders/create/new', [OrderController::class, 'create'])->name('orders.create');
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
    });
    Route::middleware('can:edit-crm-order')->group(function () {
        Route::get('orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('orders/{order}', [OrderController::class, 'update'])->name('orders.update');

        // آیتم‌های سفارش (قطعه/خدمت/حمل/تخفیف)
        Route::post('orders/{order}/items', [OrderItemController::class, 'store'])->name('orders.items.store');
        Route::delete('orders/{order}/items/{item}', [OrderItemController::class, 'destroy'])->name('orders.items.destroy');
    });
    Route::middleware('can:delete-crm-order')->group(function () {
        Route::delete('orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    });

    // تبدیل لید به سفارش — دسترسی برای همه‌ی کاربران احراز شده.
    // (نیازی به permission مجزا نیست؛ هرکس صفحهٔ لید را ببیند می‌تواند
    // تبدیل کند.)
    Route::post('orders/{order}/convert-from-lead', [OrderController::class, 'convertFromLead'])
        ->name('orders.convert-from-lead');

    Route::middleware('can:assign-crm-technician')->group(function () {
        Route::post('orders/{order}/assign', [OrderController::class, 'assign'])->name('orders.assign');
        Route::post('orders/{order}/unassign', [OrderController::class, 'unassign'])->name('orders.unassign');
        Route::post('orders/{order}/source-of-truth', [OrderController::class, 'updateSourceOfTruth'])->name('orders.source-of-truth');
    });

    Route::middleware('can:change-crm-order-status')->group(function () {
        Route::post('orders/{order}/status', [OrderController::class, 'changeStatus'])->name('orders.status.change');
        Route::post('orders/{order}/return', [OrderController::class, 'returnOrder'])->name('orders.return');
    });

    // ─── قالب‌های SMS و گزارش ارسال ────────────────────────────
    Route::middleware('can:manage-crm-sms-templates')->group(function () {
        // ─── صفحه یکپارچه مدیریت پیامک (تنظیمات + قالب‌ها + تست) ───
        Route::get('sms-management', [\Modules\CRM\Http\Controllers\SmsManagementController::class, 'index'])->name('sms-management.index');
        Route::post('sms-management/settings', [\Modules\CRM\Http\Controllers\SmsManagementController::class, 'updateSettings'])->name('sms-management.settings.update');
        Route::post('sms-management/template/{template}', [\Modules\CRM\Http\Controllers\SmsManagementController::class, 'updateTemplate'])->name('sms-management.template.update');
        Route::post('sms-management/template/{template}/toggle', [\Modules\CRM\Http\Controllers\SmsManagementController::class, 'toggle'])->name('sms-management.template.toggle');
        Route::post('sms-management/test', [\Modules\CRM\Http\Controllers\SmsManagementController::class, 'test'])->name('sms-management.test');

        // ─── route های قدیمی برای backward-compat ───
        Route::get('sms/templates', [SmsTemplateController::class, 'index'])->name('sms.templates.index');
        Route::get('sms/templates/{template}/edit', [SmsTemplateController::class, 'edit'])->name('sms.templates.edit');
        Route::put('sms/templates/{template}', [SmsTemplateController::class, 'update'])->name('sms.templates.update');
        Route::post('sms/templates/{template}/toggle', [SmsTemplateController::class, 'toggle'])->name('sms.templates.toggle');

        Route::get('sms/logs', [SmsTemplateController::class, 'logs'])->name('sms.logs');
    });

    // ─── کیف‌پول تکنسین ────────────────────────────────────────
    Route::middleware('can:view-crm-financial')->group(function () {
        Route::get('wallet', [WalletController::class, 'index'])->name('wallet.index');
        Route::get('wallet/technician/{technician}', [WalletController::class, 'show'])->name('wallet.show');
    });

    // ─── گزارش‌های CRM (مالی، فعالیت روزانه) — permission مجزا ────
    Route::middleware('can:view-crm-reports')->group(function () {
        Route::get('reports/financial', [\Modules\CRM\Http\Controllers\Reports\FinancialReportController::class, 'index'])
            ->name('reports.financial');
        Route::get('reports/financial/export', [\Modules\CRM\Http\Controllers\Reports\FinancialReportController::class, 'export'])
            ->name('reports.financial.export');
        Route::get('reports/daily-activity', [\Modules\CRM\Http\Controllers\Reports\DailyActivityController::class, 'index'])
            ->name('reports.daily-activity');
    });

    // ─── سفارش‌های یتیم (bulk assign تکنسین) — permission مجزا ───
    Route::middleware('can:manage-crm-orphan-orders')->group(function () {
        Route::get('orphan-orders', [\Modules\CRM\Http\Controllers\OrphanOrdersController::class, 'index'])
            ->name('orphan-orders.index');
        Route::post('orphan-orders/assign', [\Modules\CRM\Http\Controllers\OrphanOrdersController::class, 'assign'])
            ->name('orphan-orders.assign');
        Route::post('orphan-orders/auto-assign', [\Modules\CRM\Http\Controllers\OrphanOrdersController::class, 'autoAssignMatched'])
            ->name('orphan-orders.auto-assign');
        Route::post('orphan-orders/backfill-from-log', [\Modules\CRM\Http\Controllers\OrphanOrdersController::class, 'backfillFromLog'])
            ->name('orphan-orders.backfill-from-log');
        Route::post('orphan-orders/set-wp-id', [\Modules\CRM\Http\Controllers\OrphanOrdersController::class, 'setWpIdForOrder'])
            ->name('orphan-orders.set-wp-id');
        Route::post('orphan-orders/rebackfill-prefer-panel', [\Modules\CRM\Http\Controllers\OrphanOrdersController::class, 'rebackfillPreferPanelMatch'])
            ->name('orphan-orders.rebackfill-prefer-panel');
        Route::post('orphan-orders/backfill-from-wp-postmeta', [\Modules\CRM\Http\Controllers\OrphanOrdersController::class, 'backfillFromWpPostmeta'])
            ->name('orphan-orders.backfill-from-wp-postmeta');
    });
    Route::middleware('can:manage-crm-wallet')->group(function () {
        Route::post('wallet/technician/{technician}/transaction', [WalletController::class, 'storeTransaction'])->name('wallet.transaction.store');

        // حذف تراکنش — permission ویژه (`delete-wallet-transaction`) داخل کنترلر چک می‌شود
        Route::delete('wallet/technician/{technician}/transaction/{transaction}', [WalletController::class, 'destroyTransaction'])
            ->name('wallet.transaction.destroy')
            ->whereNumber('transaction');

        // افزودن فاکتور حسابداری — هم‌ارز add_financial.php در WP
        Route::get('wallet/add', [WalletController::class, 'addFinancial'])->name('wallet.add');
        Route::post('wallet/reward', [WalletController::class, 'storeReward'])->name('wallet.reward.store');
        Route::post('wallet/charge', [WalletController::class, 'storeCharge'])->name('wallet.charge.store');
    });

    // حذف کامل با OTP — خارج از گروه manage-crm-wallet چون permission
    // مستقل خودش (hard-delete-wallet-transaction) را داخل کنترلر چک می‌کند
    Route::post('wallet/hard-delete/request-otp', [WalletController::class, 'requestHardDeleteOtp'])
        ->name('wallet.transaction.hard-delete.otp');
    Route::delete('wallet/technician/{technician}/transaction/{transaction}/hard-delete', [WalletController::class, 'hardDeleteTransaction'])
        ->name('wallet.transaction.hard-delete')
        ->whereNumber('transaction');

    // ─── فاکتورها ──────────────────────────────────────────────
    Route::middleware('can:view-crm-invoices')->group(function () {
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/export/{format}', [InvoiceController::class, 'export'])
            ->where('format', 'csv|xlsx')->name('invoices.export');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show')->whereNumber('invoice');
        Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print')->whereNumber('invoice');
        Route::post('invoices/{invoice}/send-sms', [InvoiceController::class, 'sendSms'])->name('invoices.send-sms')->whereNumber('invoice');
    });
    Route::middleware('can:manage-crm-settings')->group(function () {
        Route::get('invoices/settings', [InvoiceController::class, 'settings'])->name('invoices.settings');
        Route::post('invoices/settings', [InvoiceController::class, 'updateSettings'])->name('invoices.settings.update');
    });
    Route::middleware('can:manage-crm-financial')->group(function () {
        Route::post('orders/{order}/invoice', [InvoiceController::class, 'generate'])->name('orders.invoice.generate');
        Route::post('orders/{order}/restore-wallet-history', [OrderController::class, 'restoreWalletHistory'])->name('orders.restore-wallet');
        Route::post('orders/{order}/remove-restored-wallet', [OrderController::class, 'removeRestoredHistory'])->name('orders.remove-restored-wallet');
        Route::post('invoices/{invoice}/paid', [InvoiceController::class, 'markPaid'])->name('invoices.paid');
        Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
        Route::post('invoices/{invoice}/push-to-wp', [InvoiceController::class, 'pushToWp'])->name('invoices.push-to-wp');
    });

    // ─── retro-close (بستن از لاگ قدیمی بدون فاکتور) — permission مجزا ───
    Route::middleware('can:manage-crm-legacy-close')->group(function () {
        Route::post('orders/{order}/retro-close', [OrderController::class, 'retroClose'])->name('orders.retro-close');
    });

    // ─── درگاه پرداخت (ادمین) ─────────────────────────────────────
    Route::middleware('can:manage-crm-payment-gateway')->group(function () {
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/settings', [PaymentController::class, 'settings'])->name('payments.settings');
        Route::post('payments/settings', [PaymentController::class, 'updateSettings'])->name('payments.settings.update');
    });

    // ─── انتقال داده از CRM وردپرسی ──────────────────────────────
    Route::middleware('can:manage-permissions')->prefix('legacy-import')->name('legacy-import.')->group(function () {
        Route::get('/', [LegacyImportController::class, 'index'])->name('index');
        Route::get('/status', [LegacyImportController::class, 'status'])->name('status');
        Route::post('/batch', [LegacyImportController::class, 'batch'])->name('batch');
    });

    // ─── سینک با CRM وردپرسی ─────────────────────────────────────
    // ─── مدیریت دسته‌بندی تیکت‌ها (قبل از tickets/{ticket} باشد!) ──
    // ─── دلایل عدم امکان سفارش (مدیریت لیدها) ─────────────────────
    Route::middleware('can:manage-crm-settings')->group(function () {
        Route::get('lead-reasons', [\Modules\CRM\Http\Controllers\LeadReasonController::class, 'index'])->name('lead-reasons.index');
        Route::post('lead-reasons', [\Modules\CRM\Http\Controllers\LeadReasonController::class, 'store'])->name('lead-reasons.store');
        Route::put('lead-reasons/{leadReason}', [\Modules\CRM\Http\Controllers\LeadReasonController::class, 'update'])->name('lead-reasons.update')->whereNumber('leadReason');
        Route::delete('lead-reasons/{leadReason}', [\Modules\CRM\Http\Controllers\LeadReasonController::class, 'destroy'])->name('lead-reasons.destroy')->whereNumber('leadReason');
    });

    Route::middleware('can:manage-crm-settings')->prefix('tickets/categories')->name('tickets.categories.')->group(function () {
        Route::get('/', [\Modules\CRM\Http\Controllers\TicketCategoryController::class, 'index'])->name('index');
        Route::post('/', [\Modules\CRM\Http\Controllers\TicketCategoryController::class, 'store'])->name('store');
        Route::put('{category}', [\Modules\CRM\Http\Controllers\TicketCategoryController::class, 'update'])->name('update')->whereNumber('category');
        Route::delete('{category}', [\Modules\CRM\Http\Controllers\TicketCategoryController::class, 'destroy'])->name('destroy')->whereNumber('category');
    });

    // ─── تیکت‌های پشتیبانی تکنسین (سمت ادمین) ─────────────────────
    // {ticket} با whereNumber محدود شده تا 'categories' را به اشتباه match نکند.
    Route::middleware('can:view-crm-tickets')->group(function () {
        Route::get('tickets', [\Modules\CRM\Http\Controllers\TicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/{ticket}', [\Modules\CRM\Http\Controllers\TicketController::class, 'show'])->name('tickets.show')->whereNumber('ticket');
    });
    Route::middleware('can:reply-crm-tickets')->group(function () {
        Route::get('tickets/create', [\Modules\CRM\Http\Controllers\TicketController::class, 'create'])->name('tickets.create');
        Route::post('tickets', [\Modules\CRM\Http\Controllers\TicketController::class, 'store'])->name('tickets.store');
        Route::post('tickets/{ticket}/reply', [\Modules\CRM\Http\Controllers\TicketController::class, 'reply'])->name('tickets.reply')->whereNumber('ticket');
        Route::patch('tickets/{ticket}/status', [\Modules\CRM\Http\Controllers\TicketController::class, 'updateStatus'])->name('tickets.status')->whereNumber('ticket');
    });

    // ─── چت اپراتور↔تکنسین (سمت ادمین) ─────────────────────────────
    Route::prefix('tech-chats')->name('tech-chats.')->group(function () {
        Route::get('/', [\Modules\CRM\Http\Controllers\TechChatController::class, 'index'])->name('index');
        Route::get('/unread-summary', [\Modules\CRM\Http\Controllers\TechChatController::class, 'unreadSummary'])->name('unread');
        Route::middleware('can:manage-technicians')->group(function () {
            Route::get('/assignments', [\Modules\CRM\Http\Controllers\TechChatController::class, 'assignments'])->name('assignments');
            Route::patch('/{technician}/assign', [\Modules\CRM\Http\Controllers\TechChatController::class, 'updateAssignment'])->name('assign');
        });
        Route::get('/{technician}', [\Modules\CRM\Http\Controllers\TechChatController::class, 'show'])->name('show')->whereNumber('technician');
        Route::post('/{technician}/send', [\Modules\CRM\Http\Controllers\TechChatController::class, 'send'])->name('send')->whereNumber('technician');
        Route::get('/{technician}/poll', [\Modules\CRM\Http\Controllers\TechChatController::class, 'poll'])->name('poll')->whereNumber('technician');
    });

    Route::middleware('can:manage-crm-sync')->prefix('sync')->name('sync.')->group(function () {
        Route::get('/', [SyncSettingsController::class, 'index'])->name('settings');
        Route::post('regenerate', [SyncSettingsController::class, 'regenerate'])->name('regenerate');
        Route::get('plugin/download', [SyncSettingsController::class, 'downloadPlugin'])->name('plugin.download');
        // تنظیمات سینک معکوس Laravel → WP
        Route::post('wp-push', [SyncSettingsController::class, 'updateWpPush'])->name('wp-push.update');
        Route::post('resync-technicians', [SyncSettingsController::class, 'resyncTechnicians'])->name('resync-technicians');
        // قفل/بازکردن داده تکنسین در Laravel
        Route::post('tech-lock', [SyncSettingsController::class, 'updateTechLock'])->name('tech-lock.update');
        Route::get('tech-snapshot/download', [SyncSettingsController::class, 'downloadTechSnapshot'])->name('tech-snapshot.download');
    });

    // ─── ابزارهای داده (import / resync / recompute) — برای مسئول داده ───
    Route::middleware('can:manage-crm-sync')->prefix('data-tools')->name('data-tools.')->group(function () {
        Route::get('/', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'index'])->name('index');
        Route::post('import-tech-from-wp', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'importTechFromWp'])->name('import-tech-from-wp');
        Route::post('rebuild-tech-wallet', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'rebuildTechWallet'])->name('rebuild-tech-wallet');
        Route::post('resync-technicians', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'resyncTechnicians'])->name('resync-technicians');
        Route::post('resync-invoices', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'resyncInvoices'])->name('resync-invoices');
        Route::post('resync-wallet-transactions', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'resyncWalletTransactions'])->name('resync-wallet-transactions');
        Route::post('recompute-balances', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'recomputeBalances'])->name('recompute-balances');
        Route::post('activate-by-name', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'activateTechniciansByName'])->name('activate-by-name');
        Route::post('resync-order-statuses', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'resyncOrderStatuses'])->name('resync-order-statuses');
        Route::post('toggle-tech-readonly', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'toggleTechPanelReadonly'])->name('toggle-tech-readonly');
        Route::post('set-sync-mode', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'setSyncMode'])->name('set-sync-mode');
        Route::post('wallet-audit', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'walletAudit'])->name('wallet-audit');
        Route::get('bulk-percent', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'bulkPercentForm'])->name('bulk-percent');
        Route::post('bulk-percent', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'bulkPercentApply'])->name('bulk-percent.apply');
        Route::get('bulk-balance', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'bulkBalanceForm'])->name('bulk-balance');
        Route::post('bulk-balance', [\Modules\CRM\Http\Controllers\DataToolsController::class, 'bulkBalanceApply'])->name('bulk-balance.apply');
    });

    // ─── مدیریت گروهی تکنسین‌ها — ادیت inline + soft delete ─────
    Route::middleware('can:manage-crm-sync')->prefix('tech-manage')->name('tech-manage.')->group(function () {
        Route::get('/', [\Modules\CRM\Http\Controllers\TechManagementController::class, 'index'])->name('index');
        Route::get('trash', [\Modules\CRM\Http\Controllers\TechManagementController::class, 'trash'])->name('trash');
        Route::post('zero-all-wallets', [\Modules\CRM\Http\Controllers\TechManagementController::class, 'zeroAllWallets'])->name('zero-all-wallets');
        Route::post('{technician}', [\Modules\CRM\Http\Controllers\TechManagementController::class, 'update'])->name('update')->whereNumber('technician');
        Route::delete('{technician}', [\Modules\CRM\Http\Controllers\TechManagementController::class, 'destroy'])->name('destroy')->whereNumber('technician');
        Route::post('{id}/restore', [\Modules\CRM\Http\Controllers\TechManagementController::class, 'restore'])->name('restore')->whereNumber('id');
    });

    // ─── لاگ سینک (دیباگ پلاگین/سرویس) ─────────────────────────────
    Route::middleware('can:manage-crm-sync')->prefix('sync-logs')->name('sync-logs.')->group(function () {
        Route::get('/', [\Modules\CRM\Http\Controllers\SyncLogController::class, 'index'])->name('index');
        Route::get('{id}', [\Modules\CRM\Http\Controllers\SyncLogController::class, 'show'])->name('show')->whereNumber('id');
        Route::delete('/', [\Modules\CRM\Http\Controllers\SyncLogController::class, 'destroy'])->name('destroy');
    });

    // ─── تنظیمات ظاهری پنل تکنسین (لوگو/بنر/هیرو/...) ──────────────
    Route::middleware('can:manage-crm-settings')->prefix('tech-panel-settings')->name('tech-panel-settings.')->group(function () {
        Route::get('/', [TechPanelSettingsController::class, 'index'])->name('index');
        Route::post('/', [TechPanelSettingsController::class, 'update'])->name('update');
        Route::delete('/image/{key}', [TechPanelSettingsController::class, 'deleteImage'])->name('delete-image');
    });

    // ─── مدیریت آموزش‌های ویدیویی تکنسین ──────────────────────────
    Route::middleware('can:manage-crm-settings')->prefix('training')->name('training.admin.')->group(function () {
        // دسته‌بندی‌ها
        Route::get('categories', [TrainingAdminController::class, 'categoriesIndex'])->name('categories');
        Route::post('categories', [TrainingAdminController::class, 'categoriesStore'])->name('categories.store');
        Route::put('categories/{category}', [TrainingAdminController::class, 'categoriesUpdate'])->name('categories.update');
        Route::delete('categories/{category}', [TrainingAdminController::class, 'categoriesDestroy'])->name('categories.destroy');

        // ویدیوها
        Route::get('videos', [TrainingAdminController::class, 'videosIndex'])->name('videos');
        Route::get('videos/create', [TrainingAdminController::class, 'videosCreate'])->name('videos.create');
        Route::post('videos', [TrainingAdminController::class, 'videosStore'])->name('videos.store');
        Route::get('videos/{video}/edit', [TrainingAdminController::class, 'videosEdit'])->name('videos.edit');
        Route::put('videos/{video}', [TrainingAdminController::class, 'videosUpdate'])->name('videos.update');
        Route::delete('videos/{video}', [TrainingAdminController::class, 'videosDestroy'])->name('videos.destroy');
    });
});

// ═══════════ پنل تکنسین (PWA) ═══════════════════════════════════════
// Auth جدا (guard=tech) روی crm_technicians. مستقل از /admin.
Route::prefix('tech')->name('tech.')->group(function () {
    // Guest — صفحات لاگین/ارسال OTP
    Route::middleware('guest:tech')->group(function () {
        Route::get('/', [TechAuthController::class, 'showLoginForm'])->name('login');
        Route::post('auth/send-otp', [TechAuthController::class, 'sendOtp'])->name('auth.send-otp');
        Route::post('auth/verify-otp', [TechAuthController::class, 'verifyOtp'])->name('auth.verify-otp');
        Route::post('auth/login-password', [TechAuthController::class, 'loginWithPassword'])->name('auth.login-password');
    });

    // Authenticated — با training gate middleware + freeze read-only mode
    Route::middleware(['auth:tech',
        \Modules\CRM\Http\Middleware\TechPanelReadOnly::class,
        \Modules\CRM\Http\Middleware\RequireTrainingCompleted::class,
    ])->group(function () {
        Route::post('logout', [TechAuthController::class, 'logout'])->name('logout');
        Route::get('dashboard', [TechPanelDashboardController::class, 'index'])->name('dashboard');
        Route::get('calendar', [TechPanelDashboardController::class, 'calendar'])->name('calendar');
        Route::get('orders', [TechPanelDashboardController::class, 'orders'])->name('orders');
        Route::get('orders/{order}', [TechPanelDashboardController::class, 'showOrder'])->name('orders.show');
        Route::post('orders/{order}/status', [TechPanelDashboardController::class, 'updateOrderStatus'])->name('orders.update-status');
        Route::post('orders/{order}/notes', [TechPanelDashboardController::class, 'addOrderNote'])->name('orders.add-note');
        Route::post('orders/{order}/schedule-visit', [TechPanelDashboardController::class, 'scheduleVisit'])->name('orders.schedule-visit');
        Route::post('orders/{order}/deliver-sms', [TechPanelDashboardController::class, 'sendDeliverSms'])->name('orders.deliver-sms');
        Route::get('wallet', [TechPanelDashboardController::class, 'wallet'])->name('wallet');
        // شارژ کیف‌پول از طریق درگاه — هم‌ارز Tech_Payment پنل WP
        Route::get('wallet/recharge', [TechPanelDashboardController::class, 'walletRecharge'])->name('wallet.recharge');
        Route::post('wallet/recharge', [TechPanelDashboardController::class, 'walletRechargeInitiate'])->name('wallet.recharge.initiate');
        Route::get('invoices', [TechPanelDashboardController::class, 'invoices'])->name('invoices');
        Route::get('profile', [TechPanelDashboardController::class, 'profile'])->name('profile');
        Route::post('profile', [TechPanelDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::post('profile/password', [TechPanelDashboardController::class, 'updatePassword'])->name('profile.password');
        Route::post('profile/avatar', [TechPanelDashboardController::class, 'uploadAvatar'])->name('profile.avatar');

        // ── آموزش تکنسین (UX دو‌مرحله‌ای: دسته → ویدیوها) ────────
        Route::get('training', [TechPanelDashboardController::class, 'training'])->name('training');
        Route::get('training/uncategorized', [TechPanelDashboardController::class, 'trainingUncategorized'])->name('training.uncategorized');
        Route::get('training/category/{category}', [TechPanelDashboardController::class, 'trainingCategory'])
            ->name('training.category')
            ->whereNumber('category');
        Route::get('training/{video}', [TechPanelDashboardController::class, 'trainingShow'])
            ->name('training.show')
            ->whereNumber('video');
        Route::post('training/{video}/watched', [TechPanelDashboardController::class, 'markVideoWatched'])
            ->name('training.video-watched')
            ->whereNumber('video');

        // ── تیکت‌های پشتیبانی ───────────────────────────────────
        Route::get('tickets', [\Modules\CRM\Http\Controllers\Tech\TicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/create', [\Modules\CRM\Http\Controllers\Tech\TicketController::class, 'create'])->name('tickets.create');
        Route::post('tickets', [\Modules\CRM\Http\Controllers\Tech\TicketController::class, 'store'])->name('tickets.store');
        Route::get('tickets/{ticket}', [\Modules\CRM\Http\Controllers\Tech\TicketController::class, 'show'])->name('tickets.show');
        Route::post('tickets/{ticket}/reply', [\Modules\CRM\Http\Controllers\Tech\TicketController::class, 'reply'])->name('tickets.reply');

        // چت تکنسین با اپراتورِ تخصیص‌داده‌شده
        Route::get('messages', [\Modules\CRM\Http\Controllers\Tech\ChatController::class, 'index'])->name('messages');
        Route::post('messages/send', [\Modules\CRM\Http\Controllers\Tech\ChatController::class, 'send'])->name('messages.send');
        Route::get('messages/poll', [\Modules\CRM\Http\Controllers\Tech\ChatController::class, 'poll'])->name('messages.poll');
        Route::get('messages/unread', [\Modules\CRM\Http\Controllers\Tech\ChatController::class, 'unread'])->name('messages.unread');
    });

    // خروج از حالت impersonate — بدون نیاز به guard auth، فقط بر اساس
    // session.tech_impersonator_user_id کار می‌کند.
    Route::post('impersonate/leave', [ImpersonateController::class, 'leave'])->name('impersonate.leave');
});


// Separate authenticated browser session. No machine token, no public CRM lookup.
Route::prefix('admin/crm/voice-desk')->name('crm.voice.')
    ->middleware(['auth', 'verified.mobile', 'can:view-crm-customers', 'can:view-crm-orders', 'can:create-crm-order'])
    ->controller(\Modules\CRM\Http\Controllers\VoiceDeskController::class)
    ->group(function () {
        Route::get('/', 'desk')->name('desk');
        Route::post('/lookup', 'lookup')->middleware('throttle:30,1')->name('lookup');
        Route::post('/prepare', 'prepare')->middleware('throttle:15,1')->name('prepare');
        Route::get('/draft/{ref}', 'draft')->whereUuid('ref')->name('draft');
        Route::get('/receipt/{ref}', 'receipt')->whereUuid('ref')->name('receipt');
    });
