<?php

namespace App\Services;

use App\Models\PushDevice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends push notifications to the store apps through Firebase Cloud Messaging
 * (which relays to Apple for iPhones). Does nothing without
 * FIREBASE_CREDENTIALS, the path to the service-account JSON file.
 * Failures are swallowed: an action never fails because a push could not go.
 */
class Fcm
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /** @var array{project_id: string, client_email: string, private_key: string, token_uri: string}|null|false */
    private array|null|false $account = false;

    public function enabled(): bool
    {
        return $this->account() !== null;
    }

    /**
     * Returns false when the token is no longer valid and was forgotten.
     */
    public function send(PushDevice $device, string $title, string $body, string $url): bool
    {
        $account = $this->account();

        if ($account === null) {
            return true;
        }

        try {
            $response = Http::timeout(5)
                ->withToken($this->accessToken($account))
                ->post("https://fcm.googleapis.com/v1/projects/{$account['project_id']}/messages:send", [
                    'message' => [
                        'token' => $device->token,
                        'notification' => ['title' => $title, 'body' => $body],
                        'data' => ['url' => $url],
                        'android' => ['priority' => 'HIGH'],
                        'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
                    ],
                ]);

            // The app was uninstalled or the token rotated: forget the device.
            if ($response->status() === 404 || $response->json('error.details.0.errorCode') === 'UNREGISTERED') {
                $device->delete();

                return false;
            }

            if ($response->failed()) {
                Log::warning('Push refused by Firebase', ['status' => $response->status(), 'error' => $response->json('error.message')]);
            }
        } catch (Throwable $e) {
            Log::warning('Push could not be sent', ['error' => $e->getMessage()]);
        }

        return true;
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string, token_uri: string}  $account
     */
    private function accessToken(array $account): string
    {
        return Cache::remember('fcm.access_token.'.md5($account['client_email']), 3000, function () use ($account): string {
            $now = time();
            $segments = [
                $this->base64Url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                $this->base64Url((string) json_encode([
                    'iss' => $account['client_email'],
                    'scope' => self::SCOPE,
                    'aud' => $account['token_uri'],
                    'iat' => $now,
                    'exp' => $now + 3600,
                ])),
            ];

            openssl_sign(implode('.', $segments), $signature, $account['private_key'], OPENSSL_ALGO_SHA256);
            $segments[] = $this->base64Url((string) $signature);

            return (string) Http::timeout(5)->asForm()->post($account['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => implode('.', $segments),
            ])->throw()->json('access_token');
        });
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string, token_uri: string}|null
     */
    private function account(): ?array
    {
        if ($this->account !== false) {
            return $this->account;
        }

        $path = (string) config('services.firebase.credentials');
        $json = $path !== '' && is_readable($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($json) || ! isset($json['project_id'], $json['client_email'], $json['private_key'])) {
            return $this->account = null;
        }

        return $this->account = [
            'project_id' => (string) $json['project_id'],
            'client_email' => (string) $json['client_email'],
            'private_key' => (string) $json['private_key'],
            'token_uri' => (string) ($json['token_uri'] ?? 'https://oauth2.googleapis.com/token'),
        ];
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
