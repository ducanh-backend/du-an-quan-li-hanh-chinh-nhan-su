@extends('layouts.admin')

@section('title', 'Tờ trình Đề xuất Nhân sự - ' . $hrProposal->proposal_code)
@section('breadcrumb_parent', 'Tờ trình & Đề xuất')
@section('breadcrumb_current', 'Tờ trình: ' . $hrProposal->proposal_code)

@section('content')
@php
    $emp = $hrProposal->employee;
    $isDirector = Auth::user()->isAdmin();
    $canManageHr = Auth::user()->canManageHr();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 erp-no-print">
    <div>
        <h1 class="erp-page-title mb-0">
            Tờ trình Đề xuất Nhân sự ({{ $hrProposal->proposal_code }})
            <span class="badge bg-{{ $hrProposal->status_badge }} fs-6 ms-2">{{ $hrProposal->status_label }}</span>
        </h1>
        <small class="text-muted">{{ $hrProposal->type_label }} — Người lập: {{ $hrProposal->creator->name ?? '---' }}</small>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.hr-proposals.index') }}" class="erp-btn-detail">
            <i class="bi bi-arrow-left me-1"></i> Danh sách
        </a>

        @if($canManageHr && $hrProposal->status === 'approved' && !$hrProposal->contract)
            <a href="{{ route('admin.contracts.create', ['proposal_id' => $hrProposal->id]) }}" class="btn btn-sm btn-success fw-semibold px-3">
                <i class="bi bi-file-earmark-plus-fill me-1"></i>
                {{ $hrProposal->proposal_type === 'probation_to_official' ? '1-Click Khởi tạo HĐ Chính thức' : '1-Click Khởi tạo Phụ lục HĐ' }}
            </a>
        @elseif($hrProposal->contract && $canManageHr)
            <a href="{{ route('admin.contracts.show', $hrProposal->contract->id) }}" class="btn btn-sm btn-outline-success fw-semibold px-3">
                <i class="bi bi-file-earmark-check me-1"></i> Xem HĐ / Phụ lục ({{ $hrProposal->contract->contract_code }})
            </a>
        @endif

        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark fw-semibold px-3">
            <i class="bi bi-printer-fill me-1"></i> In Tờ trình A4
        </button>
    </div>
</div>

<!-- KHUNG PHÊ DUYỆT 2 CẤP (ẨN KHI IN) -->
@if($canManageHr && $hrProposal->status === 'pending_hr')
    <div class="erp-card p-4 mb-3 border-warning erp-no-print">
        <h6 class="fw-bold text-primary mb-2"><i class="bi bi-clipboard2-check-fill me-1"></i>Cấp 1 — Phòng HCNS Thẩm định Quỹ lương & Hồ sơ</h6>
        <form action="{{ route('admin.hr-proposals.hr-review', $hrProposal->id) }}" method="POST" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-7">
                <label class="form-label small fw-semibold">Ý kiến thẩm định của Phòng HCNS <span class="text-danger">*</span></label>
                <input type="text" name="hr_note" class="form-control form-control-sm" placeholder="VD: Đã đối chiếu khung lương bậc 2 và KPI đạt 105%, kính trình Giám đốc phê duyệt..." required>
            </div>
            <div class="col-md-5 d-flex gap-2">
                <button type="submit" name="decision" value="forward" class="btn btn-sm btn-primary fw-semibold flex-grow-1">
                    <i class="bi bi-send-check me-1"></i> Thẩm định & Trình Giám đốc
                </button>
                <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger fw-semibold" onclick="return confirm('Từ chối tờ trình này?')">
                    Từ chối
                </button>
            </div>
        </form>
    </div>
@endif

