@extends('layouts.admin')

@section('title', 'Theo dõi Bảng Chấm công')
@section('breadcrumb_parent', 'Theo dõi Chấm công')
@section('breadcrumb_current', 'Bảng công hàng ngày')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="erp-page-title mb-0">Bảng theo dõi chấm công hàng ngày</h1>

    <!-- Cụm chọn Tháng + Năm + Nút Xuất Excel (.xlsx) gọn đẹp -->
    <form action="{{ route('admin.attendances.export') }}" method="GET" class="d-flex align-items-center gap-2">
        <select name="month" class="erp-select" style="min-width: 115px;">
            @for($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}" {{ (int) request('month', date('n')) === $m ? 'selected' : '' }}>
                    Tháng {{ sprintf('%02d', $m) }}
                </option>
            @endfor
        </select>

        <select name="year" class="erp-select" style="min-width: 110px;">
            @for($y = (int) date('Y') - 2; $y <= (int) date('Y') + 1; $y++)
                <option value="{{ $y }}" {{ (int) request('year', date('Y')) === $y ? 'selected' : '' }}>
                    Năm {{ $y }}
                </option>
            @endfor
        </select>

        <button type="submit" class="btn btn-sm btn-success fw-semibold px-3 py-2 d-inline-flex align-items-center gap-1" style="border-radius: 6px;">
            <i class="bi bi-file-earmark-excel-fill"></i> Xuất Excel
        </button>
    </form>
</div>

<!-- Thanh Bộ lọc 1 hàng ngang -->
<form action="{{ route('admin.attendances.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm Mã NV hoặc Họ tên...">
    </div>

    <select name="department_id" class="erp-select">
        <option value="">Tất cả phòng ban</option>
        @foreach($departments as $dept)
            <option value="{{ $dept->id }}" {{ (string) request('department_id') === (string) $dept->id ? 'selected' : '' }}>
                {{ $dept->code }} - {{ $dept->name }}
            </option>
        @endforeach
    </select>

    <select name="status" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        @foreach(\App\Models\Attendance::STATUS_LABELS as $key => $label)
            <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>

    <div class="erp-date-range">
        <input type="date" name="work_date" value="{{ request('work_date') }}" title="Ngày chấm công">
    </div>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.attendances.index') }}" class="erp-btn-reset" title="Đặt lại bộ lọc">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <a href="{{ route('admin.attendances.create') }}" class="erp-btn-action primary">
            <i class="bi bi-plus-lg"></i> Bổ sung / Điều chỉnh công
        </a>
    </div>
</form>

<!-- Bảng dữ liệu Chấm công (Đúng 6 cột cốt lõi, thoáng & đẹp) -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Nhân sự</th>
                    <th>Ngày chấm công</th>
                    <th>Giờ vào - Giờ ra</th>
                    <th class="text-center">Số giờ công</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $att)
                    <tr>
                        <td class="ps-4">
                            <span class="fw-bold text-primary">{{ $att->employee->employee_code ?? '' }}</span>
                            <span class="fw-semibold text-dark ms-1">{{ $att->employee->full_name ?? 'Đã xóa' }}</span>
                        </td>
                        <td>{{ optional($att->work_date)->format('d/m/Y') }}</td>
                        <td>
                            {{ $att->check_in ? substr($att->check_in, 0, 5) : '--:--' }}
                            &rarr;
                            {{ $att->check_out ? substr($att->check_out, 0, 5) : '--:--' }}
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border">{{ $att->work_hours }} giờ</span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $att->status_badge }}">{{ $att->status_label }}</span>
                        </td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <form action="{{ route('admin.attendances.destroy', $att->id) }}" method="POST" onsubmit="return confirm('Xóa bản ghi chấm công này khỏi danh sách hiển thị?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="erp-btn-detail text-danger">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            Chưa có dữ liệu chấm công. (Nhân viên sẽ tự chấm công ở trang Client, hoặc Admin bấm <strong>Bổ sung / Điều chỉnh công</strong>).
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-table-footer">
        <div>
            <form action="{{ route('admin.attendances.index') }}" method="GET" class="d-inline">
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
            <span>Tổng {{ $attendances->total() }} bản ghi</span>
            @if($attendances->hasPages())
                {{ $attendances->links() }}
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
