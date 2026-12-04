@extends('layouts.admin')

@section('title', 'Chỉnh sửa Hợp đồng Hành chính - ' . $vendorContract->contract_code)
@section('breadcrumb_parent', 'Hợp đồng Hành chính & NCC')
@section('breadcrumb_current', 'Cập nhật: ' . $vendorContract->contract_code)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Cập nhật Hợp đồng Hành chính: {{ $vendorContract->contract_code }}</h1>
    <a href="{{ route('admin.vendor-contracts.show', $vendorContract->id) }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại chi tiết
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.vendor-contracts.update', $vendorContract->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Số Hợp đồng <span class="text-danger">*</span></label>
                <input type="text" name="contract_code" value="{{ old('contract_code', $vendorContract->contract_code) }}" class="form-control @error('contract_code') is-invalid @enderror" required>
                @error('contract_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold small">Tên / Nội dung Hợp đồng <span class="text-danger">*</span></label>
                <input type="text" name="title" value="{{ old('title', $vendorContract->title) }}" class="form-control" required>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Nhóm Dịch vụ Hành chính <span class="text-danger">*</span></label>
                <select name="category" class="form-select" required>
                    @foreach(\App\Models\VendorContract::CATEGORIES as $cKey => $cLabel)
                        <option value="{{ $cKey }}" {{ old('category', $vendorContract->category) === $cKey ? 'selected' : '' }}>{{ $cLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold small">Tên Nhà cung cấp <span class="text-danger">*</span></label>
                <input type="text" name="vendor_name" value="{{ old('vendor_name', $vendorContract->vendor_name) }}" class="form-control" required>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Mã số thuế Đối tác</label>
                <input type="text" name="vendor_tax_code" value="{{ old('vendor_tax_code', $vendorContract->vendor_tax_code) }}" class="form-control">
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Người đại diện Đối tác</label>
                <input type="text" name="vendor_representative" value="{{ old('vendor_representative', $vendorContract->vendor_representative) }}" class="form-control">
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Điện thoại</label>
                <input type="text" name="vendor_phone" value="{{ old('vendor_phone', $vendorContract->vendor_phone) }}" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Email Đối tác</label>
                <input type="email" name="vendor_email" value="{{ old('vendor_email', $vendorContract->vendor_email) }}" class="form-control">
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold small">Địa chỉ trụ sở Đối tác</label>
                <input type="text" name="vendor_address" value="{{ old('vendor_address', $vendorContract->vendor_address) }}" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Tổng giá trị Hợp đồng (VNĐ) <span class="text-danger">*</span></label>
                <input type="number" name="contract_value" value="{{ old('contract_value', (int) $vendorContract->contract_value) }}" min="0" step="100000" class="form-control" required>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Chu kỳ thanh toán</label>
                <select name="payment_cycle" class="form-select">
                    @foreach(\App\Models\VendorContract::PAYMENT_CYCLES as $pKey => $pLabel)
                        <option value="{{ $pKey }}" {{ old('payment_cycle', $vendorContract->payment_cycle) === $pKey ? 'selected' : '' }}>{{ $pLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Cảnh báo hết hạn trước (Ngày)</label>
                <input type="number" name="remind_days_before" value="{{ old('remind_days_before', $vendorContract->remind_days_before) }}" min="1" max="365" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Ngày bắt đầu <span class="text-danger">*</span></label>
                <input type="date" name="start_date" value="{{ old('start_date', optional($vendorContract->start_date)->format('Y-m-d')) }}" class="form-control" required>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Ngày hết hạn</label>
                <input type="date" name="end_date" value="{{ old('end_date', optional($vendorContract->end_date)->format('Y-m-d')) }}" class="form-control">
            </div>

            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="auto_renew" value="1" id="vcAutoRenew" {{ old('auto_renew', $vendorContract->auto_renew) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="vcAutoRenew">Tự động gia hạn</label>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold small">Thay thế bản Scan PDF / Ảnh (nếu cần)</label>
                <input type="file" name="attachment_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control">
                @if($vendorContract->attachment_path)
                    <div class="form-text">Đang lưu: <a href="{{ asset($vendorContract->attachment_path) }}" target="_blank">Xem file hiện tại</a></div>
                @endif
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold small">Ghi chú & Cam kết dịch vụ</label>
                <textarea name="notes" rows="3" class="form-control">{{ old('notes', $vendorContract->notes) }}</textarea>
            </div>
        </div>

        <hr class="my-4">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.vendor-contracts.show', $vendorContract->id) }}" class="erp-btn-detail px-3 py-2">Hủy</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-check2-circle"></i> Lưu thay đổi
            </button>
        </div>
    </form>
</div>
@endsection
