<?php

use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPortal\ProfileController as CustomerProfileController;
use App\Http\Controllers\CustomerPortal\PurchaseController as CustomerPurchaseController;
use App\Http\Controllers\CustomerPortal\TicketController as CustomerTicketController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupportTicketController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::get('/', [DashboardController::class, 'home'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| Guest authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);

    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);

    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');

    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])->name('password.store');
});

/*
|--------------------------------------------------------------------------
| Staff invitation (signed URL)
|--------------------------------------------------------------------------
*/

Route::get('invitation/{user}', [InvitationController::class, 'show'])
    ->middleware('signed')
    ->name('invitation.accept');

Route::post('invitation/{user}', [InvitationController::class, 'store'])
    ->middleware('signed')
    ->name('invitation.store');

/*
|--------------------------------------------------------------------------
| Authenticated
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    /*
    |----------------------------------------------------------------------
    | Admin area
    |----------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::post('users/{user}/resend-invitation', [AdminUserController::class, 'resendInvitation'])
            ->name('users.resend-invitation');
    });

    /*
    |----------------------------------------------------------------------
    | Manager area
    |----------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin|manager')->prefix('manager')->name('manager.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'manager'])->name('dashboard');
    });

    /*
    |----------------------------------------------------------------------
    | Staff area
    |----------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin|manager|employee')->prefix('staff')->name('staff.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'staff'])->name('dashboard');
    });

    /*
    |----------------------------------------------------------------------
    | Customer portal
    |----------------------------------------------------------------------
    */
    Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'customer'])->name('dashboard');

        Route::get('purchases', [CustomerPurchaseController::class, 'index'])->name('purchases.index');
        Route::get('purchases/{sale}', [CustomerPurchaseController::class, 'show'])->name('purchases.show');

        Route::get('tickets', [CustomerTicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/create', [CustomerTicketController::class, 'create'])->name('tickets.create');
        Route::post('tickets', [CustomerTicketController::class, 'store'])->name('tickets.store');
        Route::get('tickets/{ticket}', [CustomerTicketController::class, 'show'])->name('tickets.show');
        Route::post('tickets/{ticket}/reply', [CustomerTicketController::class, 'reply'])->name('tickets.reply');
        Route::post('tickets/{ticket}/close', [CustomerTicketController::class, 'close'])->name('tickets.close');

        Route::get('profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [CustomerProfileController::class, 'update'])->name('profile.update');
    });

    /*
    |----------------------------------------------------------------------
    | Catalog, inventory, reports & support (back office)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin|manager')->group(function () {
        Route::resource('products', ProductController::class)->except(['show']);

        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('inventory', [InventoryController::class, 'update'])->name('inventory.update');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

        Route::get('support/tickets', [SupportTicketController::class, 'index'])->name('tickets.index');
        Route::get('support/tickets/{ticket}', [SupportTicketController::class, 'show'])->name('tickets.show');
        Route::post('support/tickets/{ticket}/reply', [SupportTicketController::class, 'reply'])->name('tickets.reply');
        Route::put('support/tickets/{ticket}', [SupportTicketController::class, 'update'])->name('tickets.update');

        Route::resource('suppliers', SupplierController::class)->except(['show']);

        Route::resource('purchase-orders', PurchaseOrderController::class)->except(['destroy']);
        Route::post('purchase-orders/{purchase_order}/order', [PurchaseOrderController::class, 'order'])
            ->name('purchase-orders.order');
        Route::post('purchase-orders/{purchase_order}/receive', [PurchaseOrderController::class, 'receive'])
            ->name('purchase-orders.receive');
        Route::post('purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])
            ->name('purchase-orders.cancel');

        Route::resource('stock-transfers', StockTransferController::class)
            ->only(['index', 'create', 'store', 'show']);
        Route::post('stock-transfers/{stock_transfer}/complete', [StockTransferController::class, 'complete'])
            ->name('stock-transfers.complete');
        Route::post('stock-transfers/{stock_transfer}/cancel', [StockTransferController::class, 'cancel'])
            ->name('stock-transfers.cancel');
    });

    /*
    |----------------------------------------------------------------------
    | Customers & sales (shared with the sales floor)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin|manager|employee')->group(function () {
        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/create', [CustomerController::class, 'create'])
            ->middleware('role:super_admin|admin|manager')
            ->name('customers.create');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');

        Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
        Route::post('sales/{sale}/payments', [SaleController::class, 'recordPayment'])->name('sales.payments.store');
    });

    Route::middleware('role:super_admin|admin|manager')->group(function () {
        Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        Route::post('customers/{customer}/assign', [CustomerController::class, 'assignEmployee'])
            ->name('customers.assign');
    });

    Route::middleware('role:super_admin|admin')->group(function () {
        Route::post('sales/{sale}/refund', [SaleController::class, 'refund'])->name('sales.refund');

        Route::resource('branches', BranchController::class)->except(['show']);

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
