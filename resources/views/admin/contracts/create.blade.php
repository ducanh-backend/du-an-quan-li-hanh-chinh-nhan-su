@extends('layouts.admin')

@section('title', 'Ký Hợp đồng Lao động mới')
@section('breadcrumb_parent', 'Quản lý Hợp đồng')
@section('breadcrumb_current', 'Ký hợp đồng mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Ký hợp đồng lao động mới</h1>
    <a href="{{ route('admin.contracts.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.contracts.store') }}" method="POST">
        @csrf

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Số Hợp đồng <span class="text-danger">*</span></label>
                <input type="text" name="contract_code" value="{{ old('contract_code', $suggestedCode) }}" class="form-control @error('contract_code') is-invalid @enderror" required>
                @error('contract_code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-8">
                <label class="form-label fw-semibold">Nhân sự ký hợp đồng <span class="text-danger">*</span></label>
                <select name="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                    <option value="">-- Chọn Nhân sự --</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ (string) old('employee_id', $selectedEmployeeId) === (string) $emp->id ? 'selected' : '' }}>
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
                        <option value="{{ $type }}" {{ old('contract_type', 'Hợp đồng 1 năm') === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
                @error('contract_type')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Mức lương ký HĐ (VNĐ) <span class="text-danger">*</span></label>
                <input type="number" name="base_salary" value="{{ old('base_salary', 12000000) }}" min="0" step="100000" class="form-control @error('base_salary') is-invalid @enderror" required>
                @error('base_salary')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Trạng thái hợp đồng <span class="text-danger">*</span></label>
                <select name="status" class="form-select @error('status') is-invalid @enderror">
                    @foreach(\App\Models\Contract::STATUS_LABELS as $key => $label)
                        <option value="{{ $key }}" {{ old('status', 'active') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Ngày bắt đầu hiệu lực <span class="text-danger">*</span></label>
                <input type="date" name="start_date" value="{{ old('start_date', date('Y-m-d')) }}" class="form-control @error('start_date') is-invalid @enderror" required>
                @error('start_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Ngày hết hạn (Bỏ trống nếu Không thời hạn)</label>
                <input type="date" name="end_date" value="{{ old('end_date') }}" class="form-control @error('end_date') is-invalid @enderror">
                @error('end_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Ghi chú & Điều khoản hợp đồng</label>
                <textarea name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" placeholder="Ghi chú chế độ đãi ngộ, phụ cấp hoặc điều khoản bổ sung...">{{ old('notes') }}</textarea>
                @error('notes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr class="my-4">

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.contracts.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-check2-circle"></i> Lưu Hợp đồng
            </button>
        </div>
    </form>
</div>
@endsection
