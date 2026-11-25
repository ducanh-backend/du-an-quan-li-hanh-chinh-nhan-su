@extends('layouts.admin')

@section('title', 'Bổ sung / Điều chỉnh Chấm công')
@section('breadcrumb_parent', 'Theo dõi Chấm công')
@section('breadcrumb_current', 'Bổ sung / Điều chỉnh công')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Bổ sung / Điều chỉnh dữ liệu chấm công</h1>
    <a href="{{ route('admin.attendances.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại bảng công
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.attendances.store') }}" method="POST">
        @csrf

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nhân sự <span class="text-danger">*</span></label>
                <select name="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                    <option value="">-- Chọn Nhân sự --</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ (string) old('employee_id', $selectedEmployeeId) === (string) $emp->id ? 'selected' : '' }}>
                            [{{ $emp->employee_code }}] {{ $emp->full_name }} — {{ $emp->department->name ?? '' }}
                        </option>
                    @endforeach
                </select>
                @error('employee_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Ngày làm việc <span class="text-danger">*</span></label>
                <input type="date" name="work_date" value="{{ old('work_date', date('Y-m-d')) }}" class="form-control @error('work_date') is-invalid @enderror" required>
                @error('work_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Trạng thái công <span class="text-danger">*</span></label>
                <select name="status" class="form-select @error('status') is-invalid @enderror">
                    @foreach(\App\Models\Attendance::STATUS_LABELS as $key => $label)
                        <option value="{{ $key }}" {{ old('status', 'present') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Giờ vào ca (Check-in)</label>
                <input type="time" name="check_in" value="{{ old('check_in', '08:00') }}" class="form-control @error('check_in') is-invalid @enderror">
                @error('check_in')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Giờ tan ca (Check-out)</label>
                <input type="time" name="check_out" value="{{ old('check_out', '17:30') }}" class="form-control @error('check_out') is-invalid @enderror">
                @error('check_out')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Hệ thống sẽ tự động tính tổng số giờ làm việc (đã trừ 1h nghỉ trưa).</div>
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Ghi chú điều chỉnh</label>
                <input type="text" name="note" value="{{ old('note') }}" class="form-control @error('note') is-invalid @enderror" placeholder="VD: Bổ sung công do nhân sự quên bấm Check-in...">
                @error('note')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr class="my-4">

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.attendances.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-check2-circle"></i> Lưu Bảng công
            </button>
        </div>
    </form>
</div>
@endsection
