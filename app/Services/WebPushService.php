<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushService
{
    public function vapidPublicKey(): string
    {
        return (string) config('services.vapid.public');
    }

    public function isConfigured(): bool
    {
        return $this->vapidPublicKey() !== '' && (string) config('services.vapid.private') !== '';
    }

    public function sendToUser(User $user, string $title, string $body, string $url = '/'): void
    {
        $subscriptions = PushSubscription::where('user_id', $user->id)->get();

        foreach ($subscriptions as $sub) {
            $this->send($sub, $title, $body, $url);
        }
    }

    public function send(PushSubscription $sub, string $title, string $body, string $url = '/'): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => config('services.vapid.subject', 'mailto:admin@movedahouse.com'),
                    'publicKey' => $this->vapidPublicKey(),
                    'privateKey' => config('services.vapid.private'),
                ],
            ], ['TTL' => 3600]);

            $subscription = Subscription::create([
                'endpoint' => $sub->endpoint,
                'publicKey' => $sub->public_key,
                'authToken' => $sub->auth_token,
                'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
            ]);

            $payload = json_encode([
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'icon' => '/img/mdh-172x172.jpg',
            ]);

            $report = $webPush->sendOneNotification($subscription, $payload);

            if ($report->isSubscriptionExpired()) {
                $sub->delete();
            } elseif (! $report->isSuccess()) {
                Log::warning('Web push failed', ['endpoint' => Str::limit($sub->endpoint, 60), 'reason' => $report->getReason()]);
            }
        } catch (\Throwable $e) {
            Log::warning('Web push error: '.$e->getMessage());
        }
    }
}
