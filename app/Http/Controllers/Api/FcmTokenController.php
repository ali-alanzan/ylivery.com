<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RegisterFcmTokenRequest;
use App\Models\DeviceFcmToken;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class FcmTokenController extends Controller
{
    /**
     * Register or refresh the device FCM token (call on each app open).
     */
    public function store(RegisterFcmTokenRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();

        $attributes = [
            'user_id' => $user->id,
            'platform' => $validated['platform'] ?? null,
            'device_id' => $validated['device_id'] ?? null,
            'last_used_at' => now(),
        ];

        $deviceToken = DeviceFcmToken::query()
            ->where('token', $validated['fcm_token'])
            ->first();

        if ($deviceToken) {
            DeviceFcmToken::query()
                ->whereKey($deviceToken->id)
                ->update($attributes);

            $deviceToken->refresh();
        } else {
            $deviceToken = DeviceFcmToken::query()->create([
                'token' => $validated['fcm_token'],
                ...$attributes,
            ]);
        }

        if ($validated['device_id'] ?? null) {
            DeviceFcmToken::query()
                ->where('user_id', $user->id)
                ->where('device_id', $validated['device_id'])
                ->where('id', '!=', $deviceToken->id)
                ->delete();
        }

        return ApiResponse::success([
            'id' => $deviceToken->id,
            'platform' => $deviceToken->platform,
            'device_id' => $deviceToken->device_id,
            'last_used_at' => $deviceToken->last_used_at,
        ], __('FCM token registered successfully.'));
    }

    /**
     * Remove the current device token (optional, e.g. on logout).
     */
    public function destroy(Request $request)
    {
        $validated = $request->validate([
            'fcm_token' => ['required_without:device_id', 'string', 'min:20', 'max:512'],
            'device_id' => ['required_without:fcm_token', 'string', 'max:255'],
        ]);

        $query = DeviceFcmToken::query()->where('user_id', $request->user()->id);

        if (! empty($validated['fcm_token'])) {
            $query->where('token', $validated['fcm_token']);
        }

        if (! empty($validated['device_id'])) {
            $query->where('device_id', $validated['device_id']);
        }

        $deleted = $query->delete();

        if ($deleted === 0) {
            return ApiResponse::error(__('FCM token not found.'), 404);
        }

        return ApiResponse::success(null, __('FCM token removed successfully.'));
    }
}
