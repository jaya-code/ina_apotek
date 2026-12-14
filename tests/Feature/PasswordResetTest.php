<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordVerificationMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_forgot_password_page(): void
    {
        $response = $this->get(route('password.request'));
        $response->assertStatus(200);
        $response->assertSee('LUPA');
        $response->assertSee('PASSWORD');
    }

    public function test_user_can_request_password_reset_email(): void
    {
        Mail::fake();

        $user = User::create([
            'name' => 'Budi Staff',
            'email' => 'budi@apotek.com',
            'role' => 'kasir',
            'password' => bcrypt('oldpassword'),
            'is_active' => true,
        ]);

        $response = $this->post(route('password.email'), [
            'email' => 'budi@apotek.com',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'budi@apotek.com',
        ]);

        Mail::assertSent(ResetPasswordVerificationMail::class, function ($mail) use ($user) {
            return $mail->hasTo('budi@apotek.com') && $mail->user->id === $user->id;
        });
    }

    public function test_cannot_request_reset_for_unregistered_or_inactive_email(): void
    {
        // 1. Unregistered email
        $response = $this->post(route('password.email'), [
            'email' => 'unknown@apotek.com',
        ]);
        $response->assertSessionHasErrors('email');

        // 2. Inactive user
        User::create([
            'name' => 'Inactive Staff',
            'email' => 'inactive@apotek.com',
            'role' => 'kasir',
            'password' => bcrypt('password'),
            'is_active' => false,
        ]);

        $inactiveResponse = $this->post(route('password.email'), [
            'email' => 'inactive@apotek.com',
        ]);
        $inactiveResponse->assertSessionHasErrors('email');
    }

    public function test_user_can_view_reset_password_page_with_token(): void
    {
        $response = $this->get(route('password.reset', [
            'token' => 'sample-test-token',
            'email' => 'budi@apotek.com',
        ]));

        $response->assertStatus(200);
        $response->assertSee('BUAT');
        $response->assertSee('PASSWORD BARU');
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $user = User::create([
            'name' => 'Budi Staff',
            'email' => 'budi@apotek.com',
            'role' => 'kasir',
            'password' => bcrypt('oldpassword'),
            'is_active' => true,
        ]);

        $token = 'valid-secure-token-123456';

        DB::table('password_reset_tokens')->insert([
            'email' => 'budi@apotek.com',
            'token' => $token,
            'created_at' => Carbon::now(),
        ]);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'budi@apotek.com',
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        // Token should be consumed and deleted
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'budi@apotek.com',
        ]);

        // User password should be updated
        $user->refresh();
        $this->assertTrue(Hash::check('newsecret123', $user->password));

        // Test login with new password
        $loginResponse = $this->post(route('login.post'), [
            'email' => 'budi@apotek.com',
            'password' => 'newsecret123',
        ]);
        $loginResponse->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_cannot_reset_password_with_expired_or_invalid_token(): void
    {
        $user = User::create([
            'name' => 'Budi Staff',
            'email' => 'budi@apotek.com',
            'role' => 'kasir',
            'password' => bcrypt('oldpassword'),
            'is_active' => true,
        ]);

        // Expired token (created 70 minutes ago)
        DB::table('password_reset_tokens')->insert([
            'email' => 'budi@apotek.com',
            'token' => 'expired-token-789',
            'created_at' => Carbon::now()->subMinutes(70),
        ]);

        $response = $this->post(route('password.update'), [
            'token' => 'expired-token-789',
            'email' => 'budi@apotek.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasErrors('email');

        // Verify password did NOT change
        $user->refresh();
        $this->assertTrue(Hash::check('oldpassword', $user->password));
    }
}