@if($isDirector && in_array($hrProposal->status, ['pending_hr', 'pending_director'], true))
    <div class="erp-card p-4 mb-3 border-primary erp-no-print">
        <h6 class="fw-bold text-primary mb-2"><i class="bi bi-award-fill me-1"></i>Cấp 2 — Giám đốc Phê duyệt & Chốt Mức lương Cuối cùng</h6>
        <form action="{{ route('admin.hr-proposals.director-decision', $hrProposal->id) }}" method="POST" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Mức lương chốt duyệt (VNĐ)</label>
                <input type="number" name="approved_salary" value="{{ (int) $hrProposal->proposed_salary }}" min="0" step="100000" class="form-control form-control-sm fw-bold text-danger">
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Ý kiến chỉ đạo của Giám đốc</label>
                <input type="text" name="director_note" class="form-control form-control-sm" placeholder="VD: Đồng ý phê duyệt, giao Phòng HCNS soạn Phụ lục ký kết...">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success fw-semibold flex-grow-1">
                    <i class="bi bi-check2-circle me-1"></i> Phê duyệt Tờ trình
                </button>
                <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger fw-semibold" onclick="return confirm('Từ chối tờ trình đề xuất này?')">
                    Từ chối
                </button>
            </div>
        </form>
    </div>
@endif

