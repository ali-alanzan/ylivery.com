<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Api\Delivery\LocationController as DeliveryLocationController;
use App\Http\Controllers\Api\Delivery\OrderController as DeliveryOrderController;
use App\Http\Controllers\Api\Delivery\StatusController as DeliveryStatusController;
use App\Http\Controllers\Api\FcmTokenController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderChatController;
use App\Http\Controllers\Api\StaticPageController;
use App\Http\Controllers\Api\SupportTicketController;
use Illuminate\Support\Facades\Route;

Route::get('pages/{slug}', [StaticPageController::class, 'show'])
    ->whereIn('slug', ['privacy-policy', 'about']);

Route::prefix('auth')->group(function (): void {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('verify-phone', [AuthController::class, 'verifyPhone']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('profile', [AuthController::class, 'profile']);
        Route::put('profile', [AuthController::class, 'editProfile']);
        Route::post('change-password', [AuthController::class, 'changePassword']);
        Route::delete('delete-account', [AuthController::class, 'deleteAccount']);
    });
});

Route::middleware(['auth:sanctum', 'role:customer'])->prefix('customer')->group(function (): void {
    Route::get('orders', [CustomerOrderController::class, 'index']);
    Route::post('orders', [CustomerOrderController::class, 'store']);
    Route::get('orders/statistics', [CustomerOrderController::class, 'statistics']);
    Route::get('orders/{orderId}', [CustomerOrderController::class, 'show']);
    Route::post('orders/{orderId}/cancel', [CustomerOrderController::class, 'cancel']);
    Route::post('orders/{orderId}/report-problem', [CustomerOrderController::class, 'reportProblem']);

    Route::get('orders/{orderId}/support/tickets', [SupportTicketController::class, 'forOrder']);

    Route::get('support/tickets', [SupportTicketController::class, 'index']);
    Route::post('support/tickets', [SupportTicketController::class, 'store']);
    Route::get('support/tickets/{ticketId}', [SupportTicketController::class, 'show']);
    Route::get('support/tickets/{ticketId}/messages', [SupportTicketController::class, 'messages']);
    Route::post('support/tickets/{ticketId}/messages', [SupportTicketController::class, 'storeMessage']);
});

Route::middleware('auth:sanctum')->prefix('notifications')->group(function (): void {
    Route::get('/', [NotificationController::class, 'index']);
    Route::post('read-all', [NotificationController::class, 'markAllRead']);
    Route::post('{id}/read', [NotificationController::class, 'markRead']);
});

Route::middleware('auth:sanctum')->prefix('device')->group(function (): void {
    Route::post('fcm-token', [FcmTokenController::class, 'store']);
    Route::delete('fcm-token', [FcmTokenController::class, 'destroy']);
});

Route::prefix('delivery')
    ->middleware(['auth:sanctum', 'role:delivery'])
    ->group(function (): void {
        Route::get('me', [DeliveryStatusController::class, 'me']);
        Route::post('status', [DeliveryStatusController::class, 'update']);
        Route::post('active/toggle', [DeliveryStatusController::class, 'toggleActive']);
        Route::get('statistics', [DeliveryStatusController::class, 'statistics']);
        Route::post('location', [DeliveryLocationController::class, 'update']);

        Route::get('orders', [DeliveryOrderController::class, 'index']);
        Route::get('orders/statistics', [DeliveryOrderController::class, 'statistics']);
        Route::get('orders/{orderId}', [DeliveryOrderController::class, 'show']);
        Route::post('orders/{orderId}/status', [DeliveryOrderController::class, 'updateStatus']);

        Route::get('orders/{orderId}/chat/messages', [OrderChatController::class, 'index']);
        Route::post('orders/{orderId}/chat/messages', [OrderChatController::class, 'store']);

        Route::get('orders/{orderId}/support/tickets', [SupportTicketController::class, 'forOrder']);

        Route::get('support/tickets', [SupportTicketController::class, 'index']);
        Route::post('support/tickets', [SupportTicketController::class, 'store']);
        Route::get('support/tickets/{ticketId}', [SupportTicketController::class, 'show']);
        Route::get('support/tickets/{ticketId}/messages', [SupportTicketController::class, 'messages']);
        Route::post('support/tickets/{ticketId}/messages', [SupportTicketController::class, 'storeMessage']);
    });

Route::middleware(['auth:sanctum', 'role:restaurant_manager,branch_employee'])
    ->prefix('restaurant')
    ->group(function (): void {
        Route::get('orders/{orderId}/chat/messages', [OrderChatController::class, 'index']);
        Route::post('orders/{orderId}/chat/messages', [OrderChatController::class, 'store']);
    });
