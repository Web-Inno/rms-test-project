<?php

use App\Http\Controllers\AdminAccountingController;
use App\Http\Controllers\AdminInvoiceController;
use App\Http\Controllers\AdminReservationController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestMenuController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentSettingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AdminMiddleware;
use App\Models\Menu;
use Illuminate\Support\Facades\Route;

Route::get('/welcome', function () {
    return view('welcome');
});

Route::get('/', [MenuController::class, 'index'])->name('home');

Route::get('/sitemap.xml', function () {
    $menus = Menu::query()
        ->where('is_available', true)
        ->orderByDesc('updated_at')
        ->get(['id', 'updated_at']);

    return response()
        ->view('sitemap', ['menus' => $menus])
        ->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

Route::get('/storage/{path}', function (string $path) {
    $baseDir = realpath(storage_path('app/public'));
    $filePath = $baseDir
        ? realpath($baseDir . DIRECTORY_SEPARATOR . ltrim($path, '/\\'))
        : false;

    abort_unless(
        $baseDir &&
        $filePath &&
        str_starts_with($filePath, $baseDir) &&
        is_file($filePath),
        404
    );

    return response()->file($filePath);
})->where('path', '.*')->name('storage.serve');

Route::get('/menu/{table:public_token}', [GuestMenuController::class, 'show'])
    ->name('guest.menu');

Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth'])->name('dashboard');

Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
Route::resource('menus', MenuController::class)->only(['show']);
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:15,1')->name('orders.store');
Route::get('/orders/lookup', [OrderController::class, 'lookup'])->name('orders.lookup');
Route::get('/orders/{order:order_number}/receipt', [OrderController::class, 'customerReceipt'])->name('orders.receipt');
Route::view('/orders/history', 'pages.order-history')->name('orders.history');
Route::get('/orders/{order:order_number}/status', [OrderController::class, 'status'])->name('orders.status');

Route::get('/reserve', [ReservationController::class, 'create'])->name('reservations.create');
Route::get('/reserve/availability', [ReservationController::class, 'availability'])->name('reservations.availability');
Route::post('/reserve', [ReservationController::class, 'store'])->middleware('throttle:15,1')->name('reservations.store');
Route::get('/reservations/lookup', [ReservationController::class, 'lookupForm'])->name('reservations.lookup');
Route::view('/reservations/history', 'reservations.history')->name('reservations.history');
Route::post('/reservations/lookup', [ReservationController::class, 'lookup'])->middleware('throttle:15,1')->name('reservations.lookup.submit');
Route::get('/reservations/{token}', [ReservationController::class, 'show'])->name('reservations.show');
Route::post('/reservations/{token}/deposit', [ReservationController::class, 'submitDeposit'])->middleware('throttle:10,1')->name('reservations.deposit');
Route::post('/reservations/{token}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');

// Coupon validation and available coupon endpoints (CRM / loyalty feature).
Route::post('/coupons/validate', [OrderController::class, 'validateCoupon'])
    ->middleware('throttle:30,1')
    ->name('coupons.validate');

Route::post('/coupons/available', [OrderController::class, 'availableCoupons'])
    ->middleware('throttle:10,1')
    ->name('coupons.available');

// Authenticated user profile routes.
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Authenticated admin-only table API endpoints used outside the admin URL prefix.
Route::middleware(['auth', AdminMiddleware::class])->group(function () {
    Route::post('/tables', [TableController::class, 'store'])->name('tables.store');
    Route::get('/tables/{table}/qr', [TableController::class, 'qr'])->name('tables.qr');
});

// Admin panel routes.
Route::middleware(['auth', AdminMiddleware::class])
    ->prefix('admin')
    ->name('admin.')
    ->whereNumber('id')
    ->group(function () {

        Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // Reports.
        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

        // Accounting, Expenses & Vouchers.
        Route::get('/accounting', [AdminAccountingController::class, 'index'])->name('accounting');
        Route::post('/accounting/accounts', [AdminAccountingController::class, 'storeAccount'])->name('accounting.accounts.store');
        Route::post('/accounting/expenses', [AdminAccountingController::class, 'storeExpense'])->name('accounting.expenses.store');
        Route::post('/accounting/expenses/{expense}/post', [AdminAccountingController::class, 'postExpense'])->name('accounting.expenses.post');
        Route::post('/accounting/expenses/{expense}/reverse', [AdminAccountingController::class, 'reverseExpense'])->name('accounting.expenses.reverse');
        Route::delete('/accounting/expenses/{expense}', [AdminAccountingController::class, 'destroyDraftExpense'])->name('accounting.expenses.destroy');
        Route::post('/accounting/vouchers', [AdminAccountingController::class, 'storeVoucher'])->name('accounting.vouchers.store');
        Route::post('/accounting/vouchers/{voucher}/post', [AdminAccountingController::class, 'postVoucher'])->name('accounting.vouchers.post');
        Route::post('/accounting/vouchers/{voucher}/reverse', [AdminAccountingController::class, 'reverseVoucher'])->name('accounting.vouchers.reverse');
        Route::delete('/accounting/vouchers/{voucher}', [AdminAccountingController::class, 'destroyDraftVoucher'])->name('accounting.vouchers.destroy');
        Route::post('/accounting/receipts/{receipt}/post', [AdminAccountingController::class, 'postReceipt'])->name('accounting.receipts.post');

        // Consolidated Session Invoices & Partial Payments.
        Route::get('/invoices', [AdminInvoiceController::class, 'index'])->name('invoices');
        Route::post('/sessions/{session}/invoice', [AdminInvoiceController::class, 'storeForSession'])->name('invoices.store-for-session');
        Route::get('/invoices/{invoice}', [AdminInvoiceController::class, 'show'])->name('invoices.show');
        Route::post('/invoices/{invoice}/payments', [AdminInvoiceController::class, 'recordPayment'])->name('invoices.payments.store');
        Route::post('/invoice-payments/{payment}/verify', [AdminInvoiceController::class, 'verifyPayment'])->name('invoices.payments.verify');

        // Menu management.
        Route::get('/menus', [MenuController::class, 'index'])->name('menus');
        Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
        Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{id}/edit', [MenuController::class, 'edit'])->name('menus.edit');
        Route::put('/menus/{id}', [MenuController::class, 'update'])->name('menus.update');
        Route::patch('/menus/{id}/toggle-availability', [MenuController::class, 'toggleAvailability'])->name('menus.toggle-availability');
        Route::delete('/menus/batch', [MenuController::class, 'batchDestroy'])->name('menus.batch-destroy');
        Route::delete('/menus/{id}', [MenuController::class, 'destroy'])->name('menus.destroy');

        // Category management.
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{id}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/batch', [CategoryController::class, 'batchDestroy'])->name('categories.batch-destroy');
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Table management.
        Route::get('/tables', [TableController::class, 'index'])->name('tables');
        Route::get('/tables/create', [TableController::class, 'create'])->name('tables.create');
        Route::post('/tables', [TableController::class, 'store'])->name('tables.store');
        Route::post('/tables/{id}/qr/generate', [TableController::class, 'generateQr'])->name('tables.qr.generate');
        Route::get('/tables/{id}/qr/print', [TableController::class, 'printQr'])->name('tables.qr.print');
        Route::patch('/tables/{id}/status', [TableController::class, 'updateStatus'])->name('tables.status');
        Route::patch('/tables/{id}/reservable', [TableController::class, 'toggleReservable'])->name('tables.reservable');
        Route::post('/tables/{id}/blocks', [TableController::class, 'storeBlock'])->name('tables.blocks.store');
        Route::delete('/tables/{id}/blocks/{block}', [TableController::class, 'destroyBlock'])->name('tables.blocks.destroy');
        Route::post('/tables/{id}/close-session', [TableController::class, 'closeSession'])->name('tables.close-session');
        Route::get('/tables/{id}/edit', [TableController::class, 'edit'])->name('tables.edit');

        Route::get('/reservations', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/scan/{qrToken}', [AdminReservationController::class, 'scanQr'])->name('reservations.checkin.scan');
        Route::get('/reservations/{reservation}', [AdminReservationController::class, 'show'])->name('reservations.show');
        Route::post('/reservations/{reservation}/accept', [AdminReservationController::class, 'accept'])->name('reservations.accept');
        Route::post('/reservations/{reservation}/reject', [AdminReservationController::class, 'reject'])->name('reservations.reject');
        Route::post('/reservations/{reservation}/refund', [AdminReservationController::class, 'markRefunded'])->name('reservations.refund');
        Route::post('/reservations/{reservation}/check-in', [AdminReservationController::class, 'checkIn'])->name('reservations.checkin');
        Route::post('/reservations/{reservation}/complete', [AdminReservationController::class, 'complete'])->name('reservations.complete');
        Route::post('/reservations/{reservation}/no-show', [AdminReservationController::class, 'noShow'])->name('reservations.no-show');
        Route::post('/reservations/{reservation}/cancel', [AdminReservationController::class, 'cancel'])->name('reservations.cancel');
        Route::post('/reservations/{reservation}/meal-voucher', [AdminReservationController::class, 'issueMealVoucher'])->name('reservations.meal-voucher');
        Route::delete('/reservations/batch', [AdminReservationController::class, 'batchDestroy'])->name('reservations.batch-destroy');
        Route::delete('/reservations/{reservation}', [AdminReservationController::class, 'destroy'])->name('reservations.destroy');
        Route::put('/tables/{id}', [TableController::class, 'update'])->name('tables.update');
        Route::delete('/tables/batch', [TableController::class, 'batchDestroy'])->name('tables.batch-destroy');
        Route::delete('/tables/{id}', [TableController::class, 'destroy'])->name('tables.destroy');

        // Reservation management.
        Route::get('/reservations', [AdminReservationController::class, 'index'])
            ->name('reservations.index');
        Route::get('/reservations/scan/{qrToken}', [AdminReservationController::class, 'scanQr'])
            ->name('reservations.checkin.scan');
        Route::get('/reservations/{reservation}', [AdminReservationController::class, 'show'])
            ->name('reservations.show');
        Route::post('/reservations/{reservation}/accept', [AdminReservationController::class, 'accept'])
            ->name('reservations.accept');
        Route::post('/reservations/{reservation}/reject', [AdminReservationController::class, 'reject'])
            ->name('reservations.reject');
        Route::post('/reservations/{reservation}/refund', [AdminReservationController::class, 'markRefunded'])
            ->name('reservations.refund');
        Route::post('/reservations/{reservation}/check-in', [AdminReservationController::class, 'checkIn'])
            ->name('reservations.checkin');
        Route::post('/reservations/{reservation}/complete', [AdminReservationController::class, 'complete'])
            ->name('reservations.complete');
        Route::post('/reservations/{reservation}/no-show', [AdminReservationController::class, 'noShow'])
            ->name('reservations.no-show');
        Route::post('/reservations/{reservation}/cancel', [AdminReservationController::class, 'cancel'])
            ->name('reservations.cancel');
        Route::delete('/reservations/{reservation}', [AdminReservationController::class, 'destroy'])
            ->name('reservations.destroy');

        // Order management.
        Route::get('/orders', [OrderController::class, 'index'])->name('orders');
        Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::patch('/orders/{id}/payment', [OrderController::class, 'reviewPayment'])->name('orders.payment.review');
        Route::patch('/orders/{id}/collect-cash', [OrderController::class, 'collectCash'])->name('orders.collect-cash');
        Route::get('/orders/{id}/receipt', [OrderController::class, 'adminReceipt'])->name('orders.receipt');
        Route::get('/orders/{id}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{id}', [OrderController::class, 'update'])->name('orders.update');
        Route::delete('/orders/batch', [OrderController::class, 'batchDestroy'])->name('orders.batch-destroy');
        Route::delete('/orders/{id}', [OrderController::class, 'destroy'])->name('orders.destroy');

        // Customer CRM management.
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers');
        Route::get('/customers/{id}', [CustomerController::class, 'show'])
            ->whereNumber('id')
            ->name('customers.show');

        // Promotion management.
        Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions');
        Route::get('/promotions/create', [PromotionController::class, 'create'])->name('promotions.create');
        Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
        Route::get('/promotions/{id}/edit', [PromotionController::class, 'edit'])->name('promotions.edit');
        Route::get('/promotions/{id}/issue', [PromotionController::class, 'issueForm'])->name('promotions.issue-form');
        Route::post('/promotions/{id}/issue', [PromotionController::class, 'issueCoupon'])->name('promotions.issue');
        Route::put('/promotions/{id}', [PromotionController::class, 'update'])->name('promotions.update');
        Route::patch('/promotions/{id}/toggle', [PromotionController::class, 'toggleStatus'])->name('promotions.toggle');

        // General settings and operations.
        Route::get('/settings', [SettingsController::class, 'general'])->name('settings');
        Route::get('/settings/general', [SettingsController::class, 'general'])->name('settings.general');
        Route::post('/settings/general', [SettingsController::class, 'updateGeneral'])->name('settings.general.update');
        Route::get('/settings/payments', [SettingsController::class, 'payments'])->name('settings.payments');
        Route::post('/settings/payments/wallet', [SettingsController::class, 'updatePaymentsWallet'])->name('settings.payments.wallet.update');
        Route::post('/settings/payments/tax', [SettingsController::class, 'updatePaymentsTax'])->name('settings.payments.tax.update');
        Route::get('/settings/operations', [SettingsController::class, 'operations'])->name('settings.operations');
        Route::get('/settings/delivery', [SettingsController::class, 'delivery'])->name('settings.delivery');
        Route::post('/settings/delivery', [SettingsController::class, 'updateDelivery'])->name('settings.delivery.update');
        Route::post('/settings/delivery/areas', [SettingsController::class, 'storeDeliveryArea'])->name('settings.delivery.areas.store');
        Route::patch('/settings/delivery/areas/{deliveryArea}', [SettingsController::class, 'updateDeliveryArea'])->name('settings.delivery.areas.update');
        Route::patch('/settings/delivery/areas/{deliveryArea}/toggle', [SettingsController::class, 'toggleDeliveryArea'])->name('settings.delivery.areas.toggle');
        Route::delete('/settings/delivery/areas/{deliveryArea}', [SettingsController::class, 'destroyDeliveryArea'])->name('settings.delivery.areas.destroy');
        Route::get('/settings/reservations', [SettingsController::class, 'reservations'])->name('settings.reservations');
        Route::post('/settings/reservations', [SettingsController::class, 'updateReservations'])->name('settings.reservations.update');
        Route::post('/settings/reservations/rules', [SettingsController::class, 'storeReservationDepositRule'])->name('settings.reservations.rules.store');
        Route::patch('/settings/reservations/rules/{rule}', [SettingsController::class, 'updateReservationDepositRule'])->name('settings.reservations.rules.update');
        Route::patch('/settings/reservations/rules/{rule}/toggle', [SettingsController::class, 'toggleReservationDepositRule'])->name('settings.reservations.rules.toggle');
        Route::get('/settings/appearance', [SettingsController::class, 'appearance'])->name('settings.appearance');
        Route::post('/settings/appearance', [SettingsController::class, 'updateAppearance'])->name('settings.appearance.update');
        Route::get('/settings/notifications', [SettingsController::class, 'notifications'])->name('settings.notifications');
        Route::post('/settings/notifications', [PaymentSettingController::class, 'updateNotificationSettings'])
            ->name('settings.notifications.update');

        // Payment QR and store settings.
        Route::get('/payment-qr', [PaymentSettingController::class, 'index'])->name('payment-qr');
        Route::post('/payment-qr', [PaymentSettingController::class, 'update'])->name('payment-qr.update');
        Route::post('/payment-qr/settings', [PaymentSettingController::class, 'updateStoreSettings'])
            ->name('store-settings.update');

        // Notification center.
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::delete('/notifications/clear', [NotificationController::class, 'clearAll'])->name('notifications.clear');
        Route::post('/notifications/preferences', [NotificationController::class, 'updatePreferences'])
            ->name('notifications.preferences.update');

        // User management.
        Route::get('/users', [UserController::class, 'index'])->name('users');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/batch', [UserController::class, 'batchDestroy'])->name('users.batch-destroy');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/kitchen-display', [OrderController::class, 'kitchenDisplay'])->name('kitchen-display');
    });

require __DIR__ . '/auth.php';

































