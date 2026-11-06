<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_sign_in_with_their_email(): void
    {
        $user = User::factory()->create(['email' => 'customer@example.com']);

        $this->post(route('login.attempt'), [
            'identifier' => 'customer@example.com',
            'password' => 'password',
        ])->assertRedirect(route('account.profile'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_customer_can_sign_in_with_their_mobile_number(): void
    {
        $user = User::factory()->create(['phone' => '09121234567']);

        $this->post(route('login.attempt'), [
            'identifier' => '0912 123 4567',
            'password' => 'password',
        ])->assertRedirect(route('account.profile'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_persian_numeral_mobile_number_is_normalised_before_lookup(): void
    {
        $user = User::factory()->create(['phone' => '09121234567']);

        $this->post(route('login.attempt'), [
            'identifier' => '۰۹۱۲۱۲۳۴۵۶۷',
            'password' => 'password',
        ])->assertRedirect(route('account.profile'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'customer@example.com']);

        $this->post(route('login.attempt'), [
            'identifier' => 'customer@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_an_inactive_account_cannot_sign_in(): void
    {
        User::factory()->inactive()->create(['email' => 'blocked@example.com']);

        $this->post(route('login.attempt'), [
            'identifier' => 'blocked@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_an_staff_member_lands_in_the_dashboard(): void
    {
        User::factory()->role(UserRole::Admin)->create(['email' => 'admin@example.com']);

        $this->post(route('login.attempt'), [
            'identifier' => 'admin@example.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_a_new_customer_can_register(): void
    {
        $this->post(route('register.attempt'), [
            'name' => 'کاربر تازه',
            'email' => 'new@example.com',
            'phone' => '09129876543',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
        $this->assertAuthenticated();
    }

    public function test_registration_cannot_grant_itself_a_staff_role(): void
    {
        $this->post(route('register.attempt'), [
            'name' => 'کاربر تازه',
            'email' => 'sneaky@example.com',
            'phone' => '09129876544',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
            'role' => 'super_admin',
        ]);

        $this->assertSame(UserRole::Customer, User::where('email', 'sneaky@example.com')->first()->role);
    }

    public function test_registration_requires_a_unique_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('register.attempt'), [
            'name' => 'کاربر',
            'email' => 'taken@example.com',
            'phone' => '09129876545',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_a_weak_password_is_rejected(): void
    {
        $this->post(route('register.attempt'), [
            'name' => 'کاربر',
            'email' => 'weak@example.com',
            'phone' => '09129876546',
            'password' => '123',
            'password_confirmation' => '123',
        ])->assertSessionHasErrors('password');
    }

    public function test_a_customer_can_sign_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect();

        $this->assertGuest();
    }

    public function test_a_password_reset_request_sends_a_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_a_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));
    }

    public function test_an_invalid_reset_token_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'reset2@example.com']);

        $this->post(route('password.store'), [
            'token' => 'not-a-real-token',
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertSessionHasErrors();

        $this->assertFalse(Hash::check('brand-new-password', $user->fresh()->password));
    }

    public function test_the_account_area_requires_a_session(): void
    {
        $this->get(route('account.profile'))->assertRedirect(route('login'));
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        User::factory()->create(['email' => 'limit@example.com']);

        for ($i = 0; $i < 6; $i++) {
            $this->post(route('login.attempt'), [
                'identifier' => 'limit@example.com',
                'password' => 'wrong',
            ])->assertSessionHasErrors('identifier');
        }

        // Even the correct password is refused while the window is open.
        $this->post(route('login.attempt'), [
            'identifier' => 'limit@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }
}
