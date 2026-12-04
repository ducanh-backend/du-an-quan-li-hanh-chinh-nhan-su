@extends('layouts.client')

@section('title', 'Hoạt động Công ty & Chấm công - HR Workplace')

@section('aside_top')
    @auth
        @if(Auth::user()->employee_id)
            <!-- Thống kê Công & OT tháng này của tôi -->
            <div class="wp-card">
                <div class="wp-aside-heading">
                    <i class="bi bi-calendar2-week-fill text-primary"></i> Tổng kết Tháng {{ now()->format('m/Y') }} của bạn
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <div class="wp-stat-pill">
                            <div class="fs-4 fw-bold text-success">{{ $monthlyWorkedDays }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Ngày công</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="wp-stat-pill">
                            <div class="fs-4 fw-bold text-primary">{{ $monthlyOtHours }}h</div>
                            <div class="text-muted" style="font-size: 0.72rem;">OT đã duyệt</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="wp-stat-pill">
                            <div class="fs-4 fw-bold text-warning-emphasis">{{ $pendingPersonalRequests }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Đơn chờ duyệt</div>
                        </div>
                    </div>
                </div>
                <div class="d-grid gap-2">
                    <a href="{{ route('client.portal') }}#don-ot-nghi-phep" class="btn btn-sm btn-outline-primary fw-semibold">
                        <i class="bi bi-stopwatch me-1"></i> Trình Đơn OT / Xin nghỉ phép
                    </a>
                    <a href="{{ route('client.portal') }}#hop-dong-cua-toi" class="btn btn-sm btn-light border fw-medium">
                        <i class="bi bi-file-earmark-text me-1"></i> Xem & Ký Hợp đồng của tôi
                    </a>
                </div>
            </div>
        @endif
    @endauth
@endsection

@section('content')
<!-- 1. TRUNG TÂM CHẤM CÔNG REAL-TIME & TÁC VỤ NHANH (ƯU TIÊN SỐ 1 TRÊN CLIENT) -->
<div class="wp-checkin-hero">
    <div class="row align-items-center g-3">
        <div class="col-md-7">
            <div class="small opacity-75 mb-1">
                <i class="bi bi-calendar3 me-1"></i> {{ now()->translatedFormat('l, d/m/Y') }}
            </div>
            <div id="wpLiveClock" class="wp-live-clock mb-2">{{ now()->format('H:i:s') }}</div>

            @auth
                <div class="small mb-3">
                    Xin chào <strong>{{ Auth::user()->name }}</strong>!
                    @if(Auth::user()->employee_id)
                        @if($todayAttendance && $todayAttendance->check_in)
                            Bạn đã Check-in lúc <span class="badge bg-success">{{ substr($todayAttendance->check_in, 0, 5) }}</span>
                            @if($todayAttendance->check_out)
                                • Check-out <span class="badge bg-info text-dark">{{ substr($todayAttendance->check_out, 0, 5) }}</span> ({{ $todayAttendance->work_hours }}h)
                            @endif
                        @else
                            <span class="opacity-90">Bạn chưa bấm Check-in ca làm hôm nay.</span>
                        @endif
                    @else
                        <span class="opacity-75">Chào mừng bạn đến với Cổng làm việc Nội bộ.</span>
                    @endif
                </div>
            @else
                <div class="small opacity-90 mb-3">
                    Đăng nhập bằng tài khoản nhân sự để bấm <strong>Chấm công hàng ngày</strong>, <strong>Trình Đơn OT</strong>, gửi <strong>Đơn nghỉ phép</strong> và <strong>Ký Hợp đồng điện tử</strong>.
                </div>
            @endauth

            <!-- Các nút tác vụ nhanh -->
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('client.portal') }}#don-ot-nghi-phep" class="wp-quick-action-btn">
                    <i class="bi bi-stopwatch-fill"></i> Trình Đơn OT
                </a>
                <a href="{{ route('client.portal') }}#don-ot-nghi-phep" class="wp-quick-action-btn">
                    <i class="bi bi-calendar-plus-fill"></i> Xin Nghỉ phép
                </a>
                <a href="{{ route('client.portal') }}#hop-dong-cua-toi" class="wp-quick-action-btn">
                    <i class="bi bi-pen-fill"></i> Ký Hợp đồng
                </a>
            </div>
        </div>

        <!-- Cụm nút Chấm công nổi bật bên phải -->
        <div class="col-md-5 text-md-end">
            @auth
                @if(Auth::user()->employee_id)
                    @if(!$todayAttendance || !$todayAttendance->check_in)
                        <form action="{{ route('client.portal.check-in') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-success btn-lg fw-bold px-4 py-3 rounded-4 shadow w-100">
                                <i class="bi bi-fingerprint fs-4 d-block mb-1"></i>
                                BẤM CHECK-IN VÀO CA
                            </button>
                        </form>
                    @elseif(!$todayAttendance->check_out)
                        <form action="{{ route('client.portal.check-out') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-lg fw-bold px-4 py-3 rounded-4 shadow w-100">
                                <i class="bi bi-box-arrow-right fs-4 d-block mb-1"></i>
                                BẤM CHECK-OUT TAN CA
                            </button>
                        </form>
                    @else
                        <div class="p-3 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-25 text-center">
                            <i class="bi bi-check-circle-fill text-success fs-2 d-block mb-1"></i>
                            <div class="fw-bold">Đã hoàn tất chấm công hôm nay</div>
                            <div class="small opacity-75">{{ substr($todayAttendance->check_in, 0, 5) }} &rarr; {{ substr($todayAttendance->check_out, 0, 5) }} ({{ $todayAttendance->work_hours }} giờ)</div>
                        </div>
                    @endif
                @else
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-light text-primary fw-bold px-4 py-3 rounded-4 shadow">
                        <i class="bi bi-speedometer2 me-1"></i> Vào Trang Quản trị HCNS
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn btn-light text-primary fw-bold px-4 py-3 rounded-4 shadow w-100">
                    <i class="bi bi-box-arrow-in-right fs-4 d-block mb-1"></i>
                    ĐĂNG NHẬP ĐỂ CHẤM CÔNG
                </a>
            @endauth
        </div>
    </div>
