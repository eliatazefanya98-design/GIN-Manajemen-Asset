<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Kustomisasi Email Verifikasi Pendaftaran Akun
        VerifyEmail::toMailUsing(function ($notifiable, $url) {
            return (new MailMessage)
                ->subject('Verifikasi Alamat Email Anda - GIN Asset')
                ->greeting('Halo, ' . $notifiable->name . '!')
                ->line('Terima kasih telah mendaftar di Sistem Informasi Manajemen Aset (GIN Asset) PT Global Internasional Nusantara.')
                ->line('Silakan klik tombol di bawah ini untuk memverifikasi alamat email Anda dan mengaktifkan akses ke sistem:')
                ->action('Verifikasi Alamat Email', $url)
                ->line('Tautan verifikasi ini berlaku selama 60 menit.')
                ->line('Jika Anda tidak merasa mendaftar akun di GIN Asset, Anda dapat mengabaikan email ini dengan aman.')
                ->salutation("Salam hormat,\nTim IT GIN Asset");
        });

        // Kustomisasi Email Atur Ulang Kata Sandi (Reset Password)
        ResetPassword::toMailUsing(function ($notifiable, $token) {
            $url = route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForVerification(),
            ]);

            return (new MailMessage)
                ->subject('Atur Ulang Kata Sandi Akun - GIN Asset')
                ->greeting('Halo, ' . $notifiable->name . '!')
                ->line('Kami menerima permintaan pengaturan ulang kata sandi untuk akun GIN Asset Anda.')
                ->line('Silakan klik tombol di bawah ini untuk mengatur kata sandi baru Anda:')
                ->action('Atur Ulang Kata Sandi', $url)
                ->line('Tautan pengaturan ulang kata sandi ini akan kedaluwarsa dalam ' . config('auth.passwords.users.expire', 60) . ' menit.')
                ->line('Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini dan kata sandi Anda akan tetap aman.')
                ->salutation("Salam hormat,\nTim IT GIN Asset");
        });

        \Illuminate\Support\Facades\View::composer('components.navbar', function ($view) {
            $notificationData = ['unread_count' => 0, 'items' => []];

            if (\Illuminate\Support\Facades\Auth::check()) {
                $notificationData = app(\App\Services\NotificationService::class)->getNotifications(\Illuminate\Support\Facades\Auth::user());
            }

            $view->with('systemNotifications', $notificationData);
        });
    }
}
