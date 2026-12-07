<?php

use App\Models\Customer;
use App\Models\PushSubscription;
use App\Services\Push\PushConfig;
use App\Services\Push\PushMessage;
use App\Services\Push\WebPushSender;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

function b64url(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

/** @return array{0: string, 1: string} [uncompressed public key, private d] */
function p256KeyPair(): array
{
    $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
    if ($config = PushConfig::windowsOpenSslConfig()) {
        $options['config'] = $config;
    }
    $ec = openssl_pkey_get_details(openssl_pkey_new($options))['ec'];
    $pad = fn ($b) => str_pad($b, 32, "\0", STR_PAD_LEFT);

    return ["\x04".$pad($ec['x']).$pad($ec['y']), $pad($ec['d'])];
}

it('encrypts the payload and maps 201 to ok and 410 to expired', function () {
    [$vapidPublic, $vapidPrivate] = p256KeyPair();
    config(['push.vapid.public_key' => b64url($vapidPublic), 'push.vapid.private_key' => b64url($vapidPrivate), 'push.vapid.subject' => 'mailto:shop@example.com']);

    $customer = Customer::query()->create(['name' => 'A', 'phone' => '0901000001']);
    $subs = collect(['https://push.example/ok', 'https://push.example/gone'])->map(function ($endpoint) use ($customer) {
        [$browserPublic] = p256KeyPair();

        return PushSubscription::query()->create([
            'subscriber_type' => $customer->getMorphClass(), 'subscriber_id' => $customer->id,
            'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
            'public_key' => b64url($browserPublic), 'auth_token' => b64url(random_bytes(16)),
        ]);
    });

    $history = [];
    $stack = HandlerStack::create(new MockHandler([new Response(201), new Response(410)]));
    $stack->push(Middleware::history($history));

    $results = (new WebPushSender(new Client(['handler' => $stack])))
        ->sendMany($subs->all(), new PushMessage('Tiền về', '1.500.000đ', '/m', 'transfer-1'));

    expect($results[$subs[0]->id]->ok)->toBeTrue()
        ->and($results[$subs[0]->id]->expired)->toBeFalse()
        ->and($results[$subs[1]->id]->ok)->toBeFalse()
        ->and($results[$subs[1]->id]->expired)->toBeTrue()
        ->and($history)->toHaveCount(2)
        ->and($history[0]['request']->getHeaderLine('Content-Encoding'))->toBe('aes128gcm')
        ->and($history[0]['request']->getHeaderLine('Authorization'))->toStartWith('vapid t=');
})->skip(PHP_OS_FAMILY === 'Windows' && ! getenv('OPENSSL_CONF'), 'Windows cần OPENSSL_CONF để web-push mã hóa payload');

it('isolates a device with a broken key so the others still get the message', function () {
    [$vapidPublic, $vapidPrivate] = p256KeyPair();
    config(['push.vapid.public_key' => b64url($vapidPublic), 'push.vapid.private_key' => b64url($vapidPrivate), 'push.vapid.subject' => 'mailto:shop@example.com']);

    $customer = Customer::query()->create(['name' => 'A', 'phone' => '0901000001']);
    $make = function (string $endpoint, string $publicKey) use ($customer) {
        return PushSubscription::query()->create([
            'subscriber_type' => $customer->getMorphClass(), 'subscriber_id' => $customer->id,
            'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
            'public_key' => $publicKey, 'auth_token' => b64url(random_bytes(16)),
        ]);
    };
    $broken = $make('https://push.example/broken', 'not-a-key');
    [$browserPublic] = p256KeyPair();
    $good = $make('https://push.example/good', b64url($browserPublic));

    $history = [];
    $stack = HandlerStack::create(new MockHandler([new Response(201)]));
    $stack->push(Middleware::history($history));

    $results = (new WebPushSender(new Client(['handler' => $stack])))
        ->sendMany([$broken, $good], new PushMessage('Tiền về', '1.500.000đ', '/m', 'transfer-1'));

    expect($results[$good->id]->ok)->toBeTrue()
        ->and($results[$broken->id]->ok)->toBeFalse()
        ->and($results[$broken->id]->expired)->toBeTrue()
        ->and($history)->toHaveCount(1);
})->skip(PHP_OS_FAMILY === 'Windows' && ! getenv('OPENSSL_CONF'), 'Windows cần OPENSSL_CONF để web-push mã hóa payload');