@extends('layouts.admin')

@section('title', 'Quản lý Đơn tăng ca (OT)')
@section('breadcrumb_parent', 'Quản lý Đơn tăng ca (OT)')
@section('breadcrumb_current', 'Danh sách tờ trình OT')

@section('content')
<h1 class="erp-page-title">Danh sách tờ trình & phiếu đăng ký làm thêm giờ (OT)</h1>

<!-- Thanh Bộ lọc 1 hàng ngang -->
<form action="{{ route('admin.overtime-requests.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm Số tờ trình, Mã NV hoặc Họ tên...">
    </div>

    <select name="hr_status" class="erp-select">
        <option value="">Tất cả trạng thái duyệt</option>
        @foreach(\App\Models\OvertimeRequest::STATUS_LABELS as $key => $label)
            <option value="{{ $key }}" {{ request('hr_status') === $key ? 'selected' : '' }}>HCNS: {{ $label }}</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.overtime-requests.index') }}" class="erp-btn-reset" title="Đặt lại bộ lọc">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <a href="{{ route('admin.overtime-requests.index', ['hr_status' => 'pending']) }}" class="erp-btn-action {{ request('hr_status') === 'pending' ? 'primary' : 'active-action' }}">
            Chờ HCNS ký ({{ $pendingCount }})
        </a>
        <a href="{{ route('admin.overtime-requests.index', ['hr_status' => 'approved']) }}" class="erp-btn-action {{ request('hr_status') === 'approved' ? 'primary' : 'active-action' }}">
            Đã ký duyệt ({{ $approvedCount }})
        </a>
        <a href="{{ route('admin.overtime-requests.create') }}" class="erp-btn-action primary">
            <i class="bi bi-plus-lg"></i> Trình đơn OT mới
        </a>
    </div>
</form>

<!-- Bảng dữ liệu Tờ trình OT (Đúng 6 cột cốt lõi, thoáng & đẹp) -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Số Tờ trình</th>
                    <th>Nhân sự & Phòng ban</th>
                    <th>Ngày & Khung giờ OT</th>
                    <th class="text-center">Trưởng phòng ký</th>
                    <th class="text-center">Hành chính ký (Bạn)</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($overtimeRequests as $ot)
                    <tr>
                        <td class="ps-4 fw-bold text-primary">{{ $ot->request_code }}</td>
                        <td>
                            <span class="fw-semibold text-dark">{{ $ot->employee->full_name ?? 'Đã xóa' }}</span>
                            <div class="small text-muted">{{ $ot->employee->employee_code ?? '' }} • {{ $ot->employee->department->name ?? '' }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ optional($ot->ot_date)->format('d/m/Y') }} ({{ substr($ot->start_time, 0, 5) }} &rarr; {{ substr($ot->end_time, 0, 5) }})</div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $ot->total_hours }} giờ • {{ $ot->ot_type }}</span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $ot->manager_status_badge }}">{{ $ot->manager_status_label }}</span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $ot->hr_status_badge }}">{{ $ot->hr_status_label }}</span>
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.overtime-requests.show', $ot->id) }}" class="erp-btn-detail">
                                    Bản điện tử & Ký số
                                </a>
                                <form action="{{ route('admin.overtime-requests.destroy', $ot->id) }}" method="POST" onsubmit="return confirm('Xóa tờ trình OT này khỏi danh sách hiển thị?');">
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
                            Chưa có tờ trình đăng ký làm thêm giờ (OT) nào. Hãy bấm <strong>Trình đơn OT mới</strong> để trải nghiệm Bản điện tử ký số!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-table-footer">
        <div>
            <form action="{{ route('admin.overtime-requests.index') }}" method="GET" class="d-inline">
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
            <span>Tổng {{ $overtimeRequests->total() }} bản ghi</span>
            @if($overtimeRequests->hasPages())
                {{ $overtimeRequests->links() }}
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