</div>

<!-- 2. BẢNG TIN THEO DÕI HOẠT ĐỘNG & THÔNG BÁO CỦA CÔNG TY (COMPANY NEWSFEED) -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="wp-section-title mb-0">
        <i class="bi bi-megaphone-fill text-primary"></i>
        @if($selectedCategory && isset(\App\Models\Announcement::CATEGORIES[$selectedCategory]))
            {{ \App\Models\Announcement::CATEGORIES[$selectedCategory] }}
        @else
            Bảng tin Hoạt động & Thông báo Công ty
        @endif
    </h5>
    @if($selectedCategory)
        <a href="{{ route('client.home') }}" class="small text-decoration-none fw-semibold">Xem tất cả</a>
    @endif
</div>

@forelse($activities as $item)
    @php
        $catLabel = \App\Models\Announcement::CATEGORIES[$item->category] ?? 'Thông báo chung';
        $catBadge = \App\Models\Announcement::CATEGORY_BADGES[$item->category] ?? 'primary';
    @endphp
    <div class="wp-feed-card">
        @if($item->thumbnail && file_exists(public_path($item->thumbnail)))
            <a href="{{ route('client.announcement.show', $item->slug) }}">
                <img src="{{ asset($item->thumbnail) }}" alt="{{ $item->title }}" class="wp-feed-cover">
            </a>
        @endif
        <div class="wp-feed-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-{{ $catBadge }} rounded-pill px-3">{{ $catLabel }}</span>
                    @if($item->is_featured)
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill">
                            <i class="bi bi-pin-angle-fill"></i> Ghim quan trọng
                        </span>
                    @endif
                </div>
                <span class="small text-muted">
                    <i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}
                </span>
            </div>

            <h5 class="fw-bold mb-2">
                <a href="{{ route('client.announcement.show', $item->slug) }}" class="text-dark text-decoration-none">
                    {{ $item->title }}
                </a>
            </h5>

            <p class="text-secondary small mb-3">
                {{ $item->summary ?: \Illuminate\Support\Str::limit(strip_tags($item->content), 180) }}
            </p>

            <div class="d-flex justify-content-between align-items-center pt-3 border-top small text-muted">
                <div class="d-flex align-items-center gap-3">
                    <span><i class="bi bi-person-badge text-primary me-1"></i>{{ $item->author_name ?: 'Phòng Hành chính - Nhân sự' }}</span>
                    <span><i class="bi bi-eye me-1"></i>{{ $item->views }} lượt xem</span>
                    <span><i class="bi bi-chat-dots me-1"></i>{{ $item->comments_count }} bình luận</span>
                </div>
                <a href="{{ route('client.announcement.show', $item->slug) }}" class="fw-semibold text-primary text-decoration-none">
                    Xem chi tiết &rarr;
                </a>
            </div>
        </div>
    </div>
@empty
    <div class="wp-card text-center py-5">
        <i class="bi bi-megaphone fs-1 text-primary opacity-50 d-block mb-2"></i>
        <h6 class="fw-bold text-dark">Chưa có bài hoạt động hoặc thông báo nào của công ty</h6>
        <p class="small text-muted mb-3">
            Phòng Hành chính có thể vào mục <strong>Quản trị &rarr; Hoạt động & Thông báo</strong> để đăng lịch sự kiện, Team Building, thông báo nghỉ lễ và chính sách nội bộ!
        </p>
        @if(Auth::check() && Auth::user()->isAdmin())
            <a href="{{ route('admin.announcements.create') }}" class="btn btn-sm btn-primary fw-semibold px-3">
                <i class="bi bi-plus-lg me-1"></i> Đăng hoạt động đầu tiên ngay
            </a>
        @endif
    </div>
@endforelse

@if($activities->hasPages())
    <div class="mt-3 d-flex justify-content-center">
        {{ $activities->links() }}
    </div>
@endif
@endsection
