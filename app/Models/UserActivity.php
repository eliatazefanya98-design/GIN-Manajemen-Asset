<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'activity_type',
        'activity_title',
        'description',
        'ip_address',
        'user_agent',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                  ->orWhere('activity_title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['role']) && $filters['role'] !== 'all') {
            $query->where('user_role', $filters['role']);
        }

        if (!empty($filters['activity_type']) && $filters['activity_type'] !== 'all') {
            $query->where('activity_type', $filters['activity_type']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->user_role) {
            'staff' => 'Petugas',
            'pimpinan' => 'Pimpinan',
            'peminjam' => 'Peminjam',
            'admin' => 'Admin',
            default => ucfirst($this->user_role),
        };
    }

    public function getRoleBadgeClassAttribute(): string
    {
        return match ($this->user_role) {
            'staff' => 'badge-role-petugas',
            'pimpinan' => 'badge-role-pimpinan',
            'peminjam' => 'badge-role-peminjam',
            default => 'badge-role-default',
        };
    }

    public function getActivityTypeLabelAttribute(): string
    {
        return match ($this->activity_type) {
            'login' => 'Login',
            'logout' => 'Logout',
            'create' => 'Tambah Data',
            'update' => 'Ubah Data',
            'delete' => 'Hapus Data',
            'loan_request' => 'Pengajuan Peminjaman',
            'loan_return' => 'Pengembalian Aset',
            'maintenance' => 'Maintenance',
            'approval' => 'Persetujuan',
            'rejection' => 'Penolakan',
            default => ucfirst($this->activity_type),
        };
    }

    public function getActivityIconAttribute(): string
    {
        return match ($this->activity_type) {
            'login' => 'bi-box-arrow-in-right',
            'logout' => 'bi-box-arrow-right',
            'create' => 'bi-plus-circle-fill',
            'update' => 'bi-pencil-square',
            'delete' => 'bi-trash3-fill',
            'loan_request' => 'bi-box-arrow-in-down',
            'loan_return' => 'bi-arrow-return-left',
            'maintenance' => 'bi-tools',
            'approval' => 'bi-check-circle-fill',
            'rejection' => 'bi-x-circle-fill',
            default => 'bi-activity',
        };
    }

    public function getActivityColorAttribute(): string
    {
        return match ($this->activity_type) {
            'login' => 'success',
            'logout' => 'secondary',
            'create' => 'primary',
            'update' => 'warning',
            'delete' => 'danger',
            'loan_request' => 'info',
            'loan_return' => 'success',
            'maintenance' => 'warning',
            'approval' => 'success',
            'rejection' => 'danger',
            default => 'primary',
        };
    }
}
