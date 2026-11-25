@extends('layouts.admin')

@section('title', 'Tiếp nhận Hồ sơ Nhân sự')
@section('breadcrumb_parent', 'Quản lý hồ sơ nhân sự')
@section('breadcrumb_current', 'Tiếp nhận hồ sơ mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Tiếp nhận hồ sơ nhân sự mới</h1>
    <a href="{{ route('admin.employees.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

@if($departments->isEmpty())
    <div class="alert alert-warning d-flex align-items-center justify-content-between py-2">
        <div>
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            <strong>Chưa có Phòng ban nào đang hoạt động!</strong> Vui lòng tạo Phòng ban trước khi tiếp nhận Nhân sự.
        </div>
        <a href="{{ route('admin.departments.create') }}" class="erp-btn-search">
            <i class="bi bi-plus-circle"></i> Tạo Phòng ban
        </a>
    </div>
@endif

<form action="{{ route('admin.employees.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="row g-3">
        <!-- Cột trái: Thông tin Cá nhân & Liên hệ -->
        <div class="col-lg-8">
            <div class="erp-card">
                <div class="erp-card-header">
                    <span class="fw-bold text-dark"><i class="bi bi-person-vcard text-primary me-2"></i>1. Thông tin Cá nhân & Liên hệ</span>
                </div>
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Mã Nhân viên <span class="text-danger">*</span></label>
                            <input type="text" name="employee_code" value="{{ old('employee_code', $suggestedCode) }}" class="form-control @error('employee_code') is-invalid @enderror" required>
                            @error('employee_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Họ và tên Nhân sự <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-control @error('full_name') is-invalid @enderror" placeholder="VD: Trần Thị Minh Ánh" required>
                            @error('full_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Giới tính <span class="text-danger">*</span></label>
                            <select name="gender" class="form-select @error('gender') is-invalid @enderror">
                                <option value="Nam" {{ old('gender') === 'Nam' ? 'selected' : '' }}>Nam</option>
                                <option value="Nữ" {{ old('gender') === 'Nữ' ? 'selected' : '' }}>Nữ</option>
                                <option value="Khác" {{ old('gender') === 'Khác' ? 'selected' : '' }}>Khác</option>
                            </select>
                            @error('gender')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Ngày sinh</label>
                            <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-control @error('date_of_birth') is-invalid @enderror">
                            @error('date_of_birth')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Số CCCD / CMND</label>
                            <input type="text" name="identity_number" value="{{ old('identity_number') }}" class="form-control @error('identity_number') is-invalid @enderror" placeholder="VD: 001202008899">
                            @error('identity_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email công việc <span class="text-danger">*</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="VD: anhttm@vnsky.vn" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Số điện thoại</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="VD: 0777117579">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Địa chỉ thường trú / Nơi ở hiện tại</label>
                            <input type="text" name="address" value="{{ old('address') }}" class="form-control @error('address') is-invalid @enderror" placeholder="VD: Quận Cầu Giấy, TP. Hà Nội">
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Ghi chú Hồ sơ / Đánh giá năng lực</label>
                            <textarea name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" placeholder="Ghi chú bằng cấp, kinh nghiệm chuyên môn...">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cột phải: Phòng ban, Hợp đồng & Xem trước ảnh thẻ -->
        <div class="col-lg-4">
            <div class="erp-card">
                <div class="erp-card-header">
                    <span class="fw-bold text-dark"><i class="bi bi-briefcase text-primary me-2"></i>2. Phòng ban & Hợp đồng</span>
                </div>
                <div class="p-4">
                    <!-- Khung xem trước ảnh thẻ tức thì (Live Avatar Preview) -->
                    <div class="text-center mb-3">
                        <img id="erpAvatarPreview" src="" alt="Preview" class="erp-avatar-preview d-none mx-auto mb-2">
                        <div id="erpAvatarPlaceholder" class="erp-avatar-preview bg-primary-subtle text-primary d-flex align-items-center justify-content-center mx-auto mb-2 fs-2 fw-bold">
                            <i class="bi bi-person-bounding-box"></i>
                        </div>
                        <input type="file" id="erpAvatarInput" name="avatar" accept="image/*" class="form-control form-control-sm @error('avatar') is-invalid @enderror">
                        @error('avatar')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phòng ban trực thuộc <span class="text-danger">*</span></label>
                        <select name="department_id" class="form-select @error('department_id') is-invalid @enderror" required>
                            <option value="">-- Chọn Phòng ban --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ (string) old('department_id') === (string) $dept->id ? 'selected' : '' }}>
                                    [{{ $dept->code }}] {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('department_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Chức vụ <span class="text-danger">*</span></label>
                        <input type="text" name="position_title" value="{{ old('position_title') }}" class="form-control @error('position_title') is-invalid @enderror" placeholder="VD: Chuyên viên Hành chính" required>
                        @error('position_title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Loại hợp đồng <span class="text-danger">*</span></label>
                        <select name="contract_type" class="form-select @error('contract_type') is-invalid @enderror">
                            @foreach(['Thử việc 2 tháng', 'Hợp đồng 1 năm', 'Hợp đồng 3 năm', 'Không xác định thời hạn'] as $type)
                                <option value="{{ $type }}" {{ old('contract_type', 'Hợp đồng 1 năm') === $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                        @error('contract_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Lương cơ bản (VNĐ) <span class="text-danger">*</span></label>
                        <input type="number" name="base_salary" value="{{ old('base_salary', 12000000) }}" min="0" step="100000" class="form-control @error('base_salary') is-invalid @enderror" required>
                        @error('base_salary')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ngày vào làm <span class="text-danger">*</span></label>
                        <input type="date" name="hire_date" value="{{ old('hire_date', date('Y-m-d')) }}" class="form-control @error('hire_date') is-invalid @enderror" required>
                        @error('hire_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Trạng thái xử lý <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror">
                            @foreach(\App\Models\Employee::STATUS_LABELS as $key => $label)
                                <option value="{{ $key }}" {{ old('status', 'active') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }}>
                        <label class="form-check-label fw-medium" for="is_featured">Đánh dấu Nhân sự tiêu biểu / Ưu tiên</label>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('admin.employees.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
                        <button type="submit" class="erp-btn-search px-4 py-2">
                            <i class="bi bi-check2-circle"></i> Lưu Hồ sơ
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
