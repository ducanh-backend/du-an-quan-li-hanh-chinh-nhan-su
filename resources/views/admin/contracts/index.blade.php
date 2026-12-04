@extends('layouts.admin')

@section('title', 'Quản lý Hợp đồng Lao động (HR Contracts)')
@section('breadcrumb_parent', 'Quản trị Nhân sự (HR)')
@section('breadcrumb_current', 'Hợp đồng Lao động')

@section('content')
<h1 class="erp-page-title">Hợp đồng Lao động & Phụ lục Nhân sự (HR Contracts)</h1>

<!-- Thanh Bộ lọc 1 hàng ngang -->
<form action="{{ route('admin.contracts.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm số HĐ, tên nhân sự, mã NV...">
    </div>

    <select name="signing_method" class="erp-select">
        <option value="">Tất cả hình thức ký</option>
        @foreach(\App\Models\Contract::SIGNING_METHODS as $mKey => $mLabel)
            <option value="{{ $mKey }}" {{ request('signing_method') === $mKey ? 'selected' : '' }}>{{ $mLabel }}</option>
        @endforeach
    </select>

    <select name="status" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        @foreach(\App\Models\Contract::STATUS_LABELS as $sKey => $sLabel)
            <option value="{{ $sKey }}" {{ request('status') === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.contracts.index') }}" class="erp-btn-reset" title="Đặt lại">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <span class="erp-btn-action active-action">Nháp ({{ $draftCount }})</span>
        <span class="erp-btn-action active-action">Chờ ký ({{ $pendingCount }})</span>
        <span class="erp-btn-action active-action">Hiệu lực ({{ $activeCount }})</span>
        <a href="{{ route('admin.contracts.create') }}" class="erp-btn-action primary">
            <i class="bi bi-file-earmark-plus-fill"></i> Soạn Hợp đồng / Phụ lục
        </a>
    </div>
</form>

<!-- Bảng danh sách Hợp đồng Lao động (6 cột gọn gàng) -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Số HĐ & Loại văn bản</th>
                    <th>Nhân sự (Bên B)</th>
                    <th>Mức lương & Thời hạn</th>
                    <th class="text-center">Hình thức ký</th>
                    <th class="text-center">Trạng thái vòng đời</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contracts as $contract)
                    <tr>
                        <td class="ps-4">
                            <a href="{{ route('admin.contracts.show', $contract->id) }}" class="fw-bold text-primary text-decoration-none">
                                {{ $contract->contract_code }}
                            </a>
                            <div class="small text-dark">{{ $contract->contract_type }}</div>
                            @if($contract->parentContract)
                                <div class="small text-muted">Phụ lục của: {{ $contract->parentContract->contract_code }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $contract->employee->full_name ?? '---' }}</div>
                            <div class="small text-muted">
                                {{ $contract->employee->employee_code ?? '' }} • {{ $contract->employee->department->name ?? '' }}
                            </div>
                        </td>
                        <td>
                            <div class="fw-bold text-danger">{{ $contract->formatted_salary }}</div>
                            <div class="small text-muted">
                                {{ optional($contract->start_date)->format('d/m/Y') }} &rarr;
                                {{ $contract->end_date ? $contract->end_date->format('d/m/Y') : 'Vô thời hạn' }}
                            </div>
                        </td>
                        <td class="text-center">
                            @if($contract->signing_method === 'electronic')
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                    <i class="bi bi-pen me-1"></i>Ký điện tử
                                </span>
                            @else
                                <span class="badge bg-light text-dark border">
                                    <i class="bi bi-printer me-1"></i>Ký bản giấy
                                </span>
                            @endif
                            @if($contract->signed_scan_path)
                                <div class="mt-1">
                                    <a href="{{ asset($contract->signed_scan_path) }}" target="_blank" class="small text-success text-decoration-none fw-semibold">
                                        <i class="bi bi-file-earmark-pdf-fill"></i> Có Scan PDF
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $contract->status_badge }}">{{ $contract->status_label }}</span>
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.contracts.show', $contract->id) }}" class="erp-btn-detail">
                                    Xem / In A4
                                </a>
                                <div class="dropdown">
                                    <button class="erp-btn-dots" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.contracts.show', $contract->id) }}">
                                                <i class="bi bi-file-earmark-text text-primary me-2"></i>Mở bản A4 & Thao tác ký
                                            </a>
                                        </li>
                                        @if($contract->isEditable())
                                            <li>
                                                <a class="dropdown-item small" href="{{ route('admin.contracts.edit', $contract->id) }}">
                                                    <i class="bi bi-pencil-square text-primary me-2"></i>Sửa bản nháp & Điều khoản
                                                </a>
                                            </li>
                                        @endif
                                        @if(Auth::user()->isAdmin() && $contract->status === 'active')
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <form action="{{ route('admin.contracts.terminate', $contract->id) }}" method="POST"
                                                      onsubmit="return confirm('Xác nhận CHẤM DỨT hợp đồng {{ $contract->contract_code }}? Nhân sự sẽ chuyển sang Đã nghỉ việc và bị khóa tài khoản!')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="dropdown-item small text-danger fw-semibold">
                                                        <i class="bi bi-person-x-fill me-2"></i>Chấm dứt HĐ (Offboarding)
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                        @if($contract->canDelete())
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <form action="{{ route('admin.contracts.destroy', $contract->id) }}" method="POST"
                                                      onsubmit="return confirm('Xóa bản nháp hợp đồng {{ $contract->contract_code }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item small text-danger">
                                                        <i class="bi bi-trash3 me-2"></i>Xóa bản nháp
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            Chưa có hợp đồng lao động nào. Bấm <strong>"Soạn Hợp đồng / Phụ lục"</strong> để khởi tạo!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.table_footer', ['paginator' => $contracts, 'action' => route('admin.contracts.index')])
</div>
@endsection
