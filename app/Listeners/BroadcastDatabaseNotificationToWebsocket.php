<?php

namespace App\Listeners;

use App\Events\SystemNotificationPushed;
use App\Models\User;
use App\Support\SafeBroadcast;
use Illuminate\Notifications\Events\NotificationSent;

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

        SafeBroadcast::safeDispatch(new SystemNotificationPushed($event->notifiable->id, $payload));
    }
}
