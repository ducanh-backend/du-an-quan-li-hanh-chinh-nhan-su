@extends('layouts.admin')

@section('title', 'Tờ trình Đề xuất Lương, Bổ nhiệm & Chuyển chính')
@section('breadcrumb_parent', 'Tờ trình & Đề xuất')
@section('breadcrumb_current', 'Đề xuất Lương & Bổ nhiệm')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
    <div>
        <h1 class="erp-page-title mb-0">Tờ trình Đề xuất Lương, Bổ nhiệm & Chuyển chính thức</h1>
        <small class="text-muted">Quy trình khép kín: Đề xuất &rarr; HCNS thẩm định &rarr; Giám đốc chốt lương &rarr; 1-Click khởi tạo Hợp đồng / Phụ lục</small>
    </div>
</div>

<form action="{{ route('admin.hr-proposals.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm mã tờ trình, nhân sự, chức danh đề xuất...">
    </div>

    <select name="proposal_type" class="erp-select">
        <option value="">Tất cả loại đề xuất</option>
        @foreach(\App\Models\HrProposal::TYPES as $tKey => $tLabel)
            <option value="{{ $tKey }}" {{ request('proposal_type') === $tKey ? 'selected' : '' }}>{{ $tLabel }}</option>
        @endforeach
    </select>

    <select name="status" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        @foreach(\App\Models\HrProposal::STATUS_LABELS as $sKey => $sLabel)
            <option value="{{ $sKey }}" {{ request('status') === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.hr-proposals.index') }}" class="erp-btn-reset" title="Đặt lại">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <span class="erp-btn-action active-action">Chờ HCNS ({{ $pendingHrCount }})</span>
        <span class="erp-btn-action active-action">Chờ GĐ ({{ $pendingDirectorCount }})</span>
        <span class="erp-btn-action active-action">Đã duyệt ({{ $approvedCount }})</span>
        <a href="{{ route('admin.hr-proposals.create') }}" class="erp-btn-action primary">
            <i class="bi bi-file-earmark-plus-fill"></i> Lập Tờ trình Đề xuất
        </a>
    </div>
</form>

<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Số Tờ trình & Loại đề xuất</th>
                    <th>Nhân sự được đề xuất</th>
                    <th>Thay đổi Chức vụ / Lương</th>
                    <th>Hiệu lực dự kiến</th>
                    <th class="text-center">Trạng thái duyệt</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($proposals as $prop)
                    <tr>
                        <td class="ps-4">
                            <a href="{{ route('admin.hr-proposals.show', $prop->id) }}" class="fw-bold text-primary text-decoration-none">
                                {{ $prop->proposal_code }}
                            </a>
                            <div class="small text-dark">{{ $prop->type_label }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $prop->employee->full_name ?? '---' }}</div>
                            <div class="small text-muted">{{ $prop->employee->employee_code ?? '' }} • {{ $prop->employee->department->name ?? '' }}</div>
                        </td>
                        <td>
                            <div class="small">
                                {{ $prop->current_position ?: '---' }} &rarr; <strong class="text-primary">{{ $prop->proposed_position ?: '---' }}</strong>
                            </div>
                            <div class="small fw-bold text-danger">
                                {{ $prop->approved_salary !== null ? 'Chốt: ' . $prop->formatted_approved_salary : 'Đề xuất: ' . $prop->formatted_proposed_salary }}
                            </div>
                        </td>
                        <td class="small">
                            {{ optional($prop->effective_date)->format('d/m/Y') }}
                            @if($prop->contract)
                                <div>
                                    <a href="{{ route('admin.contracts.show', $prop->contract->id) }}" class="text-success fw-semibold text-decoration-none">
                                        <i class="bi bi-link-45deg"></i>{{ $prop->contract->contract_code }}
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $prop->status_badge }}">{{ $prop->status_label }}</span>
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.hr-proposals.show', $prop->id) }}" class="erp-btn-detail">
                                    Xem / Duyệt
                                </a>
                                @if(!in_array($prop->status, ['approved', 'completed'], true) && Auth::user()->canManageHr())
                                    <form action="{{ route('admin.hr-proposals.destroy', $prop->id) }}" method="POST"
                                          onsubmit="return confirm('Xóa tờ trình {{ $prop->proposal_code }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="erp-btn-dots text-danger" title="Xóa">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            Chưa có Tờ trình Đề xuất Lương / Bổ nhiệm nào. Bấm <strong>"Lập Tờ trình Đề xuất"</strong> để bắt đầu!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.table_footer', ['paginator' => $proposals, 'action' => route('admin.hr-proposals.index')])
</div>
@endsection
