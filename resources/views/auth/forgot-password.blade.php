@extends('layouts.client')

@section('title', 'Quên mật khẩu')
@section('full_width', true)

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="wp-auth-card">
            <div class="text-center mb-4">
                <div class="wp-auth-icon mx-auto mb-3">
                    <i class="bi bi-key-fill"></i>
                </div>
                <h4 class="fw-bold text-dark mb-1">Khôi phục Mật khẩu</h4>
                <p class="text-muted small mb-0">Nhập email đã đăng ký để nhận đường dẫn đặt lại mật khẩu mới</p>
            </div>

            @if(session('local_mail_preview_url'))
                <div class="alert alert-info border-info small mb-3">
                    <div class="fw-bold mb-1"><i class="bi bi-envelope-paper-fill me-1"></i> Hộp thư Local (Email khôi phục mật khẩu):</div>
                    <a href="{{ session('local_mail_preview_url') }}" class="btn btn-sm btn-danger mt-1">
                        <i class="bi bi-box-arrow-up-right me-1"></i> {{ session('local_mail_preview_label', 'Mở trang Đặt lại mật khẩu') }}
                    </a>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST">
                @csrf

                <div class="mb-4">
                    <label class="form-label fw-semibold small">Địa chỉ Email tài khoản <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-envelope text-muted"></i></span>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="Nhập email bạn đã đăng ký..." required autofocus>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2 mb-3">
                    <i class="bi bi-send-fill me-1"></i> Gửi Email khôi phục mật khẩu
                </button>

                <div class="text-center small">
                    <a href="{{ route('login') }}" class="text-decoration-none fw-medium">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại trang Đăng nhập
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
