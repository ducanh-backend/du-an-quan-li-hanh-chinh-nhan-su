@extends('layouts.admin')

@section('title', 'Cấu hình Thông tin Doanh nghiệp')
@section('breadcrumb_parent', 'Hệ thống & Bảo mật')
@section('breadcrumb_current', 'Cấu hình Doanh nghiệp')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="erp-page-title mb-0">Cấu hình Thông tin Pháp nhân Doanh nghiệp (Bên A)</h1>
        <small class="text-muted">Mọi thay đổi tại đây sẽ tự động đồng bộ sang Hợp đồng Điện tử, Tờ trình OT, Con dấu đỏ và Tiêu đề Báo cáo Excel (.xlsx)</small>
    </div>
    <a href="{{ route('admin.document-templates.index') }}" class="erp-btn-action active-action">
        <i class="bi bi-journal-text"></i> Quản lý Mẫu Hợp đồng & Luật
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.settings.update') }}" method="POST">
        @csrf
        @method('PUT')

        <h6 class="fw-bold text-primary mb-3"><i class="bi bi-building-gear me-2"></i>1. Thông tin Pháp nhân & Con dấu Điện tử</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label fw-semibold small">Tên đầy đủ Doanh nghiệp (Bên A) <span class="text-danger">*</span></label>
                <input type="text" name="company_name" value="{{ old('company_name', $setting->company_name) }}"
                       class="form-control @error('company_name') is-invalid @enderror" required>
                @error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Tên viết tắt trên Con dấu đỏ <span class="text-danger">*</span></label>
                <input type="text" name="company_short_name" value="{{ old('company_short_name', $setting->company_short_name) }}"
                       class="form-control @error('company_short_name') is-invalid @enderror" placeholder="VD: CÔNG TY CP ABC" required>
                @error('company_short_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Mã số Doanh nghiệp (MST)</label>
                <input type="text" name="tax_code" value="{{ old('tax_code', $setting->tax_code) }}" class="form-control" placeholder="VD: 0108899668">
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold small">Tên Đơn vị / Phòng Hành chính - Nhân sự <span class="text-danger">*</span></label>
                <input type="text" name="hr_department_name" value="{{ old('hr_department_name', $setting->hr_department_name) }}"
                       class="form-control @error('hr_department_name') is-invalid @enderror" required>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Địa danh ký văn bản (Tỉnh/TP) <span class="text-danger">*</span></label>
                <input type="text" name="city" value="{{ old('city', $setting->city) }}"
                       class="form-control @error('city') is-invalid @enderror" placeholder="VD: Hà Nội / TP. Hồ Chí Minh" required>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Điện thoại liên hệ</label>
                <input type="text" name="phone" value="{{ old('phone', $setting->phone) }}" class="form-control">
            </div>

            <div class="col-md-8">
                <label class="form-label fw-semibold small">Địa chỉ Trụ sở chính</label>
                <input type="text" name="address" value="{{ old('address', $setting->address) }}" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Email Phòng Hành chính</label>
                <input type="email" name="email" value="{{ old('email', $setting->email) }}" class="form-control">
            </div>
        </div>

        <hr class="my-4">

        <h6 class="fw-bold text-primary mb-3"><i class="bi bi-person-badge-fill me-2"></i>2. Đại diện Pháp luật & Quy chế Chung (Biến trộn tự động)</h6>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold small">Người đại diện ký Hợp đồng (Bên A) <span class="text-danger">*</span></label>
                <input type="text" name="representative_name" value="{{ old('representative_name', $setting->representative_name) }}"
                       class="form-control @error('representative_name') is-invalid @enderror" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold small">Chức vụ Người đại diện <span class="text-danger">*</span></label>
                <input type="text" name="representative_title" value="{{ old('representative_title', $setting->representative_title) }}"
                       class="form-control @error('representative_title') is-invalid @enderror" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold small">Thời giờ làm việc chuẩn (<code>@{{GIO_LAM_VIEC}}</code>) <span class="text-danger">*</span></label>
                <input type="text" name="work_hours_text" value="{{ old('work_hours_text', $setting->work_hours_text) }}"
                       class="form-control @error('work_hours_text') is-invalid @enderror" required>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold small">Kỳ hạn & Hình thức trả lương (<code>@{{NGAY_TRA_LUONG}}</code>) <span class="text-danger">*</span></label>
                <input type="text" name="payday_text" value="{{ old('payday_text', $setting->payday_text) }}"
                       class="form-control @error('payday_text') is-invalid @enderror" required>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="submit" class="btn btn-primary fw-semibold px-4">
                <i class="bi bi-check2-circle me-1"></i> Lưu Cấu hình Doanh nghiệp
            </button>
        </div>
    </form>
</div>
@endsection
