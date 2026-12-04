@extends('layouts.admin')

@section('title', 'Quản lý Phòng họp & Đặt lịch')
@section('breadcrumb_parent', 'Hành chính Văn phòng')
@section('breadcrumb_current', 'Phòng họp & Đặt lịch')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="erp-page-title mb-0">Danh mục Phòng họp & Điều phối Lịch họp Nội bộ</h1>
    <a href="{{ route('admin.meeting-rooms.create') }}" class="erp-btn-action primary">
        <i class="bi bi-plus-circle-fill"></i> Thêm Phòng họp mới
    </a>
</div>

<!-- 1. DANH MỤC PHÒNG HỌP -->
<div class="row g-3 mb-4">
    @forelse($rooms as $room)
        <div class="col-md-6 col-xl-4">
            <div class="erp-card h-100 mb-0">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="badge bg-primary-subtle text-primary fw-bold me-1">{{ $room->code }}</span>
                        @if($room->is_active)
                            <span class="badge bg-success-subtle text-success">Đang hoạt động</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">Đang bảo trì</span>
                        @endif
                    </div>
                    <div class="dropdown">
                        <button class="erp-btn-dots" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                            <li>
                                <a class="dropdown-item small" href="{{ route('admin.meeting-rooms.edit', $room->id) }}">
                                    <i class="bi bi-pencil-square text-primary me-2"></i>Chỉnh sửa phòng
                                </a>
                            </li>
                            <li>
                                <form action="{{ route('admin.meeting-rooms.destroy', $room->id) }}" method="POST"
                                      onsubmit="return confirm('Xóa phòng họp {{ $room->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dropdown-item small text-danger fw-semibold">
                                        <i class="bi bi-trash3 me-2"></i>Xóa phòng họp
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>

                <h6 class="fw-bold text-dark mb-1">{{ $room->name }}</h6>
                <div class="small text-muted mb-2">
                    <i class="bi bi-geo-alt me-1"></i>{{ $room->location ?: 'Khu vực văn phòng chính' }}
                    • <i class="bi bi-people ms-1 me-1"></i>{{ $room->capacity }} người
                </div>
                <div class="small text-secondary mb-3">
                    <i class="bi bi-display me-1"></i>{{ $room->equipments ?: 'Bảng trắng, Wi-Fi tốc độ cao' }}
                </div>
                <div class="pt-2 border-top d-flex justify-content-between align-items-center small">
                    <span class="text-muted">Lịch sắp tới:</span>
                    <span class="fw-bold text-primary">{{ $room->upcoming_bookings_count }} cuộc họp</span>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="erp-card text-center py-4 text-muted">
                Chưa có phòng họp nào. Hãy bấm <strong>"Thêm Phòng họp mới"</strong> để nhân viên có thể đặt lịch trên HR Workplace!
            </div>
        </div>
    @endforelse
</div>

<!-- 2. BẢNG THEO DÕI LỊCH ĐẶT PHÒNG TOÀN CÔNG TY -->
<h2 class="h6 fw-bold text-dark mb-2">Lịch đặt Phòng họp toàn Công ty</h2>
<form action="{{ route('admin.meeting-rooms.index') }}" method="GET" class="erp-toolbar">
    <select name="room_id" class="erp-select">
        <option value="">Tất cả phòng họp</option>
        @foreach($rooms as $r)
            <option value="{{ $r->id }}" {{ request('room_id') == $r->id ? 'selected' : '' }}>[{{ $r->code }}] {{ $r->name }}</option>
        @endforeach
    </select>

    <input type="date" name="booking_date" value="{{ request('booking_date') }}" class="erp-select">

    <select name="status" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Đã giữ phòng</option>
        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Đã hủy lịch</option>
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Lọc lịch
    </button>

    <a href="{{ route('admin.meeting-rooms.index') }}" class="erp-btn-reset" title="Đặt lại">
        <i class="bi bi-arrow-clockwise"></i>
    </a>
</form>

<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Phòng họp</th>
                    <th>Chủ đề cuộc họp</th>
                    <th>Ngày & Khung giờ</th>
                    <th>Người đặt lịch</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bookings as $booking)
                    <tr>
                        <td class="ps-4">
                            <span class="fw-bold text-primary">{{ $booking->room->code ?? '' }}</span>
                            <div class="small text-dark">{{ $booking->room->name ?? 'Phòng đã xóa' }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $booking->title }}</div>
                            <div class="small text-muted">{{ $booking->attendees_count }} người tham dự</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ optional($booking->booking_date)->format('d/m/Y') }}</div>
                            <div class="small text-primary fw-semibold">
                                {{ substr($booking->start_time, 0, 5) }} &rarr; {{ substr($booking->end_time, 0, 5) }}
                            </div>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $booking->employee->full_name ?? $booking->user->name ?? 'N/A' }}</div>
                            <div class="small text-muted">{{ $booking->user->email ?? '' }}</div>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $booking->status_badge }}">{{ $booking->status_label }}</span>
                        </td>
                        <td class="text-end pe-4">
                            @if($booking->status === 'approved')
                                <form action="{{ route('admin.meeting-rooms.bookings.cancel', $booking->id) }}" method="POST"
                                      onsubmit="return confirm('Xác nhận hủy lịch họp này để giải phóng phòng?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="erp-btn-detail text-danger border-danger-subtle">
                                        <i class="bi bi-x-circle me-1"></i>Hủy lịch
                                    </button>
                                </form>
                            @else
                                <span class="small text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            Chưa có lịch đặt phòng họp nào. Nhân viên có thể đặt phòng ngay tại mục <strong>Đặt Phòng họp</strong> trên HR Workplace!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.table_footer', ['paginator' => $bookings, 'action' => route('admin.meeting-rooms.index')])
</div>
@endsection
