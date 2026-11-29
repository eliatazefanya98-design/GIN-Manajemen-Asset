<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Support\Facades\Auth;

class UserActivityService
{
    /**
     * Catat aktivitas pengguna secara otomatis ke database.
     * Hanya mencatat aktivitas dari role selain Admin.
     */
    public static function log(?User $user, string $activityType, string $activityTitle, string $description): ?UserActivity
    {
        $user = $user ?? Auth::user();

        // Hanya catat aktivitas pengguna jika bukan Admin dan terautentikasi
        if (!$user || $user->role === 'admin') {
            return null;
        }

        // Hindari duplikasi jika ada double-submission dalam rentang 3 detik
        $recentDuplicate = UserActivity::where('user_id', $user->id)
            ->where('activity_type', $activityType)
            ->where('description', $description)
            ->where('created_at', '>=', now()->subSeconds(3))
            ->first();

        if ($recentDuplicate) {
            return $recentDuplicate;
        }

        return UserActivity::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $user->role,
            'activity_type' => $activityType,
            'activity_title' => $activityTitle,
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 500),
            'is_read' => false,
        ]);
    }

    /**
     * Dapatkan ringkasan aktivitas terbaru dan hitungan belum dibaca untuk navbar Admin.
     */
    public static function getAdminNotificationData(int $limit = 6): array
    {
        $unreadCount = UserActivity::unread()->count();

        $activities = UserActivity::latest('created_at')
            ->take($limit)
            ->get()
            ->map(function (UserActivity $item) {
                return [
                    'id' => $item->id,
                    'user_name' => $item->user_name,
                    'user_role' => $item->user_role,
                    'role_label' => $item->role_label,
                    'role_badge_class' => $item->role_badge_class,
                    'activity_type' => $item->activity_type,
                    'activity_title' => $item->activity_title,
                    'description' => $item->description,
                    'time' => $item->created_at ? $item->created_at->diffForHumans() : 'Baru saja',
                    'full_time' => $item->created_at ? $item->created_at->translatedFormat('d M Y, H:i') : '',
                    'is_unread' => !$item->is_read,
                    'icon' => $item->activity_icon,
                    'color' => $item->activity_color,
                    'url' => route('activity-logs.index'),
                ];
            })
            ->all();

        return [
            'unread_count' => $unreadCount,
            'items' => $activities,
        ];
    }
}
