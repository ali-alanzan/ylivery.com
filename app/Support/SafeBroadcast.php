<?php

namespace App\Support;

use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\Log;

final class SafeBroadcast
{
    /**
     * Dispatch a broadcastable event without failing the caller when Reverb/Pusher is unreachable.
     */
    public static function safeDispatch(object $event): void
    {
        try {
            event($event);
        } catch (BroadcastException $e) {
            Log::warning('Realtime broadcast failed.', [
                'event' => $event::class,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
