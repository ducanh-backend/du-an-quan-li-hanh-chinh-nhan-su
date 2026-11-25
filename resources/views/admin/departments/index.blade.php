@extends('layouts.admin')

@section('title', 'Danh sách Phòng ban')
@section('breadcrumb_parent', 'Quản trị Phòng ban')
@section('breadcrumb_current', 'Danh sách phòng ban')

@section('content')
<h1 class="erp-page-title">Danh sách phòng ban chuyên môn</h1>

<!-- Thanh Bộ lọc 1 hàng ngang -->
<form action="{{ route('admin.departments.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-filter-tag">
        <i class="bi bi-funnel-fill"></i>
        <span>Bộ lọc</span>
    </div>

    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm kiếm theo Mã PB hoặc Tên...">
    </div>

    <select name="is_active" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Đang hoạt động</option>
        <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Tạm ngưng</option>
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.departments.index') }}" class="erp-btn-reset" title="Đặt lại bộ lọc">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <a href="{{ route('admin.departments.create') }}" class="erp-btn-action primary">
            <i class="bi bi-plus-lg"></i> Thêm phòng ban
        </a>
    </div>
</form>

<!-- Bảng dữ liệu Phòng ban (Rút gọn đúng 6 cột cốt lõi, thoáng & đẹp) -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Mã PB</th>
                    <th>Tên phòng ban</th>
                    <th>Trưởng phòng phụ trách</th>
                    <th class="text-center">Quân số</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($departments as $department)
                    <tr>
                        <td class="ps-4 fw-bold text-primary">{{ $department->code }}</td>
                        <td class="fw-semibold text-dark">{{ $department->name }}</td>
                        <td>{{ $department->manager_name ?: 'Chưa bổ nhiệm' }}</td>
                        <td class="text-center">
                            <a href="{{ route('admin.employees.index', ['department_id' => $department->id]) }}" class="badge bg-primary-subtle text-primary text-decoration-none px-3 py-1 rounded-pill">
                                {{ $department->employees_count }} nhân sự
                            </a>
                        </td>
                        <td class="text-center">
                            @if($department->is_active)
                                <span class="badge bg-success-subtle text-success">Đang hoạt động</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Tạm ngưng</span>
                            @endif
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.departments.edit', $department->id) }}" class="erp-btn-detail">
                                    Chi tiết
                                </a>
                                <div class="dropdown">
                                    <button class="erp-btn-dots" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.departments.edit', $department->id) }}">
                                                <i class="bi bi-pencil-square text-primary me-2"></i>Chỉnh sửa phòng ban
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.employees.index', ['department_id' => $department->id]) }}">
                                                <i class="bi bi-people text-info me-2"></i>Xem nhân sự trực thuộc
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="{{ route('admin.departments.destroy', $department->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa phòng ban [{{ $department->name }}] không?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item small text-danger">
                                                    <i class="bi bi-trash me-2"></i>Xóa phòng ban
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            Chưa có dữ liệu phòng ban nào.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-table-footer">
        <div>
            <form action="{{ route('admin.departments.index') }}" method="GET" class="d-inline">
                @foreach(request()->except(['per_page', 'page']) as $key => $val)
                    <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                @endforeach
                <select name="per_page" class="erp-per-page-select" onchange="this.form.submit()">
                    @foreach([10, 20, 50] as $size)
                        <option value="{{ $size }}" {{ (int) request('per_page', 10) === $size ? 'selected' : '' }}>
                            {{ $size }} / trang
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="erp-pagination-wrap">
            <span>Tổng {{ $departments->total() }} bản ghi</span>
            @if($departments->hasPages())
                {{ $departments->links() }}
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
