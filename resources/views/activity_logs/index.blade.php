@extends('layouts.app')

@section('title', 'Riwayat Aktivitas Pengguna')

@section('content')
<div class="container-fluid">

    {{-- HEADER --}}
    <div class="dashboard-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
        <div>
            <h2>Riwayat Aktivitas Pengguna</h2>
            <p class="text-muted mb-0">
                Pantau seluruh log aktivitas yang dilakukan oleh Peminjam, Pimpinan, dan Petugas secara real-time.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge bg-white text-dark border px-3 py-2 shadow-sm d-inline-flex align-items-center gap-2">
                <i class="bi bi-clock-history text-primary"></i>
                <span>Total: <strong>{{ number_format($totalActivities) }}</strong></span>
            </span>

            @if($unreadCount > 0)
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 shadow-sm d-inline-flex align-items-center gap-2">
                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#dc3545;"></span>
                    <span><strong>{{ $unreadCount }}</strong> Belum Dibaca</span>
                </span>

                <form action="{{ route('activity-logs.mark-all-read') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                        <i class="bi bi-check2-all"></i>
                        <span>Tandai Semua Sudah Dibaca</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- ALERT MESSAGES --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>{{ session('success') }}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- FILTER & SEARCH CARD --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('activity-logs.index') }}" method="GET">
                <div class="row g-3">
                    {{-- SEARCH TEXT --}}
                    <div class="col-12 col-lg-4">
                        <label class="form-label small text-muted fw-semibold">Pencarian</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input
                                type="text"
                                name="search"
                                class="form-control border-start-0 ps-0"
                                value="{{ $filters['search'] }}"
                                placeholder="Cari nama, aktivitas, atau deskripsi..."
                            >
                        </div>
                    </div>

                    {{-- FILTER ROLE --}}
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label small text-muted fw-semibold">Filter Role</label>
                        <select name="role" class="form-select">
                            @foreach($roleOptions as $roleKey => $roleLabel)
                                <option value="{{ $roleKey }}" {{ $filters['role'] === $roleKey ? 'selected' : '' }}>
                                    {{ $roleLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- FILTER JENIS AKTIVITAS --}}
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label small text-muted fw-semibold">Jenis Aktivitas</label>
                        <select name="activity_type" class="form-select">
                            @foreach($activityTypeOptions as $typeKey => $typeLabel)
                                <option value="{{ $typeKey }}" {{ $filters['activity_type'] === $typeKey ? 'selected' : '' }}>
                                    {{ $typeLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- FILTER DARI TANGGAL --}}
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label small text-muted fw-semibold">Dari Tanggal</label>
                        <input
                            type="date"
                            name="date_from"
                            class="form-control"
                            value="{{ $filters['date_from'] }}"
                        >
                    </div>

                    {{-- FILTER SAMPAI TANGGAL --}}
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="form-label small text-muted fw-semibold">Sampai Tanggal</label>
                        <input
                            type="date"
                            name="date_to"
                            class="form-control"
                            value="{{ $filters['date_to'] }}"
                        >
                    </div>

                    {{-- BUTTONS --}}
                    <div class="col-12 d-flex justify-content-end gap-2 pt-2">
                        @if($filters['search'] || ($filters['role'] && $filters['role'] !== 'all') || ($filters['activity_type'] && $filters['activity_type'] !== 'all') || $filters['date_from'] || $filters['date_to'])
                            <a href="{{ route('activity-logs.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                                <i class="bi bi-arrow-counterclockwise"></i> Reset Filter
                            </a>
                        @endif
                        <button type="submit" class="btn btn-primary btn-sm px-4 d-inline-flex align-items-center gap-1">
                            <i class="bi bi-funnel-fill"></i> Terapkan Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- TABEL DATA AKTIVITAS --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <div>
                <strong class="d-inline-flex align-items-center gap-2 fs-6">
                    <i class="bi bi-list-check text-danger"></i> Daftar Log Aktivitas
                </strong>
                <small class="text-muted ms-2">Menampilkan {{ $activities->total() }} total log</small>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="50" class="text-center">No.</th>
                        <th width="180">Nama Pengguna</th>
                        <th width="110">Role</th>
                        <th width="160">Aktivitas</th>
                        <th>Deskripsi</th>
                        <th width="180">Tanggal & Waktu</th>
                        <th width="120" class="text-center">Status / Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activities as $index => $item)
                        <tr class="{{ $item->is_read ? '' : 'table-row-unread' }}">
                            {{-- NO --}}
                            <td class="text-center text-muted fw-semibold">
                                {{ $activities->firstItem() + $index }}
                            </td>

                            {{-- NAMA PENGGUNA --}}
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="activity-user-avatar">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                    <div>
                                        <strong class="d-block text-dark">{{ $item->user_name }}</strong>
                                        <small class="text-muted">{{ $item->user?->email ?? '-' }}</small>
                                    </div>
                                </div>
                            </td>

                            {{-- ROLE --}}
                            <td>
                                <span class="badge {{ $item->role_badge_class }}">
                                    {{ $item->role_label }}
                                </span>
                            </td>

                            {{-- AKTIVITAS --}}
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="activity-type-icon text-{{ $item->activity_color }} bg-{{ $item->activity_color }}-subtle">
                                        <i class="bi {{ $item->activity_icon }}"></i>
                                    </span>
                                    <span class="fw-semibold text-dark" style="font-size: 13px;">
                                        {{ $item->activity_title }}
                                    </span>
                                </div>
                            </td>

                            {{-- DESKRIPSI --}}
                            <td>
                                <p class="mb-0 text-secondary" style="font-size: 13px; line-height: 1.45;">
                                    {{ $item->description }}
                                </p>
                            </td>

                            {{-- TANGGAL DAN WAKTU --}}
                            <td>
                                <div class="text-nowrap" style="font-size: 12px;">
                                    <i class="bi bi-calendar3 me-1 text-muted"></i>
                                    {{ $item->created_at ? $item->created_at->translatedFormat('d M Y, H:i') : '-' }}
                                </div>
                                <small class="text-muted">
                                    {{ $item->created_at ? $item->created_at->diffForHumans() : '' }}
                                </small>
                            </td>

                            {{-- STATUS / AKSI --}}
                            <td class="text-center">
                                @if($item->is_read)
                                    <span class="badge bg-light text-muted border" style="font-size: 10px;">
                                        <i class="bi bi-check2"></i> Dibaca
                                    </span>
                                @else
                                    <form action="{{ route('activity-logs.read', $item) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2" title="Tandai aktivitas ini sudah dibaca" style="font-size: 11px;">
                                            <i class="bi bi-check2"></i> Tandai Dibaca
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="py-3">
                                    <div class="empty-icon-circle mb-3">
                                        <i class="bi bi-inbox text-muted"></i>
                                    </div>
                                    <h6 class="fw-bold text-dark">Tidak Ada Riwayat Aktivitas</h6>
                                    <p class="text-muted small mb-0">Belum ada aktivitas yang tercatat sesuai dengan filter pencarian yang Anda pilih.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if($activities->hasPages())
            <div class="card-footer bg-white py-3 border-top">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <small class="text-muted">
                        Menampilkan {{ $activities->firstItem() }} - {{ $activities->lastItem() }} dari {{ $activities->total() }} aktivitas
                    </small>
                    <div>
                        {{ $activities->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        @endif
    </div>

</div>

<style>
.table-row-unread {
    background-color: #fff8f8 !important;
}

.table-row-unread td:first-child {
    border-left: 3px solid var(--gin-red, #c81e28);
}

.activity-user-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #f1f5f9;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}

.activity-type-icon {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    flex-shrink: 0;
}

.badge-role-petugas {
    background: #ecfdf5 !important;
    color: #047857 !important;
    border: 1px solid #a7f3d0 !important;
}

.badge-role-pimpinan {
    background: #f3e8ff !important;
    color: #7e22ce !important;
    border: 1px solid #e9d5ff !important;
}

.badge-role-peminjam {
    background: #e0f2fe !important;
    color: #0369a1 !important;
    border: 1px solid #bae6fd !important;
}

.empty-icon-circle {
    width: 56px;
    height: 56px;
    background: #f8fafc;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    font-size: 24px;
    border: 1px solid #e2e8f0;
}
</style>
@endsection
