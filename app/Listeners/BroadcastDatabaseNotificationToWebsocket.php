<?php

namespace App\Listeners;

use App\Events\SystemNotificationPushed;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Log;

class BroadcastDatabaseNotificationToWebsocket
{
    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'database') {
            return;
        }

        if (! $event->notifiable instanceof User) {
            return;
        }

        $payload = $event->notification->toArray($event->notifiable);

        try {
            SystemNotificationPushed::dispatch($event->notifiable->id, $payload);
        } catch (BroadcastException $e) {
            Log::warning('Websocket broadcast for database notification failed.', [
                'user_id' => $event->notifiable->id,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
