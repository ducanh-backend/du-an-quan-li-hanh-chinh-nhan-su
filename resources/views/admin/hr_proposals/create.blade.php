@extends('layouts.admin')

@section('title', 'Lập Tờ trình Đề xuất Lương / Bổ nhiệm')
@section('breadcrumb_parent', 'Tờ trình & Đề xuất')
@section('breadcrumb_current', 'Lập tờ trình mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Lập Tờ trình Đề xuất Chuyển chính / Tăng lương / Bổ nhiệm</h1>
    <a href="{{ route('admin.hr-proposals.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.hr-proposals.store') }}" method="POST">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Số hiệu Tờ trình <span class="text-danger">*</span></label>
                <input type="text" name="proposal_code" value="{{ old('proposal_code', $suggestedCode) }}" class="form-control @error('proposal_code') is-invalid @enderror" required>
                @error('proposal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-8">
                <label class="form-label fw-semibold small">Loại Tờ trình Đề xuất <span class="text-danger">*</span></label>
                <select name="proposal_type" class="form-select" required>
                    @foreach(\App\Models\HrProposal::TYPES as $tKey => $tLabel)
                        <option value="{{ $tKey }}" {{ old('proposal_type', 'salary_adjustment') === $tKey ? 'selected' : '' }}>{{ $tLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold small">Nhân sự được đề xuất <span class="text-danger">*</span></label>
                <select name="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                    <option value="">-- Chọn Nhân sự --</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ (string) old('employee_id', $selectedEmployeeId) === (string) $emp->id ? 'selected' : '' }}>
                            [{{ $emp->employee_code }}] {{ $emp->full_name }} — {{ $emp->position_title }} ({{ $emp->department->name ?? '' }})
                        </option>
                    @endforeach
                </select>
                @error('employee_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Mức lương đề xuất mới (VNĐ) <span class="text-danger">*</span></label>
                <input type="number" name="proposed_salary" value="{{ old('proposed_salary', 15000000) }}" min="0" step="100000" class="form-control @error('proposed_salary') is-invalid @enderror" required>
                @error('proposed_salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Ngày dự kiến áp dụng <span class="text-danger">*</span></label>
                <input type="date" name="effective_date" value="{{ old('effective_date', date('Y-m-d')) }}" class="form-control" required>
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold small">Chức danh đề xuất mới (Để trống nếu giữ nguyên)</label>
                <input type="text" name="proposed_position" value="{{ old('proposed_position') }}" class="form-control" placeholder="VD: Trưởng phòng Kinh doanh / Senior Developer">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Phòng ban mới (Nếu có luân chuyển)</label>
                <select name="proposed_department_id" class="form-select">
                    <option value="">-- Giữ nguyên phòng ban hiện tại --</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ old('proposed_department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }} ({{ $dept->code }})</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Tự nâng quyền hệ thống (RBAC)</label>
                <select name="promote_to_role" class="form-select">
                    <option value="">-- Giữ nguyên quyền cũ --</option>
                    <option value="manager" {{ old('promote_to_role') === 'manager' ? 'selected' : '' }}>Trưởng Phòng ban (manager)</option>
                    <option value="hr_staff" {{ old('promote_to_role') === 'hr_staff' ? 'selected' : '' }}>Chuyên viên HCNS (hr_staff)</option>
                    <option value="employee" {{ old('promote_to_role') === 'employee' ? 'selected' : '' }}>Nhân viên (employee)</option>
                </select>
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="assign_as_dept_manager" value="1" id="propAssignMgr" {{ old('assign_as_dept_manager') ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="propAssignMgr">
                        Tự động cập nhật nhân sự này làm <strong>Trưởng phòng ban</strong> (ghi vào bảng Phòng ban khi Phụ lục bổ nhiệm được ký hiệu lực)
                    </label>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold small">Đánh giá kết quả công việc, thành tích & Lý do đề xuất <span class="text-danger">*</span></label>
                <textarea name="reason" rows="4" class="form-control @error('reason') is-invalid @enderror"
                          placeholder="Trình bày cụ thể KPI đạt được trong thời gian thử việc / giai đoạn công tác, đóng góp nổi bật và căn cứ đề xuất mức lương/chức vụ mới..." required>{{ old('reason') }}</textarea>
                @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <hr class="my-4">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.hr-proposals.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-send-fill"></i> Gửi Tờ trình Đề xuất
            </button>
        </div>
    </form>
</div>
@endsection
