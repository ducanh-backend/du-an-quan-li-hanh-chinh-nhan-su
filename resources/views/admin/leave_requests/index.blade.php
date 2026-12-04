@extends('layouts.admin')

@section('title', 'Tờ trình Nghỉ phép & Nghỉ buổi')
@section('breadcrumb_parent', 'Tờ trình & Đề xuất')
@section('breadcrumb_current', 'Nghỉ phép / Nghỉ buổi')

@section('content')
<h1 class="erp-page-title">Danh sách Tờ trình Nghỉ phép & Nghỉ buổi</h1>

<!-- Thanh Bộ lọc 1 hàng ngang -->
<form action="{{ route('admin.leave-requests.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm theo Mã NV, Họ tên hoặc Lý do...">
    </div>

    <select name="status" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        @foreach(\App\Models\LeaveRequest::STATUS_LABELS as $key => $label)
            <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.leave-requests.index') }}" class="erp-btn-reset" title="Đặt lại bộ lọc">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <a href="{{ route('admin.leave-requests.index', ['status' => 'pending']) }}" class="erp-btn-action {{ request('status') === 'pending' ? 'primary' : 'active-action' }}">
            Chờ duyệt ({{ $pendingCount }})
        </a>
        <a href="{{ route('admin.leave-requests.index', ['status' => 'approved']) }}" class="erp-btn-action {{ request('status') === 'approved' ? 'primary' : 'active-action' }}">
            Đã duyệt ({{ $approvedCount }})
        </a>
        <a href="{{ route('admin.leave-requests.create') }}" class="erp-btn-action primary">
            <i class="bi bi-plus-lg"></i> Lập đơn mới
        </a>
    </div>
</form>

<!-- Bảng dữ liệu Đơn xin nghỉ phép (Rút gọn đúng 6 cột cốt lõi, thoáng & đẹp) -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Nhân sự xin nghỉ</th>
                    <th>Loại đơn</th>
                    <th>Thời gian nghỉ</th>
                    <th class="text-center">Số ngày</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leaveRequests as $leave)
                    <tr>
                        <td class="ps-4">
                            <span class="fw-bold text-primary">{{ $leave->employee->employee_code ?? '' }}</span>
                            <span class="fw-semibold text-dark ms-1">{{ $leave->employee->full_name ?? 'Đã xóa' }}</span>
                        </td>
                        <td>{{ $leave->leave_type }}</td>
                        <td>
                            {{ optional($leave->start_date)->format('d/m/Y') }}
                            @if($leave->start_date && $leave->end_date && !$leave->start_date->equalTo($leave->end_date))
                                &rarr; {{ $leave->end_date->format('d/m/Y') }}
                            @endif
                            @if(($leave->leave_session ?? 'full_day') !== 'full_day')
                                <div class="small text-primary fw-semibold">{{ $leave->session_label }}</div>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border">{{ $leave->formatted_days }} ngày</span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $leave->status_badge }}">{{ $leave->status_label }}</span>
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.leave-requests.edit', $leave->id) }}" class="erp-btn-detail">
                                    Chi tiết
                                </a>
                                <div class="dropdown">
                                    <button class="erp-btn-dots" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        @if($leave->status === 'pending')
                                            <li>
                                                <form action="{{ route('admin.leave-requests.update-status', $leave->id) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="approved">
                                                    <button type="submit" class="dropdown-item small text-success fw-semibold">
                                                        <i class="bi bi-check2-circle me-2"></i>Phê duyệt đơn
                                                    </button>
                                                </form>
                                            </li>
                                            <li>
                                                <form action="{{ route('admin.leave-requests.update-status', $leave->id) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="rejected">
                                                    <button type="submit" class="dropdown-item small text-danger fw-semibold">
                                                        <i class="bi bi-x-circle me-2"></i>Từ chối đơn
                                                    </button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                        @endif
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.leave-requests.edit', $leave->id) }}">
                                                <i class="bi bi-pencil-square text-primary me-2"></i>Chỉnh sửa đơn
                                            </a>
                                        </li>
                                        <li>
                                            <form action="{{ route('admin.leave-requests.destroy', $leave->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa đơn nghỉ phép này không?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item small text-danger">
                                                    <i class="bi bi-trash me-2"></i>Xóa đơn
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
                            Chưa có đơn xin nghỉ phép nào.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-table-footer">
        <div>
            <form action="{{ route('admin.leave-requests.index') }}" method="GET" class="d-inline">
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
            <span>Tổng {{ $leaveRequests->total() }} bản ghi</span>
            @if($leaveRequests->hasPages())
                {{ $leaveRequests->links() }}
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
