<?php

use Illuminate\Support\Facades\Http;

it('saves quote details for admins when notifications are unavailable', function () {
    config(['services.telegram.bot_token' => null]);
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
