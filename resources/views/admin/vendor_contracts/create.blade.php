@extends('layouts.admin')

@section('title', 'Lập Hợp đồng Hành chính & Nhà cung cấp mới')
@section('breadcrumb_parent', 'Hợp đồng Hành chính & NCC')
@section('breadcrumb_current', 'Lập hợp đồng mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Lập Hồ sơ Hợp đồng Hành chính & Nhà cung cấp mới</h1>
    <a href="{{ route('admin.vendor-contracts.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.vendor-contracts.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <h6 class="fw-bold text-primary mb-3"><i class="bi bi-file-earmark-text me-1"></i>1. Thông tin chung Hợp đồng</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Số Hợp đồng <span class="text-danger">*</span></label>
                <input type="text" name="contract_code" value="{{ old('contract_code', $suggestedCode) }}" class="form-control @error('contract_code') is-invalid @enderror" required>
                @error('contract_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold small">Tên / Nội dung Hợp đồng <span class="text-danger">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" placeholder="VD: Hợp đồng thuê mặt bằng Văn phòng Tầng 5" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Nhóm Dịch vụ Hành chính <span class="text-danger">*</span></label>
                <select name="category" class="form-select" required>
                    @foreach(\App\Models\VendorContract::CATEGORIES as $cKey => $cLabel)
                        <option value="{{ $cKey }}" {{ old('category') === $cKey ? 'selected' : '' }}>{{ $cLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <h6 class="fw-bold text-primary mb-3"><i class="bi bi-building me-1"></i>2. Thông tin Đối tác / Nhà cung cấp (Bên B)</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label fw-semibold small">Tên Nhà cung cấp / Đơn vị cung ứng <span class="text-danger">*</span></label>
                <input type="text" name="vendor_name" value="{{ old('vendor_name') }}" class="form-control @error('vendor_name') is-invalid @enderror" placeholder="VD: Công ty TNHH Quản lý Tòa nhà ABC" required>
                @error('vendor_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Mã số thuế Đối tác</label>
                <input type="text" name="vendor_tax_code" value="{{ old('vendor_tax_code') }}" class="form-control">
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Người đại diện Đối tác</label>
                <input type="text" name="vendor_representative" value="{{ old('vendor_representative') }}" class="form-control">
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Điện thoại liên hệ</label>
                <input type="text" name="vendor_phone" value="{{ old('vendor_phone') }}" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Email Đối tác</label>
                <input type="email" name="vendor_email" value="{{ old('vendor_email') }}" class="form-control">
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold small">Địa chỉ trụ sở Đối tác</label>
                <input type="text" name="vendor_address" value="{{ old('vendor_address') }}" class="form-control">
            </div>
        </div>

        <h6 class="fw-bold text-primary mb-3"><i class="bi bi-cash-stack me-1"></i>3. Giá trị, Thời hạn & Bản Scan Chứng từ</h6>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Tổng giá trị Hợp đồng (VNĐ) <span class="text-danger">*</span></label>
                <input type="number" name="contract_value" value="{{ old('contract_value', 0) }}" min="0" step="100000" class="form-control" required>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Chu kỳ thanh toán <span class="text-danger">*</span></label>
                <select name="payment_cycle" class="form-select">
                    @foreach(\App\Models\VendorContract::PAYMENT_CYCLES as $pKey => $pLabel)
                        <option value="{{ $pKey }}" {{ old('payment_cycle') === $pKey ? 'selected' : '' }}>{{ $pLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Cảnh báo sắp hết hạn trước (Ngày)</label>
                <input type="number" name="remind_days_before" value="{{ old('remind_days_before', 30) }}" min="1" max="365" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Ngày bắt đầu hiệu lực <span class="text-danger">*</span></label>
                <input type="date" name="start_date" value="{{ old('start_date', date('Y-m-d')) }}" class="form-control" required>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Ngày hết hạn</label>
                <input type="date" name="end_date" value="{{ old('end_date') }}" class="form-control @error('end_date') is-invalid @enderror">
                @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="auto_renew" value="1" id="vcAutoRenew" {{ old('auto_renew') ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="vcAutoRenew">Tự động gia hạn khi hết kỳ</label>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold small">Đính kèm bản Scan PDF / Ảnh Hợp đồng (Tối đa 15MB)</label>
                <input type="file" name="attachment_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control @error('attachment_file') is-invalid @enderror">
                @error('attachment_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold small">Ghi chú điều khoản / Cam kết SLA dịch vụ</label>
                <textarea name="notes" rows="3" class="form-control" placeholder="VD: Miễn phí tiền gửi xe 10 slot, xuất hóa đơn VAT vào ngày 25 hàng tháng...">{{ old('notes') }}</textarea>
            </div>
        </div>

        <hr class="my-4">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.vendor-contracts.index') }}" class="erp-btn-detail px-3 py-2">Hủy</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-save2"></i> Lưu Bản nháp Hồ sơ
            </button>
        </div>
    </form>
</div>
@endsection
