@extends('layouts.admin')

@section('title', 'Quản lý Hoạt động & Thông báo')
@section('breadcrumb_parent', 'Hoạt động & Thông báo')
@section('breadcrumb_current', 'Danh sách bản tin nội bộ')

@section('content')
<h1 class="erp-page-title">Danh sách hoạt động & thông báo công ty</h1>

<form action="{{ route('admin.announcements.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm tiêu đề hoạt động, thông báo...">
    </div>

    <select name="category" class="erp-select">
        <option value="">Tất cả chuyên mục</option>
        @foreach(\App\Models\Announcement::CATEGORIES as $key => $label)
            <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.announcements.index') }}" class="erp-btn-reset" title="Đặt lại">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <a href="{{ route('admin.announcements.create') }}" class="erp-btn-action primary">
            <i class="bi bi-plus-lg"></i> Đăng hoạt động mới
        </a>
    </div>
</form>

<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Tiêu đề Hoạt động / Thông báo</th>
                    <th>Chuyên mục</th>
                    <th class="text-center">Lượt xem / Bình luận</th>
                    <th class="text-center">Trạng thái</th>
                    <th>Ngày đăng</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($announcements as $item)
                    <tr>
                        <td class="ps-4">
                            <div class="fw-semibold text-dark">
                                {{ $item->title }}
                                @if($item->is_featured)
                                    <span class="badge bg-warning-subtle text-warning-emphasis ms-1">Nổi bật</span>
                                @endif
                            </div>
                            @if($item->summary)
                                <div class="small text-muted text-truncate" style="max-width: 360px;">{{ $item->summary }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-{{ $item->category_badge }}">{{ $item->category_label }}</span>
                        </td>
                        <td class="text-center small text-muted">
                            <i class="bi bi-eye"></i> {{ $item->views }} • <i class="bi bi-chat-dots"></i> {{ $item->comments_count }}
                        </td>
                        <td class="text-center">
                            @if($item->is_active)
                                <span class="badge bg-success-subtle text-success">Đang hiển thị</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Đã ẩn</span>
                            @endif
                        </td>
                        <td>{{ optional($item->created_at)->format('d/m/Y H:i') }}</td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.announcements.edit', $item->id) }}" class="erp-btn-detail">Sửa</a>
                                <form action="{{ route('admin.announcements.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Xóa bài đăng này khỏi danh sách hiển thị?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="erp-btn-dots text-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            Chưa có hoạt động hoặc thông báo nào. Bấm <strong>Đăng hoạt động mới</strong> để chia sẻ tới toàn thể nhân viên!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-table-footer">
        <div>
            <form action="{{ route('admin.announcements.index') }}" method="GET" class="d-inline">
                @foreach(request()->except(['per_page', 'page']) as $key => $val)
                    <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                @endforeach
                <select name="per_page" class="erp-per-page-select" onchange="this.form.submit()">
                    @foreach([10, 20, 50] as $size)
                        <option value="{{ $size }}" {{ (int) request('per_page', 10) === $size ? 'selected' : '' }}>{{ $size }} / trang</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="erp-pagination-wrap">
            <span>Tổng {{ $announcements->total() }} bản ghi</span>
            @if($announcements->hasPages())
                {{ $announcements->links() }}
            @else
                <div class="d-flex align-items-center gap-1">
                    <span class="text-muted px-1">&lt;</span>
                    <span class="erp-page-number">1</span>
                    <span class="text-muted px-1">&gt;</span>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
