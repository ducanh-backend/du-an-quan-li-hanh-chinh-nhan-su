@extends('layouts.admin')

@section('title', 'Tổng quan Quản trị Nhân sự')
@section('breadcrumb_parent', 'Bảng điều khiển')
@section('breadcrumb_current', 'Tổng quan Hành chính - Nhân sự')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Tổng quan Hành chính - Nhân sự</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.departments.create') }}" class="erp-btn-action active-action">
            <i class="bi bi-plus-lg"></i> Thêm phòng ban
        </a>
        <a href="{{ route('admin.employees.create') }}" class="erp-btn-action primary">
            <i class="bi bi-person-plus-fill"></i> Tiếp nhận nhân sự
        </a>
    </div>
</div>

<!-- 4 Thẻ KPI Chuẩn ERP -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="erp-kpi-card d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small fw-semibold">Tổng số Phòng ban</div>
                <div class="fs-3 fw-bold text-dark mt-1">{{ $totalDepartments }}</div>
                <div class="small text-success mt-1">
                    <i class="bi bi-check-circle-fill"></i> {{ $activeDepartments }} đang hoạt động
                </div>
            </div>
            <div class="erp-kpi-icon bg-primary-subtle text-primary">
                <i class="bi bi-diagram-3-fill"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="erp-kpi-card d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small fw-semibold">Tổng Hồ sơ Nhân sự</div>
                <div class="fs-3 fw-bold text-dark mt-1">{{ $totalEmployees }}</div>
                <div class="small text-primary mt-1">
                    <i class="bi bi-person-check-fill"></i> {{ $activeEmployees }} chính thức • {{ $probationEmployees }} thử việc
                </div>
            </div>
            <div class="erp-kpi-icon bg-info-subtle text-info-emphasis">
                <i class="bi bi-people-fill"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="erp-kpi-card d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small fw-semibold">Đơn nghỉ phép chờ duyệt</div>
                <div class="fs-3 fw-bold text-danger mt-1">{{ $pendingLeavesCount }}</div>
                <div class="small text-muted mt-1">
                    Tổng cộng {{ $totalLeavesCount }} đơn trên hệ thống
                </div>
            </div>
            <div class="erp-kpi-icon bg-warning-subtle text-warning-emphasis">
                <i class="bi bi-calendar2-check-fill"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="erp-kpi-card d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small fw-semibold">Hợp đồng Đang hiệu lực</div>
                <div class="fs-3 fw-bold text-primary mt-1">{{ $activeContractsCount }}</div>
                <div class="small text-muted mt-1">
                    Tổng cộng {{ $totalContractsCount }} hợp đồng đã lập
                </div>
            </div>
            <div class="erp-kpi-icon bg-success-subtle text-success">
                <i class="bi bi-file-earmark-check-fill"></i>
            </div>
        </div>
    </div>
</div>

<!-- 2 Biểu đồ Thống kê Trực quan (Chart.js) -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <span class="fw-bold text-dark"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Phân bổ Nhân sự theo Phòng ban</span>
                <a href="{{ route('admin.departments.index') }}" class="small text-decoration-none fw-semibold">Chi tiết &rarr;</a>
            </div>
            <div class="p-3" style="height: 270px;">
                <canvas id="erpDepartmentChart"
                    data-labels='@json($chartDeptLabels)'
                    data-values='@json($chartDeptValues)'></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <span class="fw-bold text-dark"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Cơ cấu Trạng thái Nhân sự</span>
            </div>
            <div class="p-3" style="height: 270px;">
                <canvas id="erpStatusChart"
                    data-values='@json($chartStatusValues)'></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Bảng Nhân sự mới tiếp nhận (Gọn đẹp 6 cột) -->
<div class="erp-table-card">
    <div class="erp-card-header">
        <span class="fw-bold text-dark">Hồ sơ nhân sự mới tiếp nhận gần đây</span>
        <a href="{{ route('admin.employees.index') }}" class="erp-btn-detail">Xem toàn bộ</a>
    </div>
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-3">Mã NV</th>
                    <th>Họ và tên nhân sự</th>
                    <th>Phòng ban</th>
                    <th>Chức vụ</th>
                    <th>Trạng thái</th>
                    <th class="text-end pe-3">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentEmployees as $emp)
                    <tr>
                        <td class="ps-3 fw-bold text-primary">{{ $emp->employee_code }}</td>
                        <td class="fw-semibold text-dark">{{ $emp->full_name }}</td>
                        <td>{{ $emp->department->name ?? '---' }}</td>
                        <td>{{ $emp->position_title }}</td>
                        <td>
                            <span class="badge bg-{{ $emp->status_badge }}">{{ $emp->status_label }}</span>
                        </td>
                        <td class="pe-3">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.employees.show', $emp->id) }}" class="erp-btn-detail">Chi tiết</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            Chưa có dữ liệu nhân sự. Hãy thêm Phòng ban và Tiếp nhận nhân sự mới!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
