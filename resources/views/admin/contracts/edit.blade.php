@extends('layouts.admin')

@section('title', 'Chi tiết & Thanh lý Hợp đồng')
@section('breadcrumb_parent', 'Quản lý Hợp đồng')
@section('breadcrumb_current', 'Hợp đồng: ' . $contract->contract_code)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Cập nhật & chấm dứt hợp đồng ({{ $contract->contract_code }})</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.contracts.index') }}" class="erp-btn-detail">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
        @if($contract->status === 'active')
            <form action="{{ route('admin.contracts.terminate', $contract->id) }}" method="POST" onsubmit="return confirm('Xác nhận CHẤM DỨT HỢP ĐỒNG này? Nhân sự sẽ tự động chuyển sang trạng thái ĐÃ NGHỈ VIỆC.');">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm btn-danger px-3 py-1">
                    <i class="bi bi-file-earmark-x"></i> Chấm dứt HĐ (Nghỉ việc)
                </button>
            </form>
        @endif
    </div>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.contracts.update', $contract->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Số Hợp đồng <span class="text-danger">*</span></label>
                <input type="text" name="contract_code" value="{{ old('contract_code', $contract->contract_code) }}" class="form-control @error('contract_code') is-invalid @enderror" required>
                @error('contract_code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-8">
                <label class="form-label fw-semibold">Nhân sự ký hợp đồng <span class="text-danger">*</span></label>
                <select name="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ (string) old('employee_id', $contract->employee_id) === (string) $emp->id ? 'selected' : '' }}>
                            [{{ $emp->employee_code }}] {{ $emp->full_name }} — {{ $emp->department->name ?? 'Chưa phân phòng' }}
                        </option>
                    @endforeach
                </select>
                @error('employee_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Loại hợp đồng <span class="text-danger">*</span></label>
                <select name="contract_type" class="form-select @error('contract_type') is-invalid @enderror" required>
                    @foreach(\App\Models\Contract::CONTRACT_TYPES as $type)
                        <option value="{{ $type }}" {{ old('contract_type', $contract->contract_type) === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
                @error('contract_type')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Mức lương ký HĐ (VNĐ) <span class="text-danger">*</span></label>
                <input type="number" name="base_salary" value="{{ old('base_salary', (int) $contract->base_salary) }}" min="0" step="100000" class="form-control @error('base_salary') is-invalid @enderror" required>
                @error('base_salary')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Trạng thái hợp đồng <span class="text-danger">*</span></label>
                <select name="status" class="form-select @error('status') is-invalid @enderror">
                    @foreach(\App\Models\Contract::STATUS_LABELS as $key => $label)
                        <option value="{{ $key }}" {{ old('status', $contract->status) === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text text-danger">Chọn "Đã chấm dứt" sẽ tự động chuyển nhân viên sang Đã nghỉ việc.</div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Ngày bắt đầu hiệu lực <span class="text-danger">*</span></label>
                <input type="date" name="start_date" value="{{ old('start_date', optional($contract->start_date)->format('Y-m-d')) }}" class="form-control @error('start_date') is-invalid @enderror" required>
                @error('start_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Ngày hết hạn</label>
                <input type="date" name="end_date" value="{{ old('end_date', optional($contract->end_date)->format('Y-m-d')) }}" class="form-control @error('end_date') is-invalid @enderror">
                @error('end_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Ngày chấm dứt hợp đồng (Nghỉ việc)</label>
                <input type="date" name="terminated_at" value="{{ old('terminated_at', optional($contract->terminated_at)->format('Y-m-d')) }}" class="form-control @error('terminated_at') is-invalid @enderror">
                @error('terminated_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Lý do chấm dứt hợp đồng / Nghỉ việc</label>
                <textarea name="termination_reason" rows="2" class="form-control @error('termination_reason') is-invalid @enderror" placeholder="Ghi rõ lý do chấm dứt hợp đồng (VD: Nhân sự xin nghỉ việc theo nguyện vọng cá nhân)...">{{ old('termination_reason', $contract->termination_reason) }}</textarea>
                @error('termination_reason')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Ghi chú hợp đồng</label>
                <textarea name="notes" rows="2" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $contract->notes) }}</textarea>
                @error('notes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr class="my-4">

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.contracts.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-save"></i> Lưu thay đổi
            </button>
        </div>
    </form>
</div>
@endsection
