<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_screen_can_be_rendered_for_unverified_user(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'peminjam']);

        $response = $this->actingAs($user)->get(route('verification.notice'));

        $response->assertOk()
            ->assertSee('Verifikasi Email Anda')
            ->assertSee($user->email);
    }

    public function test_unverified_user_cannot_access_protected_pages_and_is_redirected_to_verification_notice(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'peminjam']);

        $response = $this->actingAs($user)->get(route('loans.index'));

        $response->assertRedirect(route('verification.notice'));
    }

    public function test_registration_dispatches_email_verification_notification(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Calon Pendaftar',
            'email' => 'pendaftar@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'pendaftar@example.test')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);
            return str_contains($mail->subject, 'Verifikasi Alamat Email Anda')
                && str_contains($mail->greeting, 'Calon Pendaftar');
        });
    }

    public function test_email_can_be_verified_with_valid_signed_url(): void
    {
        Event::fake();

        $user = User::factory()->unverified()->create(['role' => 'peminjam']);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('loans.index'));
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'peminjam']);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1('wrong-email@example.test'),
            ]
        );

        $this->actingAs($user)->get($verificationUrl)->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_notification_can_be_resent(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create(['role' => 'peminjam']);

        $response = $this->actingAs($user)->post(route('verification.send'));

        $response->assertRedirect()
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_password_reset_email_is_sent_with_custom_indonesian_content(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'user.reset@example.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', __(Password::RESET_LINK_SENT));

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);
            return str_contains($mail->subject, 'Atur Ulang Kata Sandi Akun')
                && str_contains($mail->greeting, $user->name);
        });
    }
}

