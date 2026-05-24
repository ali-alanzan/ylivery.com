<?php

namespace App\Services;

use App\Models\DeviceFcmToken;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FirebaseCloudMessagingService
{
    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const FCM_SEND_URL = 'https://fcm.googleapis.com/v1/projects/%s/messages:send';

    public function isConfigured(): bool
    {
        return $this->credentialsPath() !== null && $this->projectId() !== null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function sendToToken(string $token, string $title, string $body, array $data = []): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $response = $this->sendRequest($token, $title, $body, $data);

        if ($response->successful()) {
            return true;
        }

        $this->handleFailedDelivery($token, $response);

        return false;
    }

    /**
     * @param  Collection<int, DeviceFcmToken>  $deviceTokens
     * @param  array<string, mixed>  $data
     */
    public function sendToMany(Collection $deviceTokens, string $title, string $body, array $data = []): void
    {
        if (! $this->isConfigured() || $deviceTokens->isEmpty()) {
            return;
        }

        foreach ($deviceTokens as $deviceToken) {
            $this->sendToToken($deviceToken->token, $title, $body, $data);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function sendRequest(string $token, string $title, string $body, array $data): Response
    {
        $accessToken = $this->accessToken();
        $url = sprintf(self::FCM_SEND_URL, $this->projectId());

        return Http::withToken($accessToken)
            ->acceptJson()
            ->post($url, [
                'message' => $this->buildMessage($token, $title, $body, $data),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildMessage(string $token, string $title, string $body, array $data): array
    {
        $sound = (string) config('firebase.sound', 'default');
        $channelId = (string) config('firebase.android_channel_id', 'high_importance');

        return [
            'token' => $token,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => $this->stringifyData($data),
            'android' => [
                'priority' => 'HIGH',
                'notification' => [
                    'sound' => $sound,
                    'channel_id' => $channelId,
                    'default_sound' => true,
                    'notification_priority' => 'PRIORITY_HIGH',
                ],
            ],
            'apns' => [
                'headers' => [
                    'apns-priority' => '10',
                ],
                'payload' => [
                    'aps' => [
                        'sound' => $sound,
                        'alert' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * FCM data keys and values must be strings.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    public function stringifyData(array $data): array
    {
        $stringified = [];

        foreach ($data as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $stringified[(string) $key] = (string) ($value ?? '');

                continue;
            }

            $stringified[(string) $key] = json_encode($value, JSON_THROW_ON_ERROR);
        }

        return $stringified;
    }

    private function accessToken(): string
    {
        return Cache::remember('firebase.fcm.access_token', 50 * 60, function (): string {
            $credentials = $this->credentials();

            $now = time();
            $jwt = $this->encodeJwt([
                'iss' => $credentials['client_email'],
                'sub' => $credentials['client_email'],
                'aud' => self::OAUTH_TOKEN_URL,
                'iat' => $now,
                'exp' => $now + 3600,
            ], $credentials['private_key']);

            $response = Http::asForm()->post(self::OAUTH_TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            $response->throw();

            return (string) $response->json('access_token');
        });
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function encodeJwt(array $claims, string $privateKey): string
    {
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $payload = $this->base64UrlEncode(json_encode($claims, JSON_THROW_ON_ERROR));
        $unsigned = $header.'.'.$payload;

        $signature = '';
        openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        return $unsigned.'.'.$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function handleFailedDelivery(string $token, Response $response): void
    {
        $errorCode = (string) data_get($response->json(), 'error.details.0.errorCode');
        $status = (string) data_get($response->json(), 'error.status');

        if (in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)
            || Str::contains(strtolower($response->body()), ['not found', 'unregistered', 'invalid registration'])) {
            DeviceFcmToken::query()->where('token', $token)->delete();
        }

        Log::warning('FCM delivery failed', [
            'token_prefix' => substr($token, 0, 12),
            'status' => $status,
            'error_code' => $errorCode,
            'http_status' => $response->status(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function credentials(): array
    {
        $path = $this->credentialsPath();

        if ($path === null || ! is_readable($path)) {
            throw new \RuntimeException('Firebase credentials file is missing or unreadable.');
        }

        $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded) || empty($decoded['private_key']) || empty($decoded['client_email'])) {
            throw new \RuntimeException('Firebase credentials file is invalid.');
        }

        return $decoded;
    }

    private function credentialsPath(): ?string
    {
        $configured = config('firebase.credentials');

        if (! is_string($configured) || $configured === '') {
            return null;
        }

        if (str_starts_with($configured, '/')) {
            return $configured;
        }

        return base_path($configured);
    }

    private function projectId(): ?string
    {
        $configured = config('firebase.project_id');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        if ($this->credentialsPath() === null || ! is_readable((string) $this->credentialsPath())) {
            return null;
        }

        try {
            return (string) ($this->credentials()['project_id'] ?? '');
        } catch (\Throwable) {
            return null;
        }
    }
}
