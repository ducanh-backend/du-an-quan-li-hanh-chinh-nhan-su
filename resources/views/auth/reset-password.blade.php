@extends('layouts.client')

@section('title', 'Đặt lại mật khẩu mới')
@section('full_width', true)

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="wp-auth-card">
            <div class="text-center mb-4">
                <div class="wp-auth-icon mx-auto mb-3">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h4 class="fw-bold text-dark mb-1">Đặt lại Mật khẩu Mới</h4>
                <p class="text-muted small mb-0">Vui lòng nhập mật khẩu mới cho tài khoản của bạn</p>
            </div>

            <form action="{{ route('password.update') }}" method="POST">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Địa chỉ Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Mật khẩu mới <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Tối thiểu 6 ký tự..." required autofocus>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold small">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                    <input type="password" name="password_confirmation" class="form-control" placeholder="Nhập lại mật khẩu mới..." required>
                </div>

                <button type="submit" class="btn btn-success w-100 fw-semibold py-2">
                    <i class="bi bi-check2-circle me-1"></i> Xác nhận đổi mật khẩu
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
