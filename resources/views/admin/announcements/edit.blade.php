@extends('layouts.admin')

@section('title', 'Chỉnh sửa Hoạt động & Thông báo')
@section('breadcrumb_parent', 'Hoạt động & Thông báo')
@section('breadcrumb_current', 'Cập nhật bài viết')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Cập nhật hoạt động / thông báo công ty</h1>
    <a href="{{ route('admin.announcements.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.announcements.update', $announcement->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Tiêu đề Hoạt động / Thông báo <span class="text-danger">*</span></label>
                <input type="text" name="title" value="{{ old('title', $announcement->title) }}" class="form-control @error('title') is-invalid @enderror" required>
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Chuyên mục <span class="text-danger">*</span></label>
                <select name="category" class="form-select">
                    @foreach(\App\Models\Announcement::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" {{ old('category', $announcement->category) === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-8">
                <label class="form-label fw-semibold">Tóm tắt ngắn</label>
                <input type="text" name="summary" value="{{ old('summary', $announcement->summary) }}" class="form-control">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Đổi ảnh bìa mới</label>
                <input type="file" name="thumbnail" accept="image/*" class="form-control @error('thumbnail') is-invalid @enderror">
                @if($announcement->thumbnail && file_exists(public_path($announcement->thumbnail)))
                    <img src="{{ asset($announcement->thumbnail) }}" alt="Thumbnail" class="mt-2 rounded border" style="height: 60px; object-fit: cover;">
                @endif
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Nội dung chi tiết <span class="text-danger">*</span></label>
                <textarea name="content" rows="7" class="form-control @error('content') is-invalid @enderror" required>{{ old('content', $announcement->content) }}</textarea>
            </div>

            <div class="col-12 d-flex gap-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1" {{ old('is_featured', $announcement->is_featured) ? 'checked' : '' }}>
                    <label class="form-check-label fw-medium" for="is_featured">Ghim Hoạt động Nổi bật</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $announcement->is_active) ? 'checked' : '' }}>
                    <label class="form-check-label fw-medium" for="is_active">Hiển thị trên Cổng Nhân viên</label>
                </div>
            </div>
        </div>

        <hr class="my-4">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.announcements.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-save"></i> Lưu thay đổi
            </button>
        </div>
    </form>
</div>
@endsection
