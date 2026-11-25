@extends('layouts.admin')

@section('title', 'Danh sách Hồ sơ Nhân sự')
@section('breadcrumb_parent', 'Quản lý Hồ sơ Nhân sự')
@section('breadcrumb_current', 'Danh sách nhân sự')

@section('content')
<h1 class="erp-page-title">Danh sách hồ sơ nhân sự</h1>

<!-- Thanh Bộ lọc 1 hàng ngang -->
<form action="{{ route('admin.employees.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-filter-tag">
        <i class="bi bi-funnel-fill"></i>
        <span>Bộ lọc</span>
    </div>

    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm Mã NV, Họ tên hoặc SĐT...">
    </div>

    <select name="department_id" class="erp-select">
        <option value="">Tất cả phòng ban</option>
        @foreach($departments as $dept)
            <option value="{{ $dept->id }}" {{ (string) request('department_id') === (string) $dept->id ? 'selected' : '' }}>
                {{ $dept->code }} - {{ $dept->name }}
            </option>
        @endforeach
    </select>

    <select name="status" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        @foreach(\App\Models\Employee::STATUS_LABELS as $key => $label)
            <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.employees.index') }}" class="erp-btn-reset" title="Đặt lại bộ lọc">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <a href="{{ route('admin.employees.create') }}" class="erp-btn-action primary">
            <i class="bi bi-plus-lg"></i> Tiếp nhận nhân sự
        </a>
    </div>
</form>

<!-- Bảng dữ liệu Hồ sơ Nhân sự (Rút gọn đúng 6 cột cốt lõi, thoáng & đẹp) -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Mã NV</th>
                    <th>Họ và tên nhân sự</th>
                    <th>Phòng ban</th>
                    <th>Chức vụ</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $emp)
                    <tr>
                        <td class="ps-4 fw-bold text-primary">{{ $emp->employee_code }}</td>
                        <td class="fw-semibold text-dark">{{ $emp->full_name }}</td>
                        <td>{{ $emp->department->name ?? 'Chưa phân phòng' }}</td>
                        <td>{{ $emp->position_title }}</td>
                        <td class="text-center">
                            <span class="badge bg-{{ $emp->status_badge }}">{{ $emp->status_label }}</span>
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.employees.show', $emp->id) }}" class="erp-btn-detail">
                                    Chi tiết
                                </a>
                                <div class="dropdown">
                                    <button class="erp-btn-dots" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.employees.show', $emp->id) }}">
                                                <i class="bi bi-eye text-info me-2"></i>Xem hồ sơ chi tiết
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.employees.edit', $emp->id) }}">
                                                <i class="bi bi-pencil-square text-primary me-2"></i>Chỉnh sửa hồ sơ
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.contracts.create', ['employee_id' => $emp->id]) }}">
                                                <i class="bi bi-file-earmark-plus text-success me-2"></i>Ký hợp đồng mới
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="{{ route('admin.employees.destroy', $emp->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa hồ sơ của nhân sự [{{ $emp->full_name }}] không?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item small text-danger">
                                                    <i class="bi bi-trash me-2"></i>Xóa hồ sơ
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
                            Chưa có hồ sơ nhân sự nào.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-table-footer">
        <div>
            <form action="{{ route('admin.employees.index') }}" method="GET" class="d-inline">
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
            <span>Tổng {{ $employees->total() }} bản ghi</span>
            @if($employees->hasPages())
                {{ $employees->links() }}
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
