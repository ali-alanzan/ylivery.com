<?php

namespace App\Listeners;

use App\Jobs\SendFcmPushNotification;
use App\Models\User;
use App\Services\FirebaseCloudMessagingService;
use Illuminate\Notifications\Events\NotificationSent;

class SendFcmOnDatabaseNotification
{
    public function __construct(
        protected FirebaseCloudMessagingService $fcm,
    ) {}

    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'database') {
            return;
        }

        if (! $event->notifiable instanceof User) {
            return;
        }

        if (! $this->fcm->isConfigured()) {
            return;
        }

        if (! method_exists($event->notification, 'toArray')) {
            return;
        }

        /** @var array<string, mixed> $payload */
        $payload = $event->notification->toArray($event->notifiable);
        $body = (string) ($payload['message'] ?? '');

        if ($body === '') {
            return;
        }

        SendFcmPushNotification::dispatch(
            $event->notifiable->id,
            (string) config('app.name'),
            $body,
            $payload,
        );
    }
}
