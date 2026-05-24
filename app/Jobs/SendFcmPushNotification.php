<?php

namespace App\Jobs;

use App\Models\DeviceFcmToken;
use App\Models\User;
use App\Services\FirebaseCloudMessagingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendFcmPushNotification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public int $userId,
        public string $title,
        public string $body,
        public array $data = [],
    ) {}

    public function handle(FirebaseCloudMessagingService $fcm): void
    {
        if (! $fcm->isConfigured()) {
            return;
        }

        $user = User::query()->find($this->userId);

        if (! $user) {
            return;
        }

        $tokens = DeviceFcmToken::query()
            ->where('user_id', $user->id)
            ->get();

        $fcm->sendToMany($tokens, $this->title, $this->body, $this->data);
    }
}
