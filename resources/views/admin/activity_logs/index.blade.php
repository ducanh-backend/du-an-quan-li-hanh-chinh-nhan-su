@extends('layouts.admin')

@section('title', 'Nhật ký Hoạt động Hệ thống (Audit Log)')
@section('breadcrumb_parent', 'Hệ thống')
@section('breadcrumb_current', 'Nhật ký Hoạt động')

@section('content')
<h1 class="erp-page-title">Nhật ký Hoạt động Hệ thống (Enterprise Audit Trail)</h1>

<form action="{{ route('admin.activity-logs.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm hành động, mô tả, IP hoặc người thực hiện...">
    </div>

    <select name="module" class="erp-select">
        <option value="">Tất cả phân hệ</option>
        @foreach(\App\Models\ActivityLog::MODULES as $modKey => $modLabel)
            <option value="{{ $modKey }}" {{ request('module') === $modKey ? 'selected' : '' }}>{{ $modLabel }}</option>
        @endforeach
    </select>

    <select name="user_id" class="erp-select">
        <option value="">Tất cả tài khoản</option>
        @foreach($users as $u)
            <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->email }})</option>
        @endforeach
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tra cứu
    </button>

    <a href="{{ route('admin.activity-logs.index') }}" class="erp-btn-reset" title="Đặt lại bộ lọc">
        <i class="bi bi-arrow-clockwise"></i>
    </a>
</form>

<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Thời gian</th>
                    <th>Người thực hiện</th>
                    <th class="text-center">Phân hệ</th>
                    <th>Hành động</th>
                    <th>Chi tiết sự kiện</th>
                    <th class="text-end pe-4">Địa chỉ IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="ps-4 text-nowrap">
                            <div class="fw-semibold text-dark">{{ optional($log->created_at)->format('d/m/Y') }}</div>
                            <div class="small text-muted">{{ optional($log->created_at)->format('H:i:s') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $log->user->name ?? 'Hệ thống' }}</div>
                            <div class="small text-muted">{{ $log->user->email ?? '' }}</div>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-primary-subtle text-primary">{{ $log->module }}</span>
                        </td>
                        <td class="fw-semibold text-dark text-nowrap">{{ $log->action }}</td>
                        <td class="small text-secondary">{{ $log->description }}</td>
                        <td class="text-end pe-4 font-monospace small text-muted">{{ $log->ip_address ?: '127.0.0.1' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-shield-check fs-2 d-block mb-2 opacity-50"></i>
                            Chưa có bản ghi nhật ký nào. Các thao tác quan trọng (Ký số, Chấm dứt hợp đồng, Cấp phát tài sản, Đặt phòng họp, Xuất Excel...) sẽ tự động được ghi vết tại đây!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('admin.partials.table_footer', ['paginator' => $logs, 'action' => route('admin.activity-logs.index')])
</div>
@endsection
