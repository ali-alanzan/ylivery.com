<?php

namespace App\Services;

use App\Mail\DeliveryPasswordUpdatedMail;
use App\Models\Delivery;
use App\Models\DeliveryActiveSession;
use App\Repositories\DeliveryRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class DeliveryService
{
    protected DeliveryRepository $deliveryRepository;

    protected UserService $userService;

    public function __construct(DeliveryRepository $deliveryRepository, UserService $userService)
    {
        $this->deliveryRepository = $deliveryRepository;
        $this->userService = $userService;
    }

    public function getAllDeliveries()
    {
        return $this->deliveryRepository->all();
    }

    public function getDeliveryForUser(int $userId): ?Delivery
    {
        return $this->deliveryRepository->findByUserId($userId);
    }

    public function getDeliveryWithActiveOrdersCountForUser(int $userId): ?Delivery
    {
        return $this->deliveryRepository->findByUserIdWithActiveOrdersCount($userId);
    }

    public function getPaginatedDeliveries(int $perPage = 15)
    {
        return $this->deliveryRepository->paginate($perPage);
    }

    public function createDelivery(array $data): Delivery
    {
        return DB::transaction(function () use ($data) {
            // Create the underlying user for this delivery profile
            $user = $this->userService->createUser($data);

            // Generate next serial starting at 1000
            $nextSerial = (int) (Delivery::max('serial') ?? 999) + 1;

            // Normalize delivery booleans
            $deliveryData = [
                'serial' => $nextSerial,
                'user_id' => $user->id,
                'restaurant_branch_id' => $data['branch_id'] ?? null,
                'vehicle_type' => $data['vehicle_type'],
                'vehicle_number' => $data['vehicle_number'],
                'wallet_balance' => $data['wallet_balance'] ?? 0,
                'delivery_fee_per_order' => $data['delivery_fee_per_order'] ?? 0,
                'wallet_visible' => isset($data['wallet_visible']) ? (bool) $data['wallet_visible'] : true,
                'status' => $data['status'] ?? 'available',
                'is_active' => isset($data['is_active']) ? (bool) $data['is_active'] : false,
                'is_online' => isset($data['is_online']) ? (bool) $data['is_online'] : false,
                'national_id' => $data['national_id'] ?? null,
                'national_exp_date' => $data['national_exp_date'] ?? null,
                'nationality' => $data['nationality'] ?? null,
                'type' => $data['type'] ?? null,
                'sponsor_name' => $data['sponsor_name'] ?? null,
            ];

            return $this->deliveryRepository->create($deliveryData);
        });
    }

    public function updateDelivery(Delivery $delivery, array $data): Delivery
    {
        return DB::transaction(function () use ($delivery, $data) {
            $plainPassword = $data['password'] ?? null;

            // Update the underlying user
            $userData = $data;

            // If password is null, don't update it
            if (empty($userData['password'])) {
                unset($userData['password'], $userData['password_confirmation']);
            }

            $this->userService->updateUser($delivery->user, $userData);

            // Normalize delivery booleans and fields
            $deliveryData = [
                'restaurant_branch_id' => $data['branch_id'] ?? $delivery->restaurant_branch_id,
                'vehicle_type' => $data['vehicle_type'],
                'vehicle_number' => $data['vehicle_number'],
                'wallet_balance' => $data['wallet_balance'] ?? $delivery->wallet_balance,
                'delivery_fee_per_order' => $data['delivery_fee_per_order'] ?? $delivery->delivery_fee_per_order,
                'wallet_visible' => isset($data['wallet_visible']) ? (bool) $data['wallet_visible'] : $delivery->wallet_visible,
                'status' => $data['status'] ?? $delivery->status,
                'is_active' => isset($data['is_active']) ? (bool) $data['is_active'] : $delivery->is_active,
                'is_online' => isset($data['is_online']) ? (bool) $data['is_online'] : $delivery->is_online,
                'national_id' => $data['national_id'] ?? $delivery->national_id,
                'national_exp_date' => $data['national_exp_date'] ?? $delivery->national_exp_date,
                'nationality' => $data['nationality'] ?? $delivery->nationality,
                'type' => $data['type'] ?? $delivery->type,
                'sponsor_name' => $data['sponsor_name'] ?? $delivery->sponsor_name,
            ];

            $updatedDelivery = $this->deliveryRepository->update($delivery, $deliveryData);

            if ($plainPassword !== null && $delivery->user?->email) {
                Mail::to($delivery->user->email)->send(
                    new DeliveryPasswordUpdatedMail($delivery->user, $plainPassword)
                );
            }

            return $updatedDelivery;
        });
    }

    public function resetDeliveryPasswordAndNotify(Delivery $delivery): void
    {
        $plainPassword = (string) random_int(100000, 999999);

        $this->userService->updateUser($delivery->user, [
            'name' => $delivery->user->name,
            'email' => $delivery->user->email,
            'phone' => $delivery->user->phone,
            'is_active' => $delivery->user->is_active,
            'is_verified' => $delivery->user->is_verified,
            'role' => $delivery->user->role,
            'password' => $plainPassword,
        ]);

        if ($delivery->user?->email) {
            Mail::to($delivery->user->email)->send(
                new DeliveryPasswordUpdatedMail($delivery->user, $plainPassword)
            );
        }
    }

    public function deleteDelivery(Delivery $delivery): bool
    {
        return $this->deliveryRepository->delete($delivery);
    }

    public function updateStatus(Delivery $delivery, array $data): Delivery
    {
        $payload = [];

        if (array_key_exists('status', $data) && $data['status'] !== null) {
            $payload['status'] = $data['status'];
        }

        if (array_key_exists('is_online', $data) && $data['is_online'] !== null) {
            $payload['is_online'] = (bool) $data['is_online'];
        }

        if ($payload === []) {
            return $delivery;
        }

        return $this->deliveryRepository->update($delivery, $payload);
    }

    /**
     * Flip delivery profile active (accepting work) vs inactive. Active time is tracked for statistics.
     */
    public function toggleActiveStatus(Delivery $delivery): Delivery
    {
        return DB::transaction(function () use ($delivery) {
            $delivery->refresh();

            $willBeActive = ! $delivery->is_active;

            if ($delivery->is_active && ! $willBeActive) {
                $this->closeOpenActiveSession($delivery);
            } elseif (! $delivery->is_active && $willBeActive) {
                $this->openActiveSession($delivery);
            }

            return $this->deliveryRepository->update($delivery, [
                'is_active' => $willBeActive,
            ]);
        });
    }

    /**
     * @return array{
     *     is_active: bool,
     *     active_hours_today: float,
     *     active_hours_by_day: array<int, array{date: string, hours: float}>
     * }
     */
    public function getStatisticsForDelivery(Delivery $delivery, int $days = 7): array
    {
        $days = max(1, min(90, $days));

        $delivery->refresh();

        $today = Carbon::today();
        $startDate = $today->copy()->subDays($days - 1)->startOfDay();

        $sessions = DeliveryActiveSession::query()
            ->where('delivery_id', $delivery->id)
            ->where('started_at', '<=', $today->copy()->endOfDay())
            ->where(function ($q) use ($startDate): void {
                $q->whereNull('ended_at')
                    ->orWhere('ended_at', '>=', $startDate);
            })
            ->orderBy('started_at')
            ->get();

        $activeHoursByDay = [];
        for ($d = $startDate->copy(); $d->lte($today); $d->addDay()) {
            $hours = round($this->activeSecondsInCalendarDay($sessions, $d) / 3600, 2);
            $activeHoursByDay[] = [
                'date' => $d->toDateString(),
                'hours' => $hours,
            ];
        }

        $todayKey = $today->toDateString();
        $todayHours = 0.0;
        foreach ($activeHoursByDay as $row) {
            if ($row['date'] === $todayKey) {
                $todayHours = $row['hours'];
                break;
            }
        }

        return [
            'is_active' => (bool) $delivery->is_active,
            'active_hours_today' => $todayHours,
            'active_hours_by_day' => $activeHoursByDay,
        ];
    }

    private function closeOpenActiveSession(Delivery $delivery): void
    {
        DeliveryActiveSession::query()
            ->where('delivery_id', $delivery->id)
            ->whereNull('ended_at')
            ->update(['ended_at' => now()]);
    }

    private function openActiveSession(Delivery $delivery): void
    {
        $this->closeOpenActiveSession($delivery);

        DeliveryActiveSession::create([
            'delivery_id' => $delivery->id,
            'started_at' => now(),
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, DeliveryActiveSession>  $sessions
     */
    private function activeSecondsInCalendarDay($sessions, Carbon $day): int
    {
        $dayStart = $day->copy()->startOfDay();
        $dayEnd = $day->copy()->endOfDay();
        $seconds = 0;

        foreach ($sessions as $session) {
            $sessionEnd = $session->ended_at ?? Carbon::now();
            $overlapStart = $session->started_at->max($dayStart);
            $overlapEnd = $sessionEnd->min($dayEnd);
            if ($overlapEnd->gt($overlapStart)) {
                $seconds += $overlapStart->diffInSeconds($overlapEnd);
            }
        }

        return $seconds;
    }

    public function getDeliveryById(int $id): ?Delivery
    {
        return $this->deliveryRepository->findById($id);
    }

    public function updateLocation(Delivery $delivery, float $latitude, float $longitude): Delivery
    {
        $delivery->latitude = $latitude;
        $delivery->longitude = $longitude;
        $delivery->location_updated_at = now();
        $delivery->save();

        return $delivery->fresh();
    }
}
