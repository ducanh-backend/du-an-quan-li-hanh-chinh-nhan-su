@extends('layouts.admin')

@section('title', 'Cấp tài khoản nhân sự mới')
@section('breadcrumb_parent', 'Quản lý Tài khoản')
@section('breadcrumb_current', 'Cấp tài khoản mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Cấp tài khoản đăng nhập nội bộ</h1>
    <a href="{{ route('admin.users.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.users.store') }}" method="POST">
        @csrf

        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-semibold">Chọn Hồ sơ Nhân sự cần cấp tài khoản (Tự động điền Họ tên & Email)</label>
                <select name="employee_id" id="erpUserEmployeeSelect" class="form-select @error('employee_id') is-invalid @enderror">
                    <option value="">-- Không gắn hồ sơ / Hoặc chọn nhân sự chưa có tài khoản --</option>
                    @foreach($availableEmployees as $emp)
                        <option value="{{ $emp->id }}"
                            data-name="{{ $emp->full_name }}"
                            data-email="{{ $emp->email }}"
                            {{ (string) old('employee_id', $selectedEmployeeId) === (string) $emp->id ? 'selected' : '' }}>
                            [{{ $emp->employee_code }}] {{ $emp->full_name }} — {{ $emp->email }} ({{ $emp->department->name ?? '' }})
                        </option>
                    @endforeach
                </select>
                @error('employee_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Họ và tên hiển thị <span class="text-danger">*</span></label>
                <input type="text" name="name" id="erpUserNameInput" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="VD: Nguyễn Văn A" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Email đăng nhập <span class="text-danger">*</span></label>
                <input type="email" name="email" id="erpUserEmailInput" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="VD: nguyenvana@gmail.com" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Mật khẩu khởi tạo <span class="text-danger">*</span></label>
                <input type="text" name="password" value="{{ old('password', '12345678') }}" class="form-control @error('password') is-invalid @enderror" required>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Mặc định: <code>12345678</code> (Nhân viên có thể đổi lại qua Quên mật khẩu).</div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Vai trò phân quyền (RBAC 4 cấp) <span class="text-danger">*</span></label>
                <select name="role" class="form-select @error('role') is-invalid @enderror">
                    @foreach(\App\Models\User::ROLES as $rKey => $rLabel)
                        <option value="{{ $rKey }}" {{ old('role', 'employee') === $rKey ? 'selected' : '' }}>{{ $rLabel }}</option>
                    @endforeach
                </select>
                @error('role')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Hình thức kích hoạt <span class="text-danger">*</span></label>
                <select name="activation_mode" class="form-select">
                    <option value="immediate" {{ old('activation_mode', 'immediate') === 'immediate' ? 'selected' : '' }}>Kích hoạt ngay (Đăng nhập được luôn)</option>
                    <option value="email" {{ old('activation_mode') === 'email' ? 'selected' : '' }}>Gửi Email kích hoạt tới hộp thư nhân sự</option>
                </select>
            </div>
        </div>

        <hr class="my-4">

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.users.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-check2-circle"></i> Cấp Tài khoản
            </button>
        </div>
    </form>
</div>
@endsection
