@extends('layouts.admin')

@section('title', 'Trình Đơn đăng ký Làm thêm giờ (OT)')
@section('breadcrumb_parent', 'Quản lý Đơn tăng ca (OT)')
@section('breadcrumb_current', 'Trình đơn đăng ký OT')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Lập tờ trình & phiếu đăng ký làm thêm giờ (OT)</h1>
    <a href="{{ route('admin.overtime-requests.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.overtime-requests.store') }}" method="POST">
        @csrf

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Số hiệu Tờ trình OT <span class="text-danger">*</span></label>
                <input type="text" name="request_code" value="{{ old('request_code', $suggestedCode) }}" class="form-control @error('request_code') is-invalid @enderror" required>
                @error('request_code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-8">
                <label class="form-label fw-semibold">Nhân sự đăng ký làm thêm giờ <span class="text-danger">*</span></label>
                <select name="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                    <option value="">-- Chọn Nhân sự --</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ (string) old('employee_id', $selectedEmployeeId) === (string) $emp->id ? 'selected' : '' }}>
                            [{{ $emp->employee_code }}] {{ $emp->full_name }} — {{ $emp->department->name ?? 'Chưa phân phòng' }} (TP: {{ $emp->department->manager_name ?? '---' }})
                        </option>
                    @endforeach
                </select>
                @error('employee_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Hệ thống sẽ tự động điền toàn bộ hồ sơ nhân sự và tên Trưởng phòng vào Bản điện tử A4.</div>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Ngày đăng ký tăng ca <span class="text-danger">*</span></label>
                <input type="date" name="ot_date" value="{{ old('ot_date', date('Y-m-d')) }}" class="form-control @error('ot_date') is-invalid @enderror" required>
                @error('ot_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Từ giờ <span class="text-danger">*</span></label>
                <input type="time" name="start_time" value="{{ old('start_time', '17:30') }}" class="form-control @error('start_time') is-invalid @enderror" required>
                @error('start_time')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Đến giờ <span class="text-danger">*</span></label>
                <input type="time" name="end_time" value="{{ old('end_time', '20:30') }}" class="form-control @error('end_time') is-invalid @enderror" required>
                @error('end_time')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Loại ngày tăng ca <span class="text-danger">*</span></label>
                <select name="ot_type" class="form-select @error('ot_type') is-invalid @enderror">
                    @foreach(\App\Models\OvertimeRequest::OT_TYPES as $val => $text)
                        <option value="{{ $val }}" {{ old('ot_type') === $val ? 'selected' : '' }}>{{ $text }}</option>
                    @endforeach
                </select>
                @error('ot_type')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Lý do & Nội dung công việc làm thêm giờ <span class="text-danger">*</span></label>
                <textarea name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror" placeholder="VD: Triển khai nâng cấp hệ thống định kỳ và hoàn thiện hồ sơ báo cáo theo yêu cầu của Trưởng bộ phận..." required>{{ old('reason') }}</textarea>
                @error('reason')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Kết quả / Sản phẩm bàn giao dự kiến sau ca OT</label>
                <input type="text" name="deliverable" value="{{ old('deliverable') }}" class="form-control @error('deliverable') is-invalid @enderror" placeholder="VD: Hoàn thành 100% hạng mục bàn giao và gửi biên bản nghiệm thu">
                @error('deliverable')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr class="my-4">

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.overtime-requests.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-file-earmark-richtext"></i> Khởi tạo Bản điện tử A4 & Chuyển tới Ký số
            </button>
        </div>
    </form>
</div>
@endsection
