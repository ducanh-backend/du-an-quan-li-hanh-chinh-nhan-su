@extends('layouts.admin')

@section('title', 'Quản lý Hợp đồng Lao động')
@section('breadcrumb_parent', 'Quản lý Hợp đồng')
@section('breadcrumb_current', 'Danh sách hợp đồng lao động')

@section('content')
<h1 class="erp-page-title">Danh sách hợp đồng lao động</h1>

<!-- Thanh Bộ lọc 1 hàng ngang -->
<form action="{{ route('admin.contracts.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm Số HĐ, Mã NV hoặc Tên NV...">
    </div>

    <select name="status" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        @foreach(\App\Models\Contract::STATUS_LABELS as $key => $label)
            <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.contracts.index') }}" class="erp-btn-reset" title="Đặt lại bộ lọc">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <a href="{{ route('admin.contracts.index', ['status' => 'active']) }}" class="erp-btn-action {{ request('status') === 'active' ? 'primary' : 'active-action' }}">
            Đang hiệu lực ({{ $activeCount }})
        </a>
        <a href="{{ route('admin.contracts.index', ['status' => 'terminated']) }}" class="erp-btn-action {{ request('status') === 'terminated' ? 'primary' : 'active-action' }}">
            Đã chấm dứt ({{ $terminatedCount }})
        </a>
        <a href="{{ route('admin.contracts.create') }}" class="erp-btn-action primary">
            <i class="bi bi-plus-lg"></i> Ký hợp đồng mới
        </a>
    </div>
</form>

<!-- Bảng dữ liệu Hợp đồng Lao động (Đúng 6 cột cốt lõi, thoáng & đẹp) -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Số Hợp đồng</th>
                    <th>Nhân sự</th>
                    <th>Loại hợp đồng</th>
                    <th>Mức lương ký HĐ</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contracts as $contract)
                    <tr>
                        <td class="ps-4 fw-bold text-primary">{{ $contract->contract_code }}</td>
                        <td>
                            <span class="fw-semibold text-dark">{{ $contract->employee->full_name ?? 'Đã xóa' }}</span>
                            <span class="text-muted small">({{ $contract->employee->employee_code ?? '' }})</span>
                        </td>
                        <td>
                            {{ $contract->contract_type }}
                            <div class="small text-muted">
                                {{ optional($contract->start_date)->format('d/m/Y') }} &rarr; {{ $contract->end_date ? $contract->end_date->format('d/m/Y') : 'Vô thời hạn' }}
                            </div>
                        </td>
                        <td class="fw-semibold text-danger">{{ $contract->formatted_salary }}</td>
                        <td class="text-center">
                            <span class="badge bg-{{ $contract->status_badge }}">{{ $contract->status_label }}</span>
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.contracts.show', $contract->id) }}" class="erp-btn-detail">
                                    Bản điện tử
                                </a>
                                <div class="dropdown">
                                    <button class="erp-btn-dots" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.contracts.show', $contract->id) }}">
                                                <i class="bi bi-file-earmark-richtext text-success me-2"></i>Xem Bản điện tử & Ký số
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.contracts.edit', $contract->id) }}">
                                                <i class="bi bi-pencil-square text-primary me-2"></i>Chỉnh sửa hợp đồng
                                            </a>
                                        </li>
                                        @if($contract->status === 'active')
                                            <li>
                                                <form action="{{ route('admin.contracts.terminate', $contract->id) }}" method="POST" onsubmit="return confirm('Xác nhận CHẤM DỨT HỢP ĐỒNG này? Trạng thái nhân sự sẽ tự động chuyển sang ĐÃ NGHỈ VIỆC.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="dropdown-item small text-danger fw-semibold">
                                                        <i class="bi bi-file-earmark-x me-2"></i>Chấm dứt HĐ (Nghỉ việc)
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="{{ route('admin.contracts.destroy', $contract->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa hợp đồng này không?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item small text-danger">
                                                    <i class="bi bi-trash me-2"></i>Xóa hợp đồng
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
                            Chưa có hợp đồng lao động nào được lập.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-table-footer">
        <div>
            <form action="{{ route('admin.contracts.index') }}" method="GET" class="d-inline">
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
            <span>Tổng {{ $contracts->total() }} bản ghi</span>
            @if($contracts->hasPages())
                {{ $contracts->links() }}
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
