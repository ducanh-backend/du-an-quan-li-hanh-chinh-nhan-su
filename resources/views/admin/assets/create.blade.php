@extends('layouts.admin')

@section('title', 'Nhập Tài sản / Thiết bị mới')
@section('breadcrumb_parent', 'Tài sản & Thiết bị')
@section('breadcrumb_current', 'Nhập thiết bị mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Nhập Tài sản & Thiết bị mới vào kho Hành chính</h1>
    <a href="{{ route('admin.assets.index') }}" class="erp-btn-action">
        <i class="bi bi-arrow-left"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card">
    <form action="{{ route('admin.assets.store') }}" method="POST">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Mã Tài sản <span class="text-danger">*</span></label>
                <input type="text" name="asset_code" value="{{ old('asset_code', $suggestedCode) }}"
                       class="form-control @error('asset_code') is-invalid @enderror" placeholder="VD: TS-LAP-001" required>
                @error('asset_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-8">
                <label class="form-label fw-semibold small">Tên Thiết bị / Tài sản <span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}"
                       class="form-control @error('name') is-invalid @enderror" placeholder="VD: MacBook Pro M3 14 inch 16GB/512GB" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Phân loại thiết bị <span class="text-danger">*</span></label>
                <select name="category" class="form-select">
                    @foreach(\App\Models\Asset::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" {{ old('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Số Serial / Service Tag</label>
                <input type="text" name="serial_number" value="{{ old('serial_number') }}"
                       class="form-control" placeholder="VD: C02X1234ABCD">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Ngày mua / Nhập kho</label>
                <input type="date" name="purchase_date" value="{{ old('purchase_date', date('Y-m-d')) }}" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Giá trị mua (VNĐ)</label>
                <input type="number" name="purchase_price" value="{{ old('purchase_price', 0) }}" min="0" step="100000" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Trạng thái ban đầu</label>
                <select name="status" class="form-select">
                    @foreach(\App\Models\Asset::STATUS_LABELS as $key => $label)
                        <option value="{{ $key }}" {{ old('status', 'available') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Cấp phát ngay cho Nhân sự (Tùy chọn)</label>
                <select name="employee_id" class="form-select">
                    <option value="">-- Để trống (Lưu kho sẵn sàng) --</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ old('employee_id') == $emp->id ? 'selected' : '' }}>
                            [{{ $emp->employee_code }}] {{ $emp->full_name }} ({{ $emp->department->name ?? '' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold small">Ghi chú tình trạng / Phụ kiện đi kèm</label>
                <textarea name="notes" rows="3" class="form-control" placeholder="VD: Kèm sạc zin 70W, túi chống sốc, còn bảo hành chính hãng 12 tháng...">{{ old('notes') }}</textarea>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 mt-3">
                <a href="{{ route('admin.assets.index') }}" class="btn btn-light px-4">Hủy</a>
                <button type="submit" class="btn btn-primary fw-semibold px-4">
                    <i class="bi bi-save2 me-1"></i> Lưu Tài sản
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
