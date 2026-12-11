<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestMenuController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentSettingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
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
    $filePath = $baseDir ? realpath($baseDir.DIRECTORY_SEPARATOR.ltrim($path, '/\\')) : false;

    abort_unless($baseDir && $filePath && str_starts_with($filePath, $baseDir) && is_file($filePath), 404);

    return response()->file($filePath);
})->where('path', '.*')->name('storage.serve');

Route::get('/menu/{table:public_token}', [GuestMenuController::class, 'show'])->name('guest.menu');

Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth'])->name('dashboard');

Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
Route::resource('menus', MenuController::class)->only(['show']);
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:15,1')->name('orders.store');
Route::get('/orders/lookup', [OrderController::class, 'lookup'])->name('orders.lookup');
Route::get('/orders/{order:order_number}/status', [OrderController::class, 'status'])->name('orders.status');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', AdminMiddleware::class])->group(function () {
    // Keep the authenticated table API endpoint restricted to admins.
    Route::post('/tables', [TableController::class, 'store'])->name('tables.store');
    Route::get('/tables/{table}/qr', [TableController::class, 'qr'])->name('tables.qr');
});

Route::middleware(['auth', AdminMiddleware::class])
    ->prefix('admin')
    ->name('admin.')
    ->whereNumber('id')
    ->group(function () {

        Route::get('/', function () {
            return view('admin.home');
        })->name('home');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

        Route::get('/menus', [MenuController::class, 'index'])->name('menus');
        Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
        Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{id}/edit', [MenuController::class, 'edit'])->name('menus.edit');
        Route::put('/menus/{id}', [MenuController::class, 'update'])->name('menus.update');
        Route::delete('/menus/{id}', [MenuController::class, 'destroy'])->name('menus.destroy');

        Route::get('/categories', [CategoryController::class, 'index'])->name('categories');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{id}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/tables', [TableController::class, 'index'])->name('tables');
        Route::get('/tables/create', [TableController::class, 'create'])->name('tables.create');
        Route::post('/tables', [TableController::class, 'store'])->name('tables.store');
        Route::post('/tables/{id}/qr/generate', [TableController::class, 'generateQr'])->name('tables.qr.generate');
        Route::get('/tables/{id}/qr/print', [TableController::class, 'printQr'])->name('tables.qr.print');
        Route::patch('/tables/{id}/status', [TableController::class, 'updateStatus'])->name('tables.status');
        Route::post('/tables/{id}/close-session', [TableController::class, 'closeSession'])->name('tables.close-session');
        Route::get('/tables/{id}/edit', [TableController::class, 'edit'])->name('tables.edit');
        Route::put('/tables/{id}', [TableController::class, 'update'])->name('tables.update');
        Route::delete('/tables/{id}', [TableController::class, 'destroy'])->name('tables.destroy');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders');
        Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::patch('/orders/{id}/payment', [OrderController::class, 'reviewPayment'])->name('orders.payment.review');
        Route::patch('/orders/{id}/collect-cash', [OrderController::class, 'collectCash'])->name('orders.collect-cash');
        Route::get('/orders/{id}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{id}', [OrderController::class, 'update'])->name('orders.update');
        Route::delete('/orders/{id}', [OrderController::class, 'destroy'])->name('orders.destroy');

        Route::get('/settings', [SettingsController::class, 'general'])->name('settings');
        Route::get('/settings/general', [SettingsController::class, 'general'])->name('settings.general');
        Route::post('/settings/general', [SettingsController::class, 'updateGeneral'])->name('settings.general.update');
        Route::get('/settings/payments', [SettingsController::class, 'payments'])->name('settings.payments');
        Route::get('/settings/operations', [SettingsController::class, 'operations'])->name('settings.operations');
        Route::get('/settings/appearance', [SettingsController::class, 'appearance'])->name('settings.appearance');
        Route::post('/settings/appearance', [SettingsController::class, 'updateAppearance'])->name('settings.appearance.update');
        Route::get('/settings/notifications', [SettingsController::class, 'notifications'])->name('settings.notifications');
        Route::post('/settings/notifications', [PaymentSettingController::class, 'updateNotificationSettings'])->name('settings.notifications.update');

        Route::get('/payment-qr', [PaymentSettingController::class, 'index'])->name('payment-qr');
        Route::post('/payment-qr', [PaymentSettingController::class, 'update'])->name('payment-qr.update');
        Route::post('/payment-qr/settings', [PaymentSettingController::class, 'updateStoreSettings'])->name('store-settings.update');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences.update');

        Route::get('/users', [UserController::class, 'index'])->name('users');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

    });

require __DIR__.'/auth.php';
