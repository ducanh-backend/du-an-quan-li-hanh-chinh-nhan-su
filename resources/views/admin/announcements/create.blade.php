@extends('layouts.admin')

@section('title', 'Đăng Hoạt động & Thông báo mới')
@section('breadcrumb_parent', 'Hoạt động & Thông báo')
@section('breadcrumb_current', 'Đăng bài mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Đăng hoạt động / thông báo công ty mới</h1>
    <a href="{{ route('admin.announcements.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.announcements.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Tiêu đề Hoạt động / Thông báo <span class="text-danger">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" placeholder="VD: Thông báo tổ chức Team Building Quý IV & Lịch nghỉ Lễ..." required>
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Chuyên mục <span class="text-danger">*</span></label>
                <select name="category" class="form-select">
                    @foreach(\App\Models\Announcement::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" {{ old('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-8">
                <label class="form-label fw-semibold">Tóm tắt ngắn</label>
                <input type="text" name="summary" value="{{ old('summary') }}" class="form-control" placeholder="Mô tả ngắn hiển thị ngoài trang chủ nhân viên...">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Ảnh bìa sự kiện / hoạt động</label>
                <input type="file" name="thumbnail" accept="image/*" class="form-control @error('thumbnail') is-invalid @enderror">
                @error('thumbnail')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Nội dung chi tiết <span class="text-danger">*</span></label>
                <textarea name="content" rows="7" class="form-control @error('content') is-invalid @enderror" placeholder="Nhập nội dung thông báo, kế hoạch sự kiện, thời gian địa điểm tổ chức..." required>{{ old('content') }}</textarea>
                @error('content')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 d-flex gap-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }}>
                    <label class="form-check-label fw-medium" for="is_featured">Ghim Hoạt động Nổi bật lên đầu trang chủ</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                    <label class="form-check-label fw-medium" for="is_active">Hiển thị công khai trên Cổng Nhân viên</label>
                </div>
            </div>
        </div>

        <hr class="my-4">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.announcements.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-send-fill"></i> Đăng lên Cổng Nhân viên
            </button>
        </div>
    </form>
</div>
@endsection
