@extends('layouts.admin')

@section('title', 'Quản lý Tài sản & Thiết bị')
@section('breadcrumb_parent', 'Hành chính Văn phòng')
@section('breadcrumb_current', 'Tài sản & Thiết bị')

@section('content')
<h1 class="erp-page-title">Quản lý Tài sản & Cấp phát Thiết bị Văn phòng</h1>

<!-- Thanh Bộ lọc 1 hàng ngang -->
<form action="{{ route('admin.assets.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm mã TS, tên thiết bị, serial, người giữ...">
    </div>

    <select name="category" class="erp-select">
        <option value="">Tất cả loại thiết bị</option>
        @foreach(\App\Models\Asset::CATEGORIES as $catKey => $catLabel)
            <option value="{{ $catKey }}" {{ request('category') === $catKey ? 'selected' : '' }}>{{ $catLabel }}</option>
        @endforeach
    </select>

    <select name="status" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        @foreach(\App\Models\Asset::STATUS_LABELS as $stKey => $stLabel)
            <option value="{{ $stKey }}" {{ request('status') === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.assets.index') }}" class="erp-btn-reset" title="Đặt lại bộ lọc">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <span class="erp-btn-action active-action">Sẵn sàng ({{ $availableCount }})</span>
        <span class="erp-btn-action active-action">Đang cấp phát ({{ $assignedCount }})</span>
        <a href="{{ route('admin.assets.create') }}" class="erp-btn-action primary">
            <i class="bi bi-plus-circle-fill"></i> Nhập thiết bị mới
        </a>
    </div>
</form>

<!-- Bảng danh sách Tài sản (6 cột chuẩn ERP) -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Mã TS & Thiết bị</th>
                    <th>Phân loại & Serial</th>
                    <th>Giá trị mua</th>
                    <th>Nhân sự đang giữ</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $asset)
                    <tr>
                        <td class="ps-4">
                            <div class="fw-bold text-primary">{{ $asset->asset_code }}</div>
                            <div class="fw-semibold text-dark">{{ $asset->name }}</div>
                        </td>
                        <td>
                            <div class="small fw-medium text-dark">{{ $asset->category }}</div>
                            <div class="small text-muted">S/N: {{ $asset->serial_number ?: 'Chưa cập nhật' }}</div>
                        </td>
                        <td class="fw-semibold">{{ $asset->formatted_price }}</td>
                        <td>
                            @if($asset->employee)
                                <a href="{{ route('admin.employees.show', $asset->employee->id) }}" class="text-decoration-none fw-semibold text-dark">
                                    [{{ $asset->employee->employee_code }}] {{ $asset->employee->full_name }}
                                </a>
                                <div class="small text-muted">
                                    {{ $asset->employee->department->name ?? '' }}
                                    @if($asset->assigned_at)
                                        • Giao: {{ $asset->assigned_at->format('d/m/Y') }}
                                    @endif
                                </div>
                            @else
                                <span class="text-muted small fst-italic">Đang lưu tại kho Hành chính</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $asset->status_badge }}">{{ $asset->status_label }}</span>
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                @if($asset->status === 'available')
                                    <button type="button" class="erp-btn-detail text-primary border-primary-subtle"
                                            data-bs-toggle="modal" data-bs-target="#assignModal{{ $asset->id }}">
                                        <i class="bi bi-person-check me-1"></i>Cấp phát
                                    </button>
                                @elseif($asset->status === 'assigned')
                                    <form action="{{ route('admin.assets.return', $asset->id) }}" method="POST"
                                          onsubmit="return confirm('Xác nhận đã kiểm tra và thu hồi thiết bị {{ $asset->asset_code }} về kho Hành chính?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="erp-btn-detail text-success border-success-subtle">
                                            <i class="bi bi-box-arrow-in-left me-1"></i>Thu hồi
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.assets.edit', $asset->id) }}" class="erp-btn-detail">Sửa</a>
                                @endif

                                <div class="dropdown">
                                    <button class="erp-btn-dots" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.assets.edit', $asset->id) }}">
                                                <i class="bi bi-pencil-square text-primary me-2"></i>Chỉnh sửa thông tin
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form action="{{ route('admin.assets.destroy', $asset->id) }}" method="POST"
                                                  onsubmit="return confirm('Bạn chắc chắn muốn xóa tài sản {{ $asset->asset_code }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item small text-danger fw-semibold">
                                                    <i class="bi bi-trash3 me-2"></i>Xóa thiết bị
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Modal Cấp phát nhanh 1-click -->
                            @if($asset->status === 'available')
                                <div class="modal fade" id="assignModal{{ $asset->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="{{ route('admin.assets.assign', $asset->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold">
                                                        <i class="bi bi-laptop text-primary me-2"></i>Cấp phát: {{ $asset->asset_code }} — {{ $asset->name }}
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body text-start">
                                                    <label class="form-label small fw-semibold">Chọn nhân sự bàn giao thiết bị <span class="text-danger">*</span></label>
                                                    <select name="employee_id" class="form-select" required>
                                                        <option value="">-- Chọn nhân sự đang làm việc --</option>
                                                        @foreach($activeEmployees as $emp)
                                                            <option value="{{ $emp->id }}">
                                                                [{{ $emp->employee_code }}] {{ $emp->full_name }} — {{ $emp->department->name ?? '' }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <div class="form-text mt-2">
                                                        Sau khi cấp phát, thiết bị sẽ hiển thị ngay trong Cổng Nhân viên (`/portal`) và được theo dõi khi chấm dứt hợp đồng.
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Hủy</button>
                                                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">
                                                        <i class="bi bi-check2-circle me-1"></i>Xác nhận Bàn giao
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-laptop fs-2 d-block mb-2 opacity-50"></i>
                            Chưa có tài sản / thiết bị nào trong kho Hành chính. Bấm <strong>"Nhập thiết bị mới"</strong> để bắt đầu quản lý!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('admin.partials.table_footer', ['paginator' => $assets, 'action' => route('admin.assets.index')])
</div>
@endsection
