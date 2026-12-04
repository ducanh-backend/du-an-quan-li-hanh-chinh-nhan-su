@extends('layouts.admin')

@section('title', 'Hợp đồng Hành chính & Nhà cung cấp')
@section('breadcrumb_parent', 'Hành chính Văn phòng')
@section('breadcrumb_current', 'Hợp đồng Hành chính & NCC')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
    <div>
        <h1 class="erp-page-title mb-0">Hợp đồng Hành chính & Nhà cung cấp (Admin Contracts)</h1>
        <small class="text-muted">Quản lý thuê mặt bằng, dịch vụ tòa nhà, bảo vệ, vệ sinh, chuyển phát, mua sắm CNTT, bảo trì và văn phòng phẩm</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-2 px-3">
            Tổng giá trị đang hiệu lực: <strong>{{ number_format($totalActiveValue, 0, ',', '.') }} đ</strong>
        </span>
    </div>
</div>

<!-- Thanh Bộ lọc 1 hàng ngang -->
<form action="{{ route('admin.vendor-contracts.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm số HĐ, tiêu đề, tên nhà cung cấp, MST...">
    </div>

    <select name="category" class="erp-select">
        <option value="">Tất cả 8 nhóm dịch vụ</option>
        @foreach(\App\Models\VendorContract::CATEGORIES as $cKey => $cLabel)
            <option value="{{ $cKey }}" {{ request('category') === $cKey ? 'selected' : '' }}>{{ $cLabel }}</option>
        @endforeach
    </select>

    <select name="status" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        @foreach(\App\Models\VendorContract::STATUS_LABELS as $sKey => $sLabel)
            <option value="{{ $sKey }}" {{ request('status') === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.vendor-contracts.index') }}" class="erp-btn-reset" title="Đặt lại">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <a href="{{ route('admin.vendor-contracts.index', ['expiring_soon' => 1]) }}"
           class="erp-btn-action {{ request()->boolean('expiring_soon') ? 'primary' : 'active-action' }}">
            <i class="bi bi-alarm-fill text-warning"></i> Sắp hết hạn ({{ $expiringSoonCount }})
        </a>
        <span class="erp-btn-action active-action">Chờ duyệt ({{ $pendingApprovalCount }})</span>
        <a href="{{ route('admin.vendor-contracts.create') }}" class="erp-btn-action primary">
            <i class="bi bi-plus-circle-fill"></i> Lập HĐ Hành chính
        </a>
    </div>
</form>

<!-- Bảng danh sách Hợp đồng Hành chính (6 cột chuẩn ERP) -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Số HĐ & Nội dung</th>
                    <th>Nhà cung cấp / Đối tác</th>
                    <th>Nhóm dịch vụ</th>
                    <th>Giá trị & Chu kỳ TT</th>
                    <th class="text-center">Thời hạn & Trạng thái</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vendorContracts as $vc)
                    <tr>
                        <td class="ps-4">
                            <a href="{{ route('admin.vendor-contracts.show', $vc->id) }}" class="fw-bold text-primary text-decoration-none">
                                {{ $vc->contract_code }}
                            </a>
                            <div class="fw-semibold text-dark">{{ $vc->title }}</div>
                            @if($vc->attachment_path)
                                <a href="{{ asset($vc->attachment_path) }}" target="_blank" class="small text-success text-decoration-none">
                                    <i class="bi bi-paperclip"></i> Có bản Scan PDF
                                </a>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $vc->vendor_name }}</div>
                            <div class="small text-muted">
                                MST: {{ $vc->vendor_tax_code ?: '---' }}
                                @if($vc->vendor_phone) • {{ $vc->vendor_phone }} @endif
                            </div>
                        </td>
                        <td class="small text-secondary">{{ $vc->category }}</td>
                        <td>
                            <div class="fw-bold text-danger">{{ $vc->formatted_value }}</div>
                            <div class="small text-muted">{{ $vc->payment_cycle }}</div>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $vc->status_badge }}">{{ $vc->status_label }}</span>
                            <div class="small text-muted mt-1">
                                {{ optional($vc->start_date)->format('d/m/Y') }} &rarr; {{ $vc->end_date ? $vc->end_date->format('d/m/Y') : 'Không thời hạn' }}
                            </div>
                            @if($vc->isExpiringSoon())
                                <div class="badge bg-warning-subtle text-warning-emphasis border border-warning mt-1">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Sắp hết hạn (còn {{ $vc->daysRemaining() }} ngày)
                                </div>
                            @elseif($vc->isOverdue())
                                <div class="badge bg-danger-subtle text-danger border border-danger mt-1">
                                    Đã quá hạn {{ abs($vc->daysRemaining()) }} ngày
                                </div>
                            @endif
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.vendor-contracts.show', $vc->id) }}" class="erp-btn-detail">
                                    Chi tiết
                                </a>
                                <div class="dropdown">
                                    <button class="erp-btn-dots" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item small" href="{{ route('admin.vendor-contracts.show', $vc->id) }}">
                                                <i class="bi bi-eye text-primary me-2"></i>Xem hồ sơ & Phê duyệt
                                            </a>
                                        </li>
                                        @if($vc->isEditable())
                                            <li>
                                                <a class="dropdown-item small" href="{{ route('admin.vendor-contracts.edit', $vc->id) }}">
                                                    <i class="bi bi-pencil-square text-primary me-2"></i>Chỉnh sửa hồ sơ
                                                </a>
                                            </li>
                                        @endif
                                        @if($vc->status === 'draft')
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <form action="{{ route('admin.vendor-contracts.destroy', $vc->id) }}" method="POST"
                                                      onsubmit="return confirm('Xóa bản nháp hợp đồng {{ $vc->contract_code }}?')">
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
                            <i class="bi bi-building-check fs-2 d-block mb-2 opacity-50"></i>
                            Chưa có Hợp đồng Hành chính / Nhà cung cấp nào. Bấm <strong>"Lập HĐ Hành chính"</strong> để quản lý thuê văn phòng, dịch vụ tòa nhà, bảo trì, mua sắm CNTT...
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.table_footer', ['paginator' => $vendorContracts, 'action' => route('admin.vendor-contracts.index')])
</div>
@endsection
