@extends('layouts.admin')

@section('title', 'Thêm Phòng họp mới')
@section('breadcrumb_parent', 'Phòng họp & Đặt lịch')
@section('breadcrumb_current', 'Thêm phòng họp')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Thêm Phòng họp Nội bộ mới</h1>
    <a href="{{ route('admin.meeting-rooms.index') }}" class="erp-btn-action">
        <i class="bi bi-arrow-left"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card">
    <form action="{{ route('admin.meeting-rooms.store') }}" method="POST">
        @csrf
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Mã Phòng <span class="text-danger">*</span></label>
                <input type="text" name="code" value="{{ old('code', $suggestedCode) }}"
                       class="form-control @error('code') is-invalid @enderror" placeholder="VD: PH-01" required>
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold small">Tên Phòng họp <span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}"
                       class="form-control @error('name') is-invalid @enderror" placeholder="VD: Phòng họp Lớn - Tầng 5 (Venus)" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold small">Sức chứa (Người) <span class="text-danger">*</span></label>
                <input type="number" name="capacity" value="{{ old('capacity', 10) }}" min="2" max="500" class="form-control" required>
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold small">Vị trí / Tầng</label>
                <input type="text" name="location" value="{{ old('location') }}" class="form-control" placeholder="VD: Tầng 5 - Khu A, Trụ sở chính">
            </div>

            <div class="col-md-7">
                <label class="form-label fw-semibold small">Trang thiết bị hỗ trợ</label>
                <input type="text" name="equipments" value="{{ old('equipments') }}" class="form-control" placeholder="VD: TV 75 inch 4K, Camera Hội nghị Zoom/Meet, Bảng kính, Loa Polycom">
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="roomActive" {{ old('is_active', true) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="roomActive">Cho phép nhân viên đặt lịch phòng này ngay</label>
                </div>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 mt-3">
                <a href="{{ route('admin.meeting-rooms.index') }}" class="btn btn-light px-4">Hủy</a>
                <button type="submit" class="btn btn-primary fw-semibold px-4">
                    <i class="bi bi-save2 me-1"></i> Lưu Phòng họp
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
