@extends('layouts.admin')

@section('title', 'Chi tiết Hồ sơ Nhân sự')
@section('breadcrumb_parent', 'Quản lý Hồ sơ Nhân sự')
@section('breadcrumb_current', 'Hồ sơ: ' . $employee->full_name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Chi tiết hồ sơ nhân sự ({{ $employee->employee_code }})</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.employees.index') }}" class="erp-btn-detail">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
        <a href="{{ route('admin.contracts.create', ['employee_id' => $employee->id]) }}" class="erp-btn-action active-action">
            <i class="bi bi-file-earmark-plus"></i> Ký hợp đồng mới
        </a>
        <a href="{{ route('admin.employees.edit', $employee->id) }}" class="erp-btn-search">
            <i class="bi bi-pencil-square"></i> Chỉnh sửa hồ sơ
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Thẻ Profile bên trái có Cover Banner -->
    <div class="col-lg-4">
        <div class="erp-card overflow-hidden text-center pb-4">
            <div class="erp-profile-banner"></div>
            <div style="margin-top: -55px;">
                @if($employee->avatar && file_exists(public_path($employee->avatar)))
                    <img src="{{ asset($employee->avatar) }}" alt="{{ $employee->full_name }}" class="erp-avatar-preview bg-white mx-auto">
                @else
                    <div class="erp-avatar-preview bg-white text-primary fw-bold d-flex align-items-center justify-content-center mx-auto fs-1">
                        {{ mb_strtoupper(mb_substr($employee->full_name, 0, 1)) }}
                    </div>
                @endif
            </div>
            <div class="px-3 mt-3">
                <h5 class="fw-bold mb-1 text-dark">{{ $employee->full_name }}</h5>
                <div class="text-muted small mb-2">{{ $employee->position_title }} • {{ $employee->department->name ?? 'Chưa phân phòng' }}</div>
                <div class="d-flex justify-content-center gap-2 mb-3">
                    <span class="erp-btn-detail">Mã NV: {{ $employee->employee_code }}</span>
                    <span class="badge bg-{{ $employee->status_badge }} px-3 py-2">{{ $employee->status_label }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Thông tin chi tiết, Hợp đồng & Lịch sử nghỉ phép bên phải -->
    <div class="col-lg-8">
        <div class="erp-card mb-3">
            <div class="erp-card-header">
                <span class="fw-bold text-dark"><i class="bi bi-file-earmark-person text-primary me-2"></i>Thông tin Hành chính & Liên hệ</span>
            </div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="text-muted small">Phòng ban trực thuộc</div>
                        <div class="fw-semibold text-dark">{{ $employee->department->name ?? '---' }} ({{ $employee->department->code ?? '---' }})</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Chức vụ & Hợp đồng hiện tại</div>
                        <div class="fw-semibold text-dark">{{ $employee->position_title }} ({{ $employee->contract_type }})</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Mức lương cơ bản</div>
                        <div class="fw-bold text-danger">{{ $employee->formatted_salary }} / tháng</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Ngày vào làm</div>
                        <div class="fw-semibold text-dark">{{ $employee->hire_date ? $employee->hire_date->format('d/m/Y') : '---' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Giới tính & Ngày sinh</div>
                        <div class="fw-semibold text-dark">{{ $employee->gender }} • {{ $employee->date_of_birth ? $employee->date_of_birth->format('d/m/Y') : 'Chưa cập nhật' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Số CCCD / CMND</div>
                        <div class="fw-semibold text-dark">{{ $employee->identity_number ?: 'Chưa cập nhật' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Email & Số điện thoại</div>
                        <div class="fw-semibold text-dark">{{ $employee->email }} {{ $employee->phone ? '• ' . $employee->phone : '' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Địa chỉ thường trú</div>
                        <div class="fw-semibold text-dark">{{ $employee->address ?: 'Chưa cập nhật' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bảng Hợp đồng Lao động & Quá trình Công tác (Career Timeline) -->
        <div class="erp-table-card mb-3">
            <div class="erp-card-header">
                <span class="fw-bold text-dark"><i class="bi bi-graph-up-arrow text-primary me-2"></i>Quá trình Công tác, Thăng tiến & Hợp đồng ({{ $employee->contracts->count() }})</span>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.hr-proposals.create', ['employee_id' => $employee->id]) }}" class="erp-btn-detail">
                        <i class="bi bi-file-earmark-arrow-up me-1"></i>Đề xuất Lương / Bổ nhiệm
                    </a>
                    <a href="{{ route('admin.contracts.create', ['employee_id' => $employee->id]) }}" class="erp-btn-search py-1 px-3">
                        <i class="bi bi-plus-lg"></i> Soạn HĐ / Phụ lục
                    </a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th class="ps-3">Số HĐ / Phụ lục</th>
                            <th>Loại văn bản & Chức danh</th>
                            <th>Mức lương</th>
                            <th>Hiệu lực</th>
                            <th>Trạng thái</th>
                            <th class="text-end pe-3">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employee->contracts as $contract)
                            <tr>
                                <td class="ps-3 fw-bold text-primary">{{ $contract->contract_code }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $contract->contract_type }}</div>
                                    @if($contract->position_title)
                                        <div class="small text-primary">Vị trí: {{ $contract->position_title }}</div>
                                    @endif
                                </td>
                                <td class="fw-semibold text-danger">{{ $contract->formatted_salary }}</td>
                                <td>{{ optional($contract->start_date)->format('d/m/Y') }} &rarr; {{ $contract->end_date ? $contract->end_date->format('d/m/Y') : 'Vô thời hạn' }}</td>
                                <td><span class="badge bg-{{ $contract->status_badge }}">{{ $contract->status_label }}</span></td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('admin.contracts.show', $contract->id) }}" class="erp-btn-detail">Bản điện tử</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted">Chưa có hợp đồng lao động nào được lập.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Bảng lịch sử đơn xin nghỉ phép của nhân sự -->
        <div class="erp-table-card">
            <div class="erp-card-header">
                <span class="fw-bold text-dark"><i class="bi bi-calendar2-check text-primary me-2"></i>Lịch sử Nghỉ phép & Công tác ({{ $employee->leaveRequests->count() }})</span>
                <a href="{{ route('admin.leave-requests.create', ['employee_id' => $employee->id]) }}" class="erp-btn-detail">
                    <i class="bi bi-plus-lg"></i> Lập đơn nghỉ phép
                </a>
            </div>
            <div class="table-responsive">
                <table class="erp-table">
                    <thead>
                        <tr>
                            <th class="ps-3">Loại đơn</th>
                            <th>Thời gian nghỉ</th>
                            <th>Số ngày</th>
                            <th>Trạng thái</th>
                            <th class="text-end pe-3">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employee->leaveRequests as $leave)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $leave->leave_type }}</td>
                                <td>{{ optional($leave->start_date)->format('d/m/Y') }} &rarr; {{ optional($leave->end_date)->format('d/m/Y') }}</td>
                                <td>{{ $leave->total_days }} ngày</td>
                                <td><span class="badge bg-{{ $leave->status_badge }}">{{ $leave->status_label }}</span></td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('admin.leave-requests.edit', $leave->id) }}" class="erp-btn-detail">Chi tiết</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted">
                                    Nhân sự này chưa có đơn xin nghỉ phép nào.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
