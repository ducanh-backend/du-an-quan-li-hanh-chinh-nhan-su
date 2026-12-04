@extends('layouts.admin')

@section('title', 'Cập nhật Tài khoản Nội bộ')
@section('breadcrumb_parent', 'Quản lý Tài khoản')
@section('breadcrumb_current', 'Cập nhật: ' . $user->email)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Cập nhật tài khoản & phân quyền ({{ $user->email }})</h1>
    <a href="{{ route('admin.users.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.users.update', $user->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-semibold">Liên kết Hồ sơ Nhân sự</label>
                <select name="employee_id" class="form-select @error('employee_id') is-invalid @enderror">
                    <option value="">-- Không liên kết hồ sơ nhân sự --</option>
                    @foreach($availableEmployees as $emp)
                        <option value="{{ $emp->id }}" {{ (string) old('employee_id', $user->employee_id) === (string) $emp->id ? 'selected' : '' }}>
                            [{{ $emp->employee_code }}] {{ $emp->full_name }} — {{ $emp->email }} ({{ $emp->department->name ?? '' }})
                        </option>
                    @endforeach
                </select>
                @error('employee_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Email đăng nhập <span class="text-danger">*</span></label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Đặt lại Mật khẩu mới (Bỏ trống nếu không đổi)</label>
                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Nhập mật khẩu mới nếu muốn reset...">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Vai trò phân quyền (RBAC 4 cấp) <span class="text-danger">*</span></label>
                <select name="role" class="form-select" {{ $user->id === Auth::id() ? 'disabled' : '' }}>
                    @foreach(\App\Models\User::ROLES as $rKey => $rLabel)
                        <option value="{{ $rKey }}" {{ old('role', $user->role) === $rKey ? 'selected' : '' }}>{{ $rLabel }}</option>
                    @endforeach
                </select>
                @if($user->id === Auth::id())
                    <input type="hidden" name="role" value="admin">
                @endif
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                        {{ old('is_active', $user->is_active) ? 'checked' : '' }}
                        {{ $user->id === Auth::id() ? 'disabled' : '' }}>
                    <label class="form-check-label fw-medium" for="is_active">Tài khoản đang hoạt động (Bỏ tích để khóa tài khoản)</label>
                </div>
            </div>
        </div>

        <hr class="my-4">

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.users.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-save"></i> Lưu thay đổi
            </button>
        </div>
    </form>
</div>
@endsection
