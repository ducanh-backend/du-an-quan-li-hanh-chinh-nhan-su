@extends('layouts.client')

@section('title', 'Đăng nhập hệ thống')
@section('full_width', true)

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="wp-auth-card">
            <div class="text-center mb-4">
                <div class="wp-auth-icon mx-auto mb-3">
                    <i class="bi bi-layers-half"></i>
                </div>
                <h4 class="fw-bold text-dark mb-1">Đăng nhập HR Workplace</h4>
                <p class="text-muted small mb-0">Chấm công, Trình OT, Nghỉ phép & Hoạt động Nội bộ</p>
            </div>

            @if(session('local_mail_preview_url'))
                <div class="alert alert-info border-info small mb-3">
                    <div class="fw-bold mb-1"><i class="bi bi-envelope-paper-fill me-1"></i> Hộp thư Local (Xem nhanh Email vừa gửi):</div>
                    <a href="{{ session('local_mail_preview_url') }}" class="btn btn-sm btn-primary mt-1">
                        <i class="bi bi-box-arrow-up-right me-1"></i> {{ session('local_mail_preview_label', 'Mở liên kết trong Email') }}
                    </a>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Địa chỉ Email <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control border-start-0 @error('email') is-invalid @enderror" placeholder="Nhập email công việc của bạn..." required autofocus>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-semibold small mb-0">Mật khẩu <span class="text-danger">*</span></label>
                        <a href="{{ route('password.request') }}" class="small text-decoration-none fw-medium">Quên mật khẩu?</a>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control border-start-0 @error('password') is-invalid @enderror" placeholder="Nhập mật khẩu..." required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="rememberMe">
                    <label class="form-check-label small text-muted" for="rememberMe">Ghi nhớ phiên đăng nhập</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2 mb-3 rounded-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập
                </button>

                <div class="text-center small text-muted">
                    Nhân sự mới chưa có tài khoản?
                    <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Đăng ký kích hoạt ngay</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
