<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Collection;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** Sends browser push messages to the site's installed/subscribed browsers. */
class WebPushService
{
    public static function enabled(): bool
    {
        return filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key'))
            && (string) setting('push_enabled', '1') === '1';
    }

    public static function toUser(User $user, string $title, string $body, ?string $url = null): int
    {
        return self::send(PushSubscription::where('user_id', $user->id)->get(), $title, $body, $url);
    }

    /** @param  iterable<int>  $userIds */
    public static function toUsers(iterable $userIds, string $title, string $body, ?string $url = null): int
    {
        return self::send(PushSubscription::whereIn('user_id', collect($userIds)->unique()->all())->get(), $title, $body, $url);
    }

    public static function toEveryone(string $title, string $body, ?string $url = null): int
    {
        $sent = 0;
        PushSubscription::query()->chunkById(200, function ($chunk) use (&$sent, $title, $body, $url) {
            $sent += self::send($chunk, $title, $body, $url);
        });

        return $sent;
    }

    /** @param  Collection<int, PushSubscription>  $subscriptions */
    public static function send(Collection $subscriptions, string $title, string $body, ?string $url = null): int
    {
        if ($subscriptions->isEmpty() || ! self::enabled()) {
            return 0;
        }

        $push = new WebPush(['VAPID' => [
            'subject' => config('services.webpush.subject'),
            'publicKey' => config('services.webpush.public_key'),
            'privateKey' => config('services.webpush.private_key'),
        ]], ['TTL' => 3600], 10);

        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'url' => $url ?: url('/'),
            'icon' => icon_url() ?: asset('favicon.svg'),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $byEndpoint = $subscriptions->keyBy('endpoint');
        foreach ($subscriptions as $sub) {
            $push->queueNotification(Subscription::create([
                'endpoint' => $sub->endpoint,
                'publicKey' => $sub->public_key,
                'authToken' => $sub->auth_token,
                'contentEncoding' => $sub->content_encoding,
            ]), $payload);
        }

        $sent = 0;
        $gone = [];
        foreach ($push->flush() as $report) {
            $endpoint = $report->getEndpoint();
            if ($report->isSuccess()) {
                $sent++;
            } elseif ($report->isSubscriptionExpired()) {
                $gone[] = $byEndpoint[$endpoint]->id ?? null;
            }
        }

        if ($gone = array_filter($gone)) {
            PushSubscription::whereIn('id', $gone)->delete();
        }
        if ($sent) {
            PushSubscription::whereIn('id', $subscriptions->pluck('id'))->whereNotIn('id', $gone)->update(['last_sent_at' => now()]);
        }

        return $sent;
    }
}
