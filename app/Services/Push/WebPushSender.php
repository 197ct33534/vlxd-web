<?php

namespace App\Services\Push;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;
use Throwable;

class WebPushSender implements PushSender
{
    /** @param ClientInterface|null $client chỉ truyền trong test; mặc định Guzzle với timeout push.timeout */
    public function __construct(private readonly ?ClientInterface $client = null)
    {
    }

    public function sendMany(array $subs, PushMessage $message): array
    {
        if ($subs === []) {
            return [];
        }

        $timeout = (int) config('push.timeout', 5);
        $factory = new HttpFactory;
        $webPush = new WebPush(
            ['VAPID' => [
                'subject' => (string) config('push.vapid.subject'),
                'publicKey' => (string) config('push.vapid.public_key'),
                'privateKey' => (string) config('push.vapid.private_key'),
            ]],
            ['TTL' => 86400, 'urgency' => 'normal'],
            $this->client ?? new Client(['timeout' => $timeout, 'connect_timeout' => $timeout]),
            $factory,
            $factory,
        );
        $webPush->setReuseVAPIDHeaders(true);

        $payload = json_encode($message->toArray(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $idsByEndpoint = [];
        foreach ($subs as $sub) {
            try {
                $webPush->queueNotification(Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]), $payload);
                $idsByEndpoint[$sub->endpoint][] = $sub->id;
            } catch (Throwable $e) {
                report($e);
            }
        }

        $results = [];
        foreach ($webPush->flush() as $report) {
            try {
                $result = new PushResult($report->isSuccess(), $report->isSubscriptionExpired());
                foreach ($idsByEndpoint[$report->getEndpoint()] ?? [] as $id) {
                    $results[$id] = $result;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $results;
    }
}
