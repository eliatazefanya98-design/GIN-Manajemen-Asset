<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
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
        Paginator::useBootstrapFive();

        // Pastikan URL verifikasi menggunakan host dan port aktif dari request pengguna
        VerifyEmail::createUrlUsing(function ($notifiable) {
            if (request()->hasHeader('host')) {
                URL::forceRootUrl(request()->schemeAndHttpHost());
            }

            return URL::temporarySignedRoute(
                'verification.verify',
                Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ]
            );
        });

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
            if (request()->hasHeader('host')) {
                URL::forceRootUrl(request()->schemeAndHttpHost());
            }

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
                $user = \Illuminate\Support\Facades\Auth::user();
                if ($user->isAdmin()) {
                    $notificationData = \App\Services\UserActivityService::getAdminNotificationData(8);
                } else {
                    $notificationData = app(\App\Services\NotificationService::class)->getNotifications($user);
                }
            }

            $view->with('systemNotifications', $notificationData);
        });
    }
}
