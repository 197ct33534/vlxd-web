<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.turnstile.site_key' => null,
        'services.turnstile.secret_key' => null,
        'services.telegram.bot_token' => null,
        'zalo.bot_token' => null,
    ]);
    Http::preventStrayRequests();
});

it('delivers quotes independently to both shop chats', function (string $offline) {
    config([
        'services.telegram.bot_token' => 'fake',
        'services.telegram.chat_id' => 'shop',
        'zalo.bot_token' => 'test',
        'zalo.quote_chat_id' => 'abc123',
    ]);
    $attempts = [];
    Http::fake(function ($request) use (&$attempts, $offline) {
        $host = parse_url($request->url(), PHP_URL_HOST);
        $attempts[$host][] = $request;
        if ($host === $offline) {
            throw new ConnectionException();
        }
        return Http::response(['ok' => true]);
    });
    $this->post(route('landing.quote-request'), ['phone' => '0909123456', 'message' => 'Cát & đá'])
        ->assertSessionHas('quote_request_success');
    $this->assertDatabaseCount('quote_requests', 1);
    expect($attempts['api.telegram.org'])->toHaveCount(1);
    expect($attempts['bot-api.zaloplatforms.com'])->toHaveCount(1);
    $zalo = $attempts['bot-api.zaloplatforms.com'][0];
    expect($zalo->url())->toBe('https://bot-api.zaloplatforms.com/bottest/sendMessage');
    expect($zalo['chat_id'])->toBe('abc123');
    expect($zalo['text'])->toContain('0909123456', 'Cát & đá');
})->with(['', 'api.telegram.org', 'bot-api.zaloplatforms.com']);

it('saves quote details for admins when notifications are unavailable', function () {
    $quote = ['customer_name' => 'Khách A', 'phone' => '0909123456', 'message' => '20 bao xi măng'];
    $this->post(route('landing.quote-request'), $quote)->assertSessionHas('quote_request_success');
    $this->assertDatabaseHas('quote_requests', $quote);
    $this->get('/')->assertDontSee($quote['message']);
    actingAsAdmin();
    $this->get(route('store-settings.edit'))->assertSee($quote['customer_name'])->assertSee($quote['message']);
});

it('escapes customer input for Telegram and keeps phone-only submissions valid', function () {
    config(['services.telegram.bot_token' => 'fake', 'services.telegram.chat_id' => 'test']);
    Http::fake(['*' => Http::response([], 503)]);
    $this->post(route('landing.quote-request'), [
        'customer_name' => 'A & B', 'phone' => '0909123456', 'message' => '<gạch>',
    ])->assertSessionHas('quote_request_success');
    Http::assertSent(fn ($request) => str_contains($request['text'], 'A &amp; B')
        && str_contains($request['text'], '&lt;gạch&gt;'));
    $this->post(route('landing.quote-request'), ['phone' => '0909123456'])->assertSessionHasNoErrors();
    $this->post(route('landing.quote-request'), ['phone' => '123'])->assertSessionHasErrors('phone');
    $this->assertDatabaseCount('quote_requests', 2);
});

it('shows registered business details and the quote form on each theme', function () {
    actingAsAdmin();
    $this->put(route('store-settings.update'), [
        'name' => 'Cửa hàng A', 'legal_name' => 'Công ty A', 'tax_code' => '0123456789-001',
    ])->assertSessionHasNoErrors();
    foreach (array_keys(config('site.themes')) as $theme) {
        $this->get('/?theme='.$theme)->assertOk()->assertSee('Công ty A')->assertSee('0123456789-001')
            ->assertSee('Họ tên khách hàng')->assertSee('name="message"', false);
    }
});

it('limits each IP to five quote attempts in ten minutes', function () {
    $url = route('landing.quote-request');
    foreach (range(1, 5) as $i) {
        $this->post($url, ['phone' => '090912345'.$i])->assertSessionHas('quote_request_success');
    }
    $this->postJson($url, ['phone' => '0909123456'])->assertStatus(429)->assertHeader('Retry-After');
    $this->post($url, ['phone' => '0909123456'])->assertSessionHasErrors('quote')->assertSessionHasInput('phone');
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.2'])->post($url, ['phone' => '0909123457'])
        ->assertSessionHas('quote_request_success');
    $this->travel(10)->minutes();
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post($url, ['phone' => '0909123456'])
        ->assertSessionHas('quote_request_success');
    $this->assertDatabaseCount('quote_requests', 7);
});

it('limits the same phone across networks and spelling variants for fifteen minutes', function () {
    $url = route('landing.quote-request');
    foreach (['0909.123.456', '+84 909 123 456', '0909123456'] as $i => $phone) {
        $this->post($url, ['phone' => $phone, 'message' => 'Gạch '.$i])->assertSessionHas('quote_request_success');
    }
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.2']);
    $this->travel(14)->minutes();
    $this->post($url, ['phone' => '909123456'])->assertSessionHasErrors('phone');
    $this->assertDatabaseCount('quote_requests', 3);
    $this->travel(1)->minute();
    $this->post($url, ['phone' => '0909123456'])->assertSessionHas('quote_request_success');
    $this->assertDatabaseCount('quote_requests', 4);
});

