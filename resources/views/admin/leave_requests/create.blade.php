@extends('layouts.admin')

@section('title', 'Lập Đơn xin nghỉ phép')
@section('breadcrumb_parent', 'Quản lý đơn nghỉ phép')
@section('breadcrumb_current', 'Lập đơn nghỉ phép mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Lập đơn xin nghỉ phép & công tác</h1>
    <a href="{{ route('admin.leave-requests.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.leave-requests.store') }}" method="POST">
        @csrf

        <div class="row g-3">
            <div class="col-md-12">
                <label class="form-label fw-semibold">Nhân sự xin nghỉ phép <span class="text-danger">*</span></label>
                <select name="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                    <option value="">-- Chọn Nhân sự --</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ (string) old('employee_id', $selectedEmployeeId) === (string) $emp->id ? 'selected' : '' }}>
                            [{{ $emp->employee_code }}] {{ $emp->full_name }} — {{ $emp->department->name ?? 'Chưa phân phòng' }} ({{ $emp->position_title }})
                        </option>
                    @endforeach
                </select>
                @error('employee_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Hình thức / Loại nghỉ phép <span class="text-danger">*</span></label>
                <select name="leave_type" class="form-select @error('leave_type') is-invalid @enderror" required>
                    @foreach(\App\Models\LeaveRequest::LEAVE_TYPES as $value => $text)
                        <option value="{{ $value }}" {{ old('leave_type') === $value ? 'selected' : '' }}>{{ $text }}</option>
                    @endforeach
                </select>
                @error('leave_type')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Ca / Buổi nghỉ <span class="text-danger">*</span></label>
                <select name="leave_session" class="form-select">
                    @foreach(\App\Models\LeaveRequest::SESSIONS as $sKey => $sLabel)
                        <option value="{{ $sKey }}" {{ old('leave_session', 'full_day') === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Trạng thái xử lý <span class="text-danger">*</span></label>
                <select name="status" class="form-select @error('status') is-invalid @enderror">
                    @foreach(\App\Models\LeaveRequest::STATUS_LABELS as $key => $label)
                        <option value="{{ $key }}" {{ old('status', 'pending') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold">Nghỉ từ ngày <span class="text-danger">*</span></label>
                <input type="date" id="erpStartDate" name="start_date" value="{{ old('start_date', date('Y-m-d')) }}" class="form-control @error('start_date') is-invalid @enderror" required>
                @error('start_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold">Đến hết ngày <span class="text-danger">*</span></label>
                <input type="date" id="erpEndDate" name="end_date" value="{{ old('end_date', date('Y-m-d')) }}" class="form-control @error('end_date') is-invalid @enderror" required>
                @error('end_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <span id="erpTotalDaysPreview" class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 w-100">
                    Tổng: 1 ngày
                </span>
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Nội dung / Lý do xin nghỉ phép <span class="text-danger">*</span></label>
                <textarea name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror" placeholder="Nhập lý do cụ thể xin nghỉ phép hoặc nội dung chuyến công tác..." required>{{ old('reason') }}</textarea>
                @error('reason')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Ý kiến phê duyệt của Phòng Hành chính</label>
                <textarea name="admin_note" rows="2" class="form-control @error('admin_note') is-invalid @enderror" placeholder="Ghi chú bàn giao công việc hoặc lý do phê duyệt / từ chối...">{{ old('admin_note') }}</textarea>
                @error('admin_note')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr class="my-4">

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.leave-requests.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-check2-circle"></i> Lưu Đơn nghỉ phép
            </button>
        </div>
    </form>
</div>
@endsection
