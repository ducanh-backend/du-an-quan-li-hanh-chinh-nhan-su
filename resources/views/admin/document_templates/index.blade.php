@extends('layouts.admin')

@section('title', 'Quản lý Mẫu Hợp đồng & Luật Lao động')
@section('breadcrumb_parent', 'Hệ thống & Bảo mật')
@section('breadcrumb_current', 'Mẫu Văn bản & Luật Lao động')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
    <div>
        <h1 class="erp-page-title mb-0">Quản lý Mẫu Hợp đồng & Phiên bản Luật Lao động</h1>
        <small class="text-muted">Chủ động cập nhật điều khoản khi Nhà nước ban hành Luật/Nghị định mới theo từng năm — các Hợp đồng đã ký vẫn giữ nguyên Snapshot gốc!</small>
    </div>
</div>

<form action="{{ route('admin.document-templates.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm mã mẫu, tên mẫu, phiên bản luật...">
    </div>

    <select name="type" class="erp-select">
        <option value="">Tất cả loại văn bản</option>
        @foreach(\App\Models\DocumentTemplate::TYPES as $key => $label)
            <option value="{{ $key }}" {{ request('type') === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.document-templates.index') }}" class="erp-btn-reset" title="Đặt lại">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <a href="{{ route('admin.settings.edit') }}" class="erp-btn-action active-action">
            <i class="bi bi-building-gear"></i> Cấu hình Bên A
        </a>
        <a href="{{ route('admin.document-templates.create') }}" class="erp-btn-action primary">
            <i class="bi bi-plus-circle-fill"></i> Tạo Mẫu Luật mới
        </a>
    </div>
</form>

<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Mã & Tên Mẫu Văn bản</th>
                    <th>Loại văn bản</th>
                    <th>Phiên bản Pháp lý</th>
                    <th class="text-center">Số điều khoản</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($templates as $tpl)
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold text-primary">{{ $tpl->code }}</span>
                                @if($tpl->is_default)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Mặc định</span>
                                @endif
                            </div>
                            <div class="fw-semibold text-dark">{{ $tpl->name }}</div>
                        </td>
                        <td class="small">{{ $tpl->type_label }}</td>
                        <td class="small text-secondary">{{ $tpl->legal_version ?: '—' }}</td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border">{{ is_array($tpl->clauses) ? count($tpl->clauses) : 0 }} điều</span>
                            @if($tpl->type === 'contract')
                                <div class="small text-muted mt-1">{{ $tpl->contracts_count }} HĐ áp dụng</div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($tpl->is_active)
                                <span class="badge bg-success-subtle text-success">Đang áp dụng</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Ngưng áp dụng</span>
                            @endif
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.document-templates.edit', $tpl->id) }}" class="erp-btn-detail">
                                    <i class="bi bi-pencil-square me-1"></i>Biên tập
                                </a>

                                <div class="dropdown">
                                    <button class="erp-btn-dots" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <form action="{{ route('admin.document-templates.duplicate', $tpl->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="dropdown-item small text-primary fw-semibold">
                                                    <i class="bi bi-files me-2"></i>Nhân bản cho Năm Luật mới
                                                </button>
                                            </form>
                                        </li>
                                        @if(!$tpl->is_default)
                                            <li>
                                                <form action="{{ route('admin.document-templates.set-default', $tpl->id) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="dropdown-item small text-success fw-semibold">
                                                        <i class="bi bi-check2-circle me-2"></i>Đặt làm Mẫu Mặc định
                                                    </button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <form action="{{ route('admin.document-templates.destroy', $tpl->id) }}" method="POST"
                                                      onsubmit="return confirm('Xóa mẫu văn bản {{ $tpl->code }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item small text-danger fw-semibold">
                                                        <i class="bi bi-trash3 me-2"></i>Xóa mẫu này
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
                            Chưa có mẫu văn bản nào. Hãy chạy <code>php artisan migrate</code> hoặc bấm <strong>"Tạo Mẫu Luật mới"</strong>!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.table_footer', ['paginator' => $templates, 'action' => route('admin.document-templates.index')])
</div>
@endsection