it('blocks duplicate messages per phone for five minutes without notifying twice', function () {
    config(['services.telegram.bot_token' => 'fake', 'services.telegram.chat_id' => 'test']);
    Http::fake(['api.telegram.org/*' => Http::response()]);
    $url = route('landing.quote-request');
    $input = ['phone' => '0909123456', 'message' => 'Cát xây'];
    $this->post($url, $input)->assertSessionHas('quote_request_success');
    $this->travel(299)->seconds();
    $this->post($url, ['phone' => '+84909123456', 'message' => "CÁT \n XÂY", 'customer_name' => 'A'])
        ->assertSessionHasErrors('message');
    Http::assertSentCount(1);
    $this->post($url, ['phone' => '0909123457', 'message' => 'Cát xây'])->assertSessionHas('quote_request_success');
    $this->travel(1)->second();
    $this->post($url, $input)->assertSessionHas('quote_request_success');
    $this->assertDatabaseCount('quote_requests', 3);
    Http::assertSentCount(3);
});

it('rejects simultaneous requests and duplicate phone-only quotes', function () {
    $lock = Cache::lock('landing-quote:'.hash_hmac('sha256', '909123456', config('app.key')).':lock', 10);
    $input = ['phone' => '0909123456'];
    $url = route('landing.quote-request');
    $lock->get(fn () => $this->post($url, $input)->assertSessionHasErrors('phone'));
    $this->post($url, $input)->assertSessionHas('quote_request_success');
    $this->post($url, $input)->assertSessionHasErrors('message');
    $this->assertDatabaseCount('quote_requests', 1);
});

describe('Turnstile', function () {
    beforeEach(function () {
        config([
            'services.turnstile.site_key' => 'public-widget',
            'services.turnstile.secret_key' => 'private-widget',
            'services.telegram.bot_token' => 'fake',
            'services.telegram.chat_id' => 'test',
        ]);
        $this->quote = ['phone' => '0909123456', 'cf-turnstile-response' => 'token-value'];
        $this->verifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
        $this->valid = ['success' => true, 'hostname' => request()->getHost(), 'action' => 'quote_request'];
    });

    it('renders only the public key and verifies the token before saving and notifying', function () {
        $this->get('/')->assertOk()->assertSee('data-sitekey="public-widget"', false)
            ->assertSee('data-action="quote_request"', false)->assertDontSee('private-widget');
        Http::fake([$this->verifyUrl => Http::response($this->valid), 'api.telegram.org/*' => Http::response()]);
        $this->post(route('landing.quote-request'), $this->quote)->assertSessionHas('quote_request_success');
        Http::assertSent(fn ($request) => $request->url() === $this->verifyUrl
            && $request['secret'] === 'private-widget' && $request['response'] === 'token-value'
            && $request['remoteip'] === '127.0.0.1');
        Http::assertSentCount(2);
        $this->assertDatabaseCount('quote_requests', 1);
    });

    it('rejects missing, malformed and oversized tokens and incomplete configuration locally', function () {
        Http::fake();
        foreach ([null, ['bad'], str_repeat('a', 2049)] as $token) {
            $this->post(route('landing.quote-request'), ['phone' => '0909123456', 'cf-turnstile-response' => $token])
                ->assertSessionHasErrors('captcha');
        }
        config(['services.turnstile.secret_key' => null]);
        $this->post(route('landing.quote-request'), $this->quote)->assertSessionHasErrors('captcha');
        Http::assertNothingSent();
        $this->assertDatabaseCount('quote_requests', 0);
    });

    it('rejects failed verification without saving, flashing tokens or sending Telegram', function (array $changes, int $status) {
        Http::fake([$this->verifyUrl => Http::response(array_replace($this->valid, $changes), $status)]);
        $this->post(route('landing.quote-request'), $this->quote)->assertSessionHasErrors('captcha')
            ->assertSessionHasInput('phone', $this->quote['phone'])->assertSessionMissing('_old_input.cf-turnstile-response');
        Http::assertSentCount(1);
        $this->assertDatabaseCount('quote_requests', 0);
    })->with([
        [['success' => false, 'error-codes' => ['timeout-or-duplicate']], 200],
        [['hostname' => 'other.example'], 200],
        [['action' => 'login'], 200],
        [[], 503],
    ]);

    it('blocks requests while verification cannot connect', function () {
        Http::fake(fn () => throw new ConnectionException());
        $this->post(route('landing.quote-request'), $this->quote)->assertSessionHasErrors('captcha');
        $this->assertDatabaseCount('quote_requests', 0);
    });
});
