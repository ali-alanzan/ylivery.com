<?php

use App\Http\Controllers\Dashboard\AdminUserController;
use App\Http\Controllers\Dashboard\Auth\ForgotPasswordController;
use App\Http\Controllers\Dashboard\Auth\LoginController;
use App\Http\Controllers\Dashboard\Auth\ResetPasswordController;
use App\Http\Controllers\Dashboard\BranchEmployeeController;
use App\Http\Controllers\Dashboard\ClientController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\DeliveryController;
use App\Http\Controllers\Dashboard\NotificationController;
use App\Http\Controllers\Dashboard\OrderController;
use App\Http\Controllers\Dashboard\ReportController;
use App\Http\Controllers\Dashboard\RestaurantBranchController;
use App\Http\Controllers\Dashboard\RestaurantController;
use App\Http\Controllers\Dashboard\StaticPageController;
use App\Http\Controllers\Dashboard\SupportTicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

// Dashboard Authentication Routes
Route::prefix('dashboard')->name('dashboard.')->group(function () {
    // Login Routes
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Password Reset Routes
    Route::get('/password/reset', [ForgotPasswordController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/password/email', [ForgotPasswordController::class, 'sendResetLink'])->name('password.email');

    Route::get('/password/verify', [ResetPasswordController::class, 'showVerifyForm'])->name('password.verify');
    Route::post('/password/verify', [ResetPasswordController::class, 'verifyOTP'])->name('password.verify.post');

    Route::get('/password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');
});

// Admin Protected Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('restaurants', RestaurantController::class);
    Route::resource('deliveries', DeliveryController::class);
    Route::post('deliveries/{delivery}/reset-password', [DeliveryController::class, 'resetPassword'])
        ->name('deliveries.reset-password');
    Route::get('deliveries-export', [DeliveryController::class, 'export'])->name('deliveries.export');
    Route::resource('orders', OrderController::class);
    Route::get('orders-export', [OrderController::class, 'export'])->name('orders.export');
    Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports-export', [ReportController::class, 'export'])->name('reports.export');
    Route::resource('admins', AdminUserController::class);

    Route::get('support-tickets', [SupportTicketController::class, 'index'])->name('support-tickets.index');
    Route::get('support-tickets/{supportTicket}', [SupportTicketController::class, 'show'])->name('support-tickets.show');
    Route::post('support-tickets/{supportTicket}/messages', [SupportTicketController::class, 'storeMessage'])
        ->name('support-tickets.messages.store');
    Route::patch('support-tickets/{supportTicket}/status', [SupportTicketController::class, 'updateStatus'])
        ->name('support-tickets.status');

    Route::get('static-pages', [StaticPageController::class, 'index'])->name('static-pages.index');
    Route::get('static-pages/{staticPage}/edit', [StaticPageController::class, 'edit'])->name('static-pages.edit');
    Route::put('static-pages/{staticPage}', [StaticPageController::class, 'update'])->name('static-pages.update');
});

// Restaurant Manager Routes
Route::middleware(['auth', 'role:restaurant_manager'])->prefix('restaurant')->name('restaurant.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Orders Management
    Route::get('/orders', [OrderController::class, 'restaurantIndex'])->name('orders.index');
    Route::get('/orders-export', [OrderController::class, 'restaurantExport'])->name('orders.export');
    Route::get('/orders/create', [OrderController::class, 'restaurantCreate'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'restaurantStore'])->name('orders.store');
    Route::get('/orders/{id}', [OrderController::class, 'restaurantShow'])->name('orders.show');
    Route::get('/orders/{id}/edit', [OrderController::class, 'restaurantEdit'])->name('orders.edit');
    Route::put('/orders/{id}', [OrderController::class, 'restaurantUpdate'])->name('orders.update');
    Route::delete('/orders/{id}', [OrderController::class, 'restaurantDestroy'])->name('orders.destroy');

    // Branches Management
    Route::get('/branches', [RestaurantBranchController::class, 'index'])->name('branches.index');
    Route::get('/branches/create', [RestaurantBranchController::class, 'create'])->name('branches.create');
    Route::post('/branches', [RestaurantBranchController::class, 'store'])->name('branches.store');
    Route::get('/branches/{id}', [RestaurantBranchController::class, 'show'])->name('branches.show');
    Route::get('/branches/{id}/edit', [RestaurantBranchController::class, 'edit'])->name('branches.edit');
    Route::put('/branches/{id}', [RestaurantBranchController::class, 'update'])->name('branches.update');
    Route::delete('/branches/{id}', [RestaurantBranchController::class, 'destroy'])->name('branches.destroy');

    // Branch Employees Management
    Route::get('/employees', [BranchEmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [BranchEmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [BranchEmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{id}', [BranchEmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{id}/edit', [BranchEmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{id}', [BranchEmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/employees/{id}', [BranchEmployeeController::class, 'destroy'])->name('employees.destroy');

    // Reports
    Route::get('/reports', [ReportController::class, 'restaurantIndex'])->name('reports.index');
});

// Branch Employee Routes
Route::middleware(['auth', 'role:branch_employee'])->prefix('branch')->name('branch.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Orders Management
    Route::get('/orders', [OrderController::class, 'branchIndex'])->name('orders.index');
    Route::get('/orders-export', [OrderController::class, 'branchExport'])->name('orders.export');
    Route::get('/orders/create', [OrderController::class, 'branchCreate'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'branchStore'])->name('orders.store');
    Route::get('/orders/{id}', [OrderController::class, 'branchShow'])->name('orders.show');
    Route::get('/orders/{id}/edit', [OrderController::class, 'branchEdit'])->name('orders.edit');
    Route::put('/orders/{id}', [OrderController::class, 'branchUpdate'])->name('orders.update');
    Route::delete('/orders/{id}', [OrderController::class, 'branchDestroy'])->name('orders.destroy');

    // Reports
    Route::get('/reports', [ReportController::class, 'branchIndex'])->name('reports.index');
});

// Dashboard Profile Routes
Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/profile', [\App\Http\Controllers\Dashboard\Auth\ProfileController::class, 'showProfile'])->name('profile');
    Route::put('/profile', [\App\Http\Controllers\Dashboard\Auth\ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [\App\Http\Controllers\Dashboard\Auth\ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/test', [NotificationController::class, 'createTest'])->name('notifications.test');
});

Route::get('/dashboard/login', [LoginController::class, 'showLoginForm'])->name('login');
