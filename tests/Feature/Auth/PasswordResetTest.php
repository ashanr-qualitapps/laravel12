<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function (object $notification) use ($user) {
                $response = $this->post(
                    '/reset-password',
                    [
                        'token' => $notification->token,
                        'email' => $user->email,
                        'password' => 'password',
                        'password_confirmation' => 'password',
                    ]
                );

                $response
                    ->assertSessionHasNoErrors()
                    ->assertStatus(200);

                return true;
            }
        );
    }

    public function test_reset_password_link_request_requires_email(): void
    {
        $response = $this->postJson('/forgot-password', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_reset_password_link_request_requires_valid_email(): void
    {
        $response = $this->postJson('/forgot-password', ['email' => 'invalid-email']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_reset_password_link_request_with_nonexistent_email(): void
    {
        $response = $this->postJson('/forgot-password', ['email' => 'nonexistent@example.com']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_password_reset_requires_token(): void
    {
        $response = $this->postJson('/reset-password', [
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('token');
    }

    public function test_password_reset_requires_email(): void
    {
        $response = $this->postJson('/reset-password', [
            'token' => 'token',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_password_reset_requires_password(): void
    {
        $response = $this->postJson('/reset-password', [
            'token' => 'token',
            'email' => 'test@example.com',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_password_reset_requires_password_confirmation(): void
    {
        $response = $this->postJson('/reset-password', [
            'token' => 'token',
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_password_reset_requires_password_confirmation_to_match(): void
    {
        $response = $this->postJson('/reset-password', [
            'token' => 'token',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'different',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_password_reset_with_invalid_token(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_password_reset_with_wrong_email(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function (object $notification) {
                $response = $this->postJson(
                    '/reset-password',
                    [
                        'token' => $notification->token,
                        'email' => 'wrong@example.com',
                        'password' => 'password',
                        'password_confirmation' => 'password',
                    ]
                );

                $response->assertStatus(422)
                    ->assertJsonValidationErrors('email');

                return true;
            }
        );
    }
}
