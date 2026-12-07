<?php

namespace App\Services\Push;

use App\Models\PushSubscription;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;
use InvalidArgumentException;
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
                'subject' => PushConfig::subject(),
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
        $results = [];
        // Mã hóa xảy ra trong flush() cho cả lô: gửi từng máy một để một máy khóa hỏng
        // không làm hỏng các máy khác.
        foreach ($subs as $sub) {
            if (! PushSubscription::isValidPublicKey($sub->public_key) || ! PushSubscription::isValidAuthToken($sub->auth_token)) {
                $results[$sub->id] = new PushResult(false, true); // dữ liệu hỏng → xóa đăng ký

                continue;
            }

            try {
                $webPush->queueNotification(Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]), $payload);
                foreach ($webPush->flush() as $report) {
                    $results[$sub->id] = new PushResult($report->isSuccess(), $report->isSubscriptionExpired());
                }
            } catch (InvalidArgumentException $e) {
                // Khóa của đăng ký không dùng được (vd. không nằm trên đường cong) → xóa.
                $results[$sub->id] = new PushResult(false, true);
            } catch (Throwable $e) {
                // Lỗi phía server (cấu hình, OpenSSL…): không xóa đăng ký.
                report($e);
                $results[$sub->id] = new PushResult(false, false);
            }
        }

        return $results;
    }
}