<!-- BẢN IN TỜ TRÌNH ĐỀ XUẤT NHÂN SỰ CHUẨN A4 -->
<div class="erp-edoc-wrapper">
    <div class="erp-a4-paper">
        <div class="erp-a4-header">
            <div class="text-center" style="width: 44%;">
                <div class="fw-bold text-uppercase">{{ $company->company_name }}</div>
                <div class="fw-semibold text-uppercase">{{ $company->hr_department_name }}</div>
                <hr class="my-1 mx-auto" style="width: 120px; border-top: 1.5px solid #000;">
                <div class="small mt-1">Số: <strong>{{ $hrProposal->proposal_code }}/TTr-NS</strong></div>
            </div>
            <div class="text-center" style="width: 54%;">
                <div class="fw-bold text-uppercase">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                <div class="fw-bold">Độc lập - Tự do - Hạnh phúc</div>
                <hr class="my-1 mx-auto" style="width: 160px; border-top: 1.5px solid #000;">
                <div class="small fst-italic mt-1">
                    {{ $company->city ?: 'Hà Nội' }}, ngày {{ optional($hrProposal->created_at)->format('d') ?? date('d') }}
                    tháng {{ optional($hrProposal->created_at)->format('m') ?? date('m') }}
                    năm {{ optional($hrProposal->created_at)->format('Y') ?? date('Y') }}
                </div>
            </div>
        </div>

        <div class="erp-a4-title">TỜ TRÌNH ĐỀ XUẤT ĐIỀU CHỈNH NHÂN SỰ</div>
        <div class="erp-a4-subtitle">(V/v: {{ $hrProposal->type_label }})</div>

        <div class="mb-3 ps-3">
            <div><strong>Kính gửi:</strong> Ban Giám đốc {{ $company->company_name }} & {{ $company->hr_department_name }}</div>
        </div>

        <div class="erp-a4-section-title">I. THÔNG TIN CÁN BỘ NHÂN VIÊN ĐƯỢC ĐỀ XUẤT</div>
        <div class="row g-1 mb-3">
            <div class="col-md-6"><strong>Họ và tên:</strong> <span class="text-uppercase fw-bold">{{ $emp->full_name ?? '---' }}</span></div>
            <div class="col-md-6"><strong>Mã nhân viên:</strong> <strong>{{ $emp->employee_code ?? '---' }}</strong></div>
            <div class="col-md-6"><strong>Phòng ban hiện tại:</strong> {{ $hrProposal->currentDepartment->name ?? ($emp->department->name ?? '---') }}</div>
            <div class="col-md-6"><strong>Chức danh hiện tại:</strong> {{ $hrProposal->current_position ?: '---' }}</div>
            <div class="col-md-6"><strong>Ngày dự kiến áp dụng:</strong> <strong>{{ optional($hrProposal->effective_date)->format('d/m/Y') }}</strong></div>
            <div class="col-md-6"><strong>Người đề xuất:</strong> {{ $hrProposal->creator->name ?? '---' }}</div>
        </div>

        <div class="erp-a4-section-title">II. NỘI DUNG ĐỀ XUẤT THAY ĐỔI</div>
        <table class="erp-a4-table my-2">
            <thead>
                <tr>
                    <th>Hạng mục</th>
                    <th>Hiện tại</th>
                    <th>Đề xuất mới</th>
                    <th>Giám đốc phê duyệt</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Phòng ban công tác</strong></td>
                    <td>{{ $hrProposal->currentDepartment->name ?? '---' }}</td>
                    <td class="fw-semibold">{{ $hrProposal->proposedDepartment->name ?? ($hrProposal->currentDepartment->name ?? '---') }}</td>
                    <td>{{ $hrProposal->status === 'approved' || $hrProposal->status === 'completed' ? 'Đồng ý' : 'Chờ duyệt' }}</td>
                </tr>
                <tr>
                    <td><strong>Chức danh / Chức vụ</strong></td>
                    <td>{{ $hrProposal->current_position ?: '---' }}</td>
                    <td class="fw-bold text-primary">{{ $hrProposal->proposed_position ?: $hrProposal->current_position }}</td>
                    <td>{{ $hrProposal->assign_as_dept_manager ? 'Bổ nhiệm Trưởng phòng' : ($hrProposal->status === 'approved' || $hrProposal->status === 'completed' ? 'Đồng ý' : 'Chờ duyệt') }}</td>
                </tr>
                @if($canManageHr)
                <tr>
                    <td><strong>Mức lương cơ bản</strong></td>
                    <td>{{ $hrProposal->formatted_current_salary }}</td>
                    <td class="fw-semibold">{{ $hrProposal->formatted_proposed_salary }}</td>
                    <td class="fw-bold text-danger">
                        {{ $hrProposal->approved_salary !== null ? $hrProposal->formatted_approved_salary : 'Chờ Giám đốc chốt' }}
                    </td>
                </tr>
                @else
                <tr>
                    <td><strong>Mức lương đề xuất</strong></td>
                    <td class="fst-italic text-muted">Bảo mật</td>
                    <td class="fw-semibold">{{ $hrProposal->formatted_proposed_salary }}</td>
                    <td class="fw-bold text-danger">{{ $hrProposal->approved_salary !== null ? $hrProposal->formatted_approved_salary : 'Chờ chốt' }}</td>
                </tr>
                @endif
            </tbody>
        </table>

        <div class="erp-a4-section-title">III. ĐÁNH GIÁ THÀNH TÍCH & LÝ DO ĐỀ XUẤT</div>
        <div class="p-3 bg-light border rounded mb-3" style="white-space: pre-line;">{{ $hrProposal->reason }}</div>

        <div class="erp-a4-section-title">IV. Ý KIẾN THẨM ĐỊNH & PHÊ DUYỆT</div>
        <div class="mb-2">
            <strong>1. Phòng Hành chính - Nhân sự:</strong>
            {{ $hrProposal->hr_note ?: 'Đang chờ thẩm định...' }}
            @if($hrProposal->hr_reviewed_at)
                <span class="small text-muted">({{ $hrProposal->hrReviewer->name ?? '' }} — {{ $hrProposal->hr_reviewed_at->format('d/m/Y H:i') }})</span>
            @endif
        </div>
        <div class="mb-3">
            <strong>2. Ban Giám đốc:</strong>
            {{ $hrProposal->director_note ?: 'Đang chờ phê duyệt...' }}
            @if($hrProposal->approved_at)
                <span class="small text-muted">({{ $hrProposal->approver->name ?? '' }} — {{ $hrProposal->approved_at->format('d/m/Y H:i') }})</span>
            @endif
        </div>

        <div class="row g-3 mt-4 pt-2 text-center erp-sign-row">
            <div class="col-4">
                <div class="fw-bold text-uppercase small">NGƯỜI ĐỀ XUẤT</div>
                <div class="erp-sign-space"></div>
                <div class="fw-bold">{{ $hrProposal->creator->name ?? '---' }}</div>
            </div>
            <div class="col-4">
                <div class="fw-bold text-uppercase small">PHÒNG HÀNH CHÍNH - NS</div>
                <div class="erp-sign-space">
                    @if($hrProposal->hr_reviewed_at)
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Đã thẩm định</span>
                    @endif
                </div>
                <div class="fw-bold">{{ $hrProposal->hrReviewer->name ?? $company->hr_department_name }}</div>
            </div>
            <div class="col-4">
                <div class="fw-bold text-uppercase small">BAN GIÁM ĐỐC PHÊ DUYỆT</div>
                <div class="erp-sign-space">
                    @if(in_array($hrProposal->status, ['approved', 'completed'], true))
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2">★ ĐÃ PHÊ DUYỆT ★</span>
                    @endif
                </div>
                <div class="fw-bold">{{ $hrProposal->approver->name ?? $company->representative_name }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
