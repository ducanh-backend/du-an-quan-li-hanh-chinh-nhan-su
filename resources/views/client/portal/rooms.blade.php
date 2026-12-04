@extends('layouts.client')

@section('title', 'Đặt lịch Phòng họp Nội bộ')
@section('full_width', true)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-door-open-fill text-primary me-2"></i>Đặt lịch Phòng họp Nội bộ
        </h4>
        <div class="small text-muted">
            Hệ thống tự động kiểm tra và chống trùng khung giờ (Time Overlap Detection) theo thời gian thực
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('client.portal') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="bi bi-fingerprint me-1"></i> Chấm công & OT
        </a>
        <a href="{{ route('client.home') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Về Bảng tin
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Cột trái: Form Đặt Phòng họp -->
    <div class="col-lg-5">
        <div class="wp-card h-100 mb-0">
            <h6 class="fw-bold text-primary mb-3">
                <i class="bi bi-calendar2-plus-fill me-1"></i> Đăng ký Giữ phòng họp mới
            </h6>

            @if($rooms->isEmpty())
                <div class="alert alert-info small mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Phòng Hành chính chưa khởi tạo phòng họp nào. Vui lòng liên hệ Quản trị viên để thêm phòng họp trong mục <strong>Hành chính Văn phòng &rarr; Phòng họp & Đặt lịch</strong>.
                </div>
            @else
                <form action="{{ route('client.portal.rooms.book') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Chọn Phòng họp <span class="text-danger">*</span></label>
                        <select name="meeting_room_id" class="form-select @error('meeting_room_id') is-invalid @enderror" required>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}" {{ old('meeting_room_id') == $room->id ? 'selected' : '' }}>
                                    [{{ $room->code }}] {{ $room->name }} — Tối đa {{ $room->capacity }} người
                                </option>
                            @endforeach
                        </select>
                        @error('meeting_room_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Chủ đề cuộc họp <span class="text-danger">*</span></label>
                        <input type="text" name="title" value="{{ old('title') }}"
                               class="form-control @error('title') is-invalid @enderror"
                               placeholder="VD: Họp giao ban Sprint tuần 4 / Phỏng vấn ứng viên..." required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ngày họp <span class="text-danger">*</span></label>
                            <input type="date" name="booking_date" value="{{ old('booking_date', $selectedDate) }}"
                                   min="{{ date('Y-m-d') }}"
                                   class="form-control @error('booking_date') is-invalid @enderror" required>
                            @error('booking_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Số người tham dự</label>
                            <input type="number" name="attendees_count" value="{{ old('attendees_count', 4) }}"
                                   min="1" max="500" class="form-control" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Từ giờ <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" value="{{ old('start_time', '09:00') }}"
                                   class="form-control @error('start_time') is-invalid @enderror" required>
                            @error('start_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Đến giờ <span class="text-danger">*</span></label>
                            <input type="time" name="end_time" value="{{ old('end_time', '10:30') }}"
                                   class="form-control @error('end_time') is-invalid @enderror" required>
                            @error('end_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ghi chú yêu cầu Hành chính (Tùy chọn)</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="VD: Cần hỗ trợ kết nối máy chiếu, chuẩn bị trà nước tiếp khách...">{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary fw-semibold w-100 rounded-pill py-2">
                        <i class="bi bi-check2-circle me-1"></i> Xác nhận Đặt Phòng họp
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Cột phải: Lịch phòng đã đặt trong ngày + Danh mục Phòng -->
    <div class="col-lg-7">
        <div class="wp-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h6 class="fw-bold text-dark mb-0">
                    <i class="bi bi-clock-history text-primary me-1"></i>
                    Lịch phòng họp ngày {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}
                </h6>
                <form action="{{ route('client.portal.rooms') }}" method="GET" class="d-flex align-items-center gap-2">
                    <input type="date" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm" onchange="this.form.submit()">
                </form>
            </div>

            @forelse($dayBookings as $bk)
                <div class="d-flex flex-wrap justify-content-between align-items-center p-3 mb-2 rounded-3 bg-light border">
                    <div>
                        <span class="badge bg-primary me-1">{{ $bk->room->code ?? '' }}</span>
                        <span class="fw-bold text-dark">{{ $bk->room->name ?? '' }}</span>
                        <div class="fw-semibold text-primary mt-1">{{ $bk->title }}</div>
                        <div class="small text-muted">
                            Người đặt: {{ $bk->employee->full_name ?? $bk->user->name ?? '' }} • {{ $bk->attendees_count }} người
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fs-6 px-3 py-2">
                            {{ substr($bk->start_time, 0, 5) }} &rarr; {{ substr($bk->end_time, 0, 5) }}
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-4 text-muted small">
                    <i class="bi bi-calendar-check fs-3 d-block mb-1 text-success opacity-75"></i>
                    Tất cả các phòng họp đều đang trống trong ngày {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}!
                </div>
            @endforelse
        </div>

        <!-- Danh sách Lịch đặt phòng của tôi -->
        <div class="wp-card p-0 overflow-hidden mb-0">
            <div class="p-3 border-bottom bg-light fw-bold small text-dark">
                <i class="bi bi-bookmark-check-fill text-primary me-2"></i>Lịch đặt phòng của bạn ({{ $myBookings->count() }})
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Phòng họp</th>
                            <th>Chủ đề</th>
                            <th>Ngày & Giờ</th>
                            <th>Trạng thái</th>
                            <th class="text-end pe-3">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($myBookings as $mb)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $mb->room->name ?? 'Phòng họp' }}</td>
                                <td>{{ $mb->title }}</td>
                                <td>
                                    {{ optional($mb->booking_date)->format('d/m/Y') }}<br>
                                    <span class="text-primary fw-semibold">{{ substr($mb->start_time, 0, 5) }} - {{ substr($mb->end_time, 0, 5) }}</span>
                                </td>
                                <td><span class="badge bg-{{ $mb->status_badge }}">{{ $mb->status_label }}</span></td>
                                <td class="text-end pe-3">
                                    @if($mb->status === 'approved')
                                        <form action="{{ route('client.portal.rooms.cancel', $mb->id) }}" method="POST"
                                              onsubmit="return confirm('Xác nhận hủy lịch phòng họp này?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0">Hủy lịch</button>
                                        </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted">Bạn chưa có lịch đặt phòng họp nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
