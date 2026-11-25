@extends('layouts.admin')

@section('title', 'Thêm Phòng ban mới')
@section('breadcrumb_parent', 'Quản Trị Phòng Ban')
@section('breadcrumb_current', 'Thêm phòng ban mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Thêm phòng ban mới</h1>
    <a href="{{ route('admin.departments.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.departments.store') }}" method="POST">
        @csrf

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Mã Phòng ban <span class="text-danger">*</span></label>
                <input type="text" name="code" value="{{ old('code') }}" class="form-control @error('code') is-invalid @enderror" placeholder="VD: HCNS, IT, KT..." required>
                @error('code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Mã định danh duy nhất cho mỗi phòng ban.</div>
            </div>

            <div class="col-md-8">
                <label class="form-label fw-semibold">Tên Phòng ban <span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="VD: Phòng Hành chính - Nhân sự" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Họ tên Trưởng phòng phụ trách</label>
                <input type="text" name="manager_name" value="{{ old('manager_name') }}" class="form-control @error('manager_name') is-invalid @enderror" placeholder="VD: Nguyễn Văn A">
                @error('manager_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Số điện thoại liên hệ</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="VD: 024.3888.9999 (Ext: 101)">
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Chức năng & Nhiệm vụ chính</label>
                <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror" placeholder="Mô tả chức năng, nhiệm vụ chuyên môn của phòng ban...">{{ old('description') }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                    <label class="form-check-label fw-medium" for="is_active">Phòng ban đang hoạt động</label>
                </div>
            </div>
        </div>

        <hr class="my-4">

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.departments.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-check2-circle"></i> Lưu Phòng ban
            </button>
        </div>
    </form>
</div>
@endsection
