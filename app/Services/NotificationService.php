<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderStatusUpdatedNotification;

class NotificationService
{
    /**
     * Notify relevant users about a newly created order.
     */
    public function notifyNewOrder(Order $order): void
    {
        // Restaurant manager(s)
        /** @var \Illuminate\Database\Eloquent\Collection<int, User> $restaurantManagers */
        $restaurantManagers = User::query()
            ->where('role', 'restaurant_manager')
            ->where('restaurant_id', $order->restaurant_id)
            ->get();

        foreach ($restaurantManagers as $manager) {
            $manager->notify(new NewOrderNotification($order));
        }

        // Branch employees
        /** @var \Illuminate\Database\Eloquent\Collection<int, User> $branchEmployees */
        $branchEmployees = User::query()
            ->where('role', 'branch_employee')
            ->where('restaurant_branch_id', $order->restaurant_branch_id)
            ->get();

        foreach ($branchEmployees as $employee) {
            $employee->notify(new NewOrderNotification($order));
        }

        // Assigned delivery driver (if any)
        if ($order->delivery && $order->delivery->user) {
            $order->delivery->user->notify(new NewOrderNotification($order));
        }
    }

    /**
     * Notify relevant users about an order status update.
     */
    public function notifyOrderStatusUpdated(Order $order, string $oldStatus, string $newStatus): void
    {
        $notification = new OrderStatusUpdatedNotification($order, $oldStatus, $newStatus);

        // Restaurant manager(s)
        /** @var \Illuminate\Database\Eloquent\Collection<int, User> $restaurantManagers */
        $restaurantManagers = User::query()
            ->where('role', 'restaurant_manager')
            ->where('restaurant_id', $order->restaurant_id)
            ->get();

        foreach ($restaurantManagers as $manager) {
            $manager->notify($notification);
        }

        // Branch employees
        /** @var \Illuminate\Database\Eloquent\Collection<int, User> $branchEmployees */
        $branchEmployees = User::query()
            ->where('role', 'branch_employee')
            ->where('restaurant_branch_id', $order->restaurant_branch_id)
            ->get();

        foreach ($branchEmployees as $employee) {
            $employee->notify($notification);
        }

        // Assigned delivery driver (if any)
        if ($order->delivery && $order->delivery->user) {
            $order->delivery->user->notify($notification);
        }

        // Mobile app customer (order owner)
        if ($order->user_id) {
            $customer = User::query()->find($order->user_id);
            if ($customer) {
                $customer->notify($notification);
            }
        }
    }
}
