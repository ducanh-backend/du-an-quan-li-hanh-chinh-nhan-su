@extends('layouts.client')

@section('title', 'Hồ sơ Nhân sự: ' . $employee->full_name)

@section('content')
<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('client.home') }}" class="text-decoration-none">Trang chủ</a></li>
        <li class="breadcrumb-item"><a href="{{ route('client.department', $employee->department_slug) }}" class="text-decoration-none">{{ $employee->department_name }}</a></li>
        <li class="breadcrumb-item active">{{ $employee->full_name }}</li>
    </ol>
</nav>

<!-- Chi tiết Hồ sơ Nhân sự (Y1.2) -->
<div class="bg-white rounded-3 border overflow-hidden mb-4">
    <div class="erp-profile-banner"></div>
    <div class="p-4" style="margin-top: -62px;">
        <div class="d-flex flex-wrap align-items-end gap-3 mb-3">
            @if($employee->avatar && file_exists(public_path($employee->avatar)))
                <img src="{{ asset($employee->avatar) }}" alt="{{ $employee->full_name }}" class="client-emp-avatar-lg bg-white">
            @else
                <div class="client-emp-avatar-lg bg-white text-primary fw-bold fs-1 d-flex align-items-center justify-content-center">
                    {{ mb_strtoupper(mb_substr($employee->full_name, 0, 1)) }}
                </div>
            @endif
            <div class="flex-grow-1 pb-1">
                <h4 class="fw-bold text-dark mb-1">{{ $employee->full_name }}</h4>
                <div class="text-primary fw-semibold">{{ $employee->position_title }} • {{ $employee->department_name }}</div>
            </div>
            <div class="d-flex gap-2 pb-1 small text-muted">
                <span class="badge bg-light text-dark border px-3 py-2">
                    <i class="bi bi-eye text-primary me-1"></i> {{ $employee->views }} lượt xem
                </span>
                <span class="badge bg-light text-dark border px-3 py-2">
                    <i class="bi bi-calendar3 text-primary me-1"></i> Gia nhập: {{ \Carbon\Carbon::parse($employee->hire_date)->format('d/m/Y') }}
                </span>
            </div>
        </div>

        <hr>

        <div class="row g-3 small">
            <div class="col-sm-6">
                <div class="text-muted">Mã nhân viên</div>
                <div class="fw-bold text-primary">{{ $employee->employee_code }}</div>
            </div>
            <div class="col-sm-6">
                <div class="text-muted">Phòng ban trực thuộc</div>
                <div class="fw-semibold">{{ $employee->department_name }} ({{ $employee->department_code }})</div>
            </div>
            <div class="col-sm-6">
                <div class="text-muted">Trưởng bộ phận phụ trách</div>
                <div class="fw-semibold">{{ $employee->department_manager ?: 'Ban Giám đốc' }}</div>
            </div>
            <div class="col-sm-6">
                <div class="text-muted">Giới tính</div>
                <div class="fw-semibold">{{ $employee->gender }}</div>
            </div>
            <div class="col-sm-6">
                <div class="text-muted">Email công việc</div>
                <div class="fw-semibold">{{ $employee->email }}</div>
            </div>
            <div class="col-sm-6">
                <div class="text-muted">Số điện thoại liên hệ</div>
                <div class="fw-semibold">{{ $employee->phone ?: 'Chưa công khai' }}</div>
            </div>
            <div class="col-12">
                <div class="text-muted mb-1">Giới thiệu chuyên môn & Ghi nhận năng lực</div>
                <div class="p-3 rounded bg-light border">
                    {{ $employee->notes ?: 'Nhân sự thuộc ' . $employee->department_name . ', đảm nhiệm vị trí ' . $employee->position_title . '.' }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- KHU VỰC BÌNH LUẬN / ĐÁNH GIÁ NỘI BỘ (CHỈ KHI ĐÃ ĐĂNG NHẬP - Y1.2 & Y2) -->
<div class="bg-white rounded-3 border p-4 mb-4">
    <h6 class="fw-bold text-dark mb-3">
        <i class="bi bi-chat-left-text-fill text-primary me-2"></i>Nhận xét & Đánh giá từ đồng nghiệp ({{ $comments->count() }})
    </h6>

    @auth
        <form action="{{ route('client.employee.comment', $employee->slug) }}" method="POST" class="mb-4">
            @csrf
            <div class="mb-2">
                <textarea name="content" rows="3" class="form-control @error('content') is-invalid @enderror" placeholder="Viết lời khen ngợi, nhận xét hoặc trao đổi công việc dành cho {{ $employee->full_name }}..." required>{{ old('content') }}</textarea>
                @error('content')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="text-end">
                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4">
                    <i class="bi bi-send-fill me-1"></i> Gửi nhận xét
                </button>
            </div>
        </form>
    @else
        <div class="alert alert-light border d-flex justify-content-between align-items-center mb-4">
            <span class="small text-muted">
                <i class="bi bi-lock-fill text-primary me-1"></i> Vui lòng <strong>đăng nhập</strong> để gửi bình luận / nhận xét cho nhân sự này.
            </span>
            <a href="{{ route('login') }}" class="btn btn-sm btn-primary fw-semibold">Đăng nhập ngay</a>
        </div>
    @endauth

    <!-- Danh sách tất cả bình luận của hồ sơ -->
    @forelse($comments as $comment)
        <div class="d-flex gap-3 py-3 border-top">
            <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                {{ mb_strtoupper(mb_substr($comment->user_name, 0, 1)) }}
            </div>
            <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <div>
                        <strong class="small text-dark">{{ $comment->user_name }}</strong>
                        @if($comment->user_role === 'admin')
                            <span class="badge bg-primary-subtle text-primary ms-1" style="font-size: 0.68rem;">Phòng Hành chính</span>
                        @endif
                    </div>
                    <small class="text-muted">{{ \Carbon\Carbon::parse($comment->created_at)->format('d/m/Y H:i') }}</small>
                </div>
                <div class="small text-secondary">{{ $comment->content }}</div>
            </div>
        </div>
    @empty
        <div class="text-center text-muted small py-3 border-top">
            Chưa có nhận xét / bình luận nào cho hồ sơ này.
        </div>
    @endforelse
</div>

<!-- Đồng nghiệp cùng phòng ban -->
@if($colleagues->isNotEmpty())
    <div class="mt-4">
        <h6 class="client-section-heading">Đồng nghiệp cùng {{ $employee->department_name }}</h6>
        <div class="row g-3">
            @foreach($colleagues as $col)
                <div class="col-md-6">
                    <a href="{{ route('client.employee.show', $col->slug) }}" class="client-emp-card p-3 text-decoration-none text-dark">
                        <div class="fw-bold">{{ $col->full_name }}</div>
                        <div class="small text-primary">{{ $col->position_title }}</div>
                        <div class="small text-muted mt-1">Mã NV: {{ $col->employee_code }} • {{ $col->views }} lượt xem</div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection
