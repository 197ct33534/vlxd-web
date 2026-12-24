<?php

use App\Models\User;

it('lets staff sign in from the shared login form', function (string $role) {
    $user = User::factory()->create(['role' => $role, 'password' => 'sample-pass']);
    $this->get(route('login'))->assertOk()
        ->assertSee('autocomplete="username"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('Ghi nhớ đăng nhập');

    $this->post(route('authenticate'), [
        'email' => $user->email,
        'password' => 'sample-pass',
        'remember' => '1',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
})->with(['admin', 'employee']);

it('keeps only the email visible when mobile sign-in fails', function () {
    useMobileUserAgent();
    $this->from(route('login'))->post(route('authenticate'), [
        'email' => 'staff@example.test',
        'password' => 'incorrect-password',
    ])->assertSessionHasErrors('email');

    $this->get(route('login'))->assertOk()
        ->assertSee('staff@example.test')
        ->assertSee('role="alert"', false)
        ->assertDontSee('incorrect-password');
    $this->assertGuest();
});
