<?php

namespace App\Http\Controllers;

use App\Models\UserActivity;
use App\Services\UserActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserActivityController extends Controller
{
    /**
     * Tampilkan halaman Riwayat Aktivitas Pengguna (khusus Admin).
     */
    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->input('search', '')),
            'role' => $request->input('role', 'all'),
            'activity_type' => $request->input('activity_type', 'all'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];

        $activities = UserActivity::with('user')
            ->filter($filters)
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $unreadCount = UserActivity::unread()->count();
        $totalActivities = UserActivity::count();

        $roleOptions = [
            'all' => 'Semua Role',
            'peminjam' => 'Peminjam',
            'pimpinan' => 'Pimpinan',
            'staff' => 'Petugas',
        ];

        $activityTypeOptions = [
            'all' => 'Semua Jenis Aktivitas',
            'login' => 'Login',
            'logout' => 'Logout',
            'create' => 'Penambahan Data',
            'update' => 'Perubahan Data',
            'delete' => 'Penghapusan Data',
            'loan_request' => 'Pengajuan Peminjaman',
            'loan_return' => 'Pengembalian Aset',
            'maintenance' => 'Maintenance',
            'approval' => 'Persetujuan Pengajuan',
            'rejection' => 'Penolakan Pengajuan',
        ];

        return view('activity_logs.index', compact(
            'activities',
            'filters',
            'unreadCount',
            'totalActivities',
            'roleOptions',
            'activityTypeOptions'
        ));
    }

    /**
     * Tandai satu aktivitas sebagai sudah dibaca.
     */
    public function markRead(UserActivity $activity, Request $request): JsonResponse|RedirectResponse
    {
        if (!$activity->is_read) {
            $activity->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        $unreadCount = UserActivity::unread()->count();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Aktivitas berhasil ditandai sudah dibaca.',
                'unread_count' => $unreadCount,
            ]);
        }

        return back()->with('success', 'Aktivitas berhasil ditandai sudah dibaca.');
    }

    /**
     * Tandai seluruh aktivitas yang belum dibaca sebagai sudah dibaca.
     */
    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        UserActivity::unread()->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Semua aktivitas berhasil ditandai sudah dibaca.',
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Semua aktivitas berhasil ditandai sudah dibaca.');
    }

    /**
     * Dapatkan notifikasi terkini secara asynchronous (JSON).
     */
    public function apiNotifications(): JsonResponse
    {
        return response()->json(UserActivityService::getAdminNotificationData(8));
    }
}
