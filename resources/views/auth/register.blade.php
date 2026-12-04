@extends('layouts.client')

@section('title', 'Đăng ký tài khoản')
@section('full_width', true)

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-7 col-lg-5">
        <div class="wp-auth-card">
            <div class="text-center mb-4">
                <div class="wp-auth-icon mx-auto mb-3">
                    <i class="bi bi-person-plus-fill"></i>
                </div>
                <h4 class="fw-bold text-dark mb-1">Đăng ký Tài khoản Thành viên</h4>
                <p class="text-muted small mb-0">Sử dụng email công ty để tự động liên kết với Hồ sơ Nhân sự của bạn</p>
            </div>

            <form action="{{ route('register.post') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Họ và tên <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="VD: Nguyễn Văn A" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email công việc <span class="text-danger">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="VD: nguyenvana@hr.vn" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text small">Hệ thống sẽ gửi Email chứa liên kết kích hoạt tới địa chỉ này.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Mật khẩu <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Tối thiểu 6 ký tự..." required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold small">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                    <input type="password" name="password_confirmation" class="form-control" placeholder="Nhập lại mật khẩu..." required>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2 mb-3">
                    <i class="bi bi-envelope-check-fill me-1"></i> Đăng ký & Gửi Email kích hoạt
                </button>

                <div class="text-center small text-muted">
                    Đã có tài khoản?
                    <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Đăng nhập tại đây</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
