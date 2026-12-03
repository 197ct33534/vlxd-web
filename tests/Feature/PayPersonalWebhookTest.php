<?php

use App\Models\User;

it('accepts only signed incoming transfers and deduplicates delivery retries', function () {
    config(['services.pay_personal.webhook_secret' => 'test-secret']);

    $payload = [
        'id' => 42,
        'gateway' => 'ACB',
        'transactionDate' => '2026-12-03 10:00:00',
        'accountNumber' => '123456',
        'transferType' => 'in',
        'transferAmount' => 5000000,
        'referenceCode' => 'BANK42',
        'code' => 'PAY42',
        'description' => 'Thanh toan PAY42',
    ];

    $send = function (array $data, string $secret, int $timestamp) {
        $body = json_encode($data, JSON_THROW_ON_ERROR);

        return $this->call('POST', route('webhooks.pay-personal'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SEPAY_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_SEPAY_SIGNATURE' => 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $body, $secret),
        ], $body);
    };

    $send($payload, 'wrong-secret', time())->assertUnauthorized();
    $send($payload, 'test-secret', time() - 301)->assertUnauthorized();
    $send(array_replace($payload, ['transferType' => 'out']), 'test-secret', time())->assertNoContent();
    $this->assertDatabaseCount('bank_transfer_events', 0);

    $send($payload, 'test-secret', time())->assertNoContent();
    $send($payload, 'test-secret', time())->assertNoContent();
    $this->assertDatabaseCount('bank_transfer_events', 1);
    $this->assertDatabaseHas('bank_transfer_events', ['provider_event_id' => 42, 'amount' => 5000000]);
    $this->assertDatabaseCount('payments', 0);

    $this->actingAs(User::factory()->create(['role' => 'employee']))
        ->get(route('admin.bank-transfers.index'))
        ->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get(route('admin.bank-transfers.index'))
        ->assertOk()
        ->assertSee('BANK42');
});
