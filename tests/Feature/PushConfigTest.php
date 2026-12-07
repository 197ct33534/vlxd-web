<?php

use App\Services\Push\PushConfig;

it('prints a fresh VAPID key pair for the .env file', function () {
    $this->artisan('push:vapid-keys')
        ->expectsOutputToContain('VAPID_PUBLIC_KEY=')
        ->expectsOutputToContain('VAPID_PRIVATE_KEY=')
        ->assertExitCode(0);
});

it('prints keys in the base64url shape browsers expect', function () {
    $this->withoutMockingConsoleOutput();
    \Illuminate\Support\Facades\Artisan::call('push:vapid-keys');
    $output = \Illuminate\Support\Facades\Artisan::output();

    expect($output)->toMatch('/VAPID_PUBLIC_KEY=[A-Za-z0-9_-]{80,}/')
        ->and($output)->toMatch('/VAPID_PRIVATE_KEY=[A-Za-z0-9_-]{40,}/');
});

it('is ready only when both VAPID keys are configured', function (?string $public, ?string $private, bool $ready) {
    config(['push.vapid.public_key' => $public, 'push.vapid.private_key' => $private]);

    expect(PushConfig::ready())->toBe($ready);
})->with([
    'both keys' => ['pub', 'priv', true],
    'missing private' => ['pub', null, false],
    'missing public' => ['', 'priv', false],
]);

it('falls back to APP_URL when VAPID_SUBJECT is blank', function (?string $subject, string $expected) {
    config(['push.vapid.subject' => $subject, 'app.url' => 'https://shop.example.vn']);

    expect(PushConfig::subject())->toBe($expected);
})->with([
    'blank' => ['', 'https://shop.example.vn'],
    'missing' => [null, 'https://shop.example.vn'],
    'mailto' => ['mailto:chu@shop.vn', 'mailto:chu@shop.vn'],
]);

it('reads a blank VAPID_SUBJECT in config as empty so the fallback applies', function () {
    $source = file_get_contents(config_path('push.php'));

    expect($source)->toContain("env('VAPID_SUBJECT') ?:");
});