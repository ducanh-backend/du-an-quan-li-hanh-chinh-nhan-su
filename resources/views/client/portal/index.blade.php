@extends('layouts.client')

@section('title', 'Chấm công, Trình OT & Hồ sơ cá nhân')
@section('full_width', true)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-person-workspace text-primary me-2"></i>Không gian Làm việc Cá nhân
        </h4>
        <div class="small text-muted">
            Chấm công hàng ngày, trình đơn đăng ký OT, gửi đơn xin nghỉ phép và ký Hợp đồng lao động điện tử
        </div>
    </div>
    <a href="{{ route('client.home') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Về Bảng tin Hoạt động Công ty
    </a>
</div>

@if(!$employee)
    <div class="wp-card border-warning bg-warning-subtle">
        <h6 class="fw-bold text-dark"><i class="bi bi-info-circle-fill text-warning me-2"></i>Tài khoản chưa liên kết với Hồ sơ Nhân sự</h6>
        <p class="small mb-0 text-dark">
            Email tài khoản hiện tại của bạn là <strong>{{ Auth::user()->email }}</strong>, chưa khớp với Email của nhân viên nào trong bảng Hồ sơ Nhân sự.<br>
            Vui lòng nhờ Phòng Hành chính gắn tài khoản này với Hồ sơ Nhân sự trong mục <strong>Quản lý Tài khoản</strong>, hoặc đăng ký bằng đúng Email công việc của nhân sự.
        </p>
    </div>
@else
    <!-- 1. CHẤM CÔNG REAL-TIME & LỊCH SỬ NGÀY CÔNG -->
    <section id="cham-cong" class="mb-4">
        <div class="wp-checkin-hero mb-3">
            <div class="row align-items-center g-3">
                <div class="col-md-5">
                    <div class="small opacity-75 mb-1">{{ now()->translatedFormat('l, d/m/Y') }}</div>
                    <div id="wpLiveClock" class="wp-live-clock mb-2">{{ now()->format('H:i:s') }}</div>
                    <div class="fw-semibold">{{ $employee->full_name }} ({{ $employee->employee_code }})</div>
                    <div class="small opacity-75">{{ $employee->position_title }} • {{ $employee->department->name ?? '' }}</div>
                </div>

                <div class="col-md-4">
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-white bg-opacity-10 border border-white border-opacity-25 text-center">
                                <div class="small opacity-75">Giờ vào (Check-in)</div>
                                <div class="fs-4 fw-bold">{{ ($todayAttendance && $todayAttendance->check_in) ? substr($todayAttendance->check_in, 0, 5) : '--:--' }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-white bg-opacity-10 border border-white border-opacity-25 text-center">
                                <div class="small opacity-75">Giờ ra (Check-out)</div>
                                <div class="fs-4 fw-bold">{{ ($todayAttendance && $todayAttendance->check_out) ? substr($todayAttendance->check_out, 0, 5) : '--:--' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 d-grid gap-2">
                    <form action="{{ route('client.portal.check-in') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-success fw-bold w-100 py-2 rounded-3" {{ ($todayAttendance && $todayAttendance->check_in) ? 'disabled' : '' }}>
                            <i class="bi bi-fingerprint me-1"></i> Check-in (Vào ca)
                        </button>
                    </form>
                    <form action="{{ route('client.portal.check-out') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-danger fw-bold w-100 py-2 rounded-3" {{ (!$todayAttendance || !$todayAttendance->check_in || $todayAttendance->check_out) ? 'disabled' : '' }}>
                            <i class="bi bi-box-arrow-right me-1"></i> Check-out (Tan ca)
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Lịch sử Chấm công cá nhân gần đây -->
        <div class="wp-card p-0 overflow-hidden">
            <div class="p-3 border-bottom bg-light fw-bold small text-dark">
                <i class="bi bi-clock-history text-primary me-2"></i>Lịch sử Chấm công gần đây của bạn ({{ $recentAttendances->count() }} ngày)
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Ngày làm việc</th>
                            <th>Giờ vào (Check-in)</th>
                            <th>Giờ ra (Check-out)</th>
                            <th class="text-center">Số giờ công</th>
                            <th class="text-end pe-3">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAttendances as $att)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ optional($att->work_date)->format('d/m/Y') }}</td>
                                <td class="text-success fw-semibold">{{ $att->check_in ? substr($att->check_in, 0, 5) : '--:--' }}</td>
                                <td class="text-primary fw-semibold">{{ $att->check_out ? substr($att->check_out, 0, 5) : '--:--' }}</td>
                                <td class="text-center"><span class="badge bg-light text-dark border">{{ $att->work_hours }} giờ</span></td>
                                <td class="text-end pe-3"><span class="badge bg-{{ $att->status_badge }}">{{ $att->status_label }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted">Chưa có lịch sử chấm công. Hãy bấm <strong>Check-in</strong> để bắt đầu!</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- 2. TRUNG TÂM TỜ TRÌNH & ĐỀ XUẤT 3 TAB (NGHỈ BUỔI/PHÉP • TĂNG CA OT • ĐỀ XUẤT LƯƠNG / CHUYỂN CHÍNH) -->
    <section id="don-ot-nghi-phep" class="mb-4">
        <div class="wp-card mb-0">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h6 class="fw-bold text-dark mb-0">
                    <i class="bi bi-send-check-fill text-primary me-2"></i>Trung tâm Tờ trình & Đề xuất Cá nhân
                </h6>
                <ul class="nav nav-pills nav-fill gap-1" id="wpProposalTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active py-1 px-3 small fw-semibold rounded-pill" data-bs-toggle="pill" data-bs-target="#tabLeave" type="button">
                            <i class="bi bi-calendar2-minus me-1"></i> Nghỉ phép / Nghỉ buổi
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 px-3 small fw-semibold rounded-pill" data-bs-toggle="pill" data-bs-target="#tabOt" type="button">
                            <i class="bi bi-stopwatch me-1"></i> Tăng ca (OT)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 px-3 small fw-semibold rounded-pill" data-bs-toggle="pill" data-bs-target="#tabProposal" type="button">
                            <i class="bi bi-graph-up-arrow me-1"></i> Đề xuất Lương / Chuyển chính
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content">
                <!-- TAB 1: TỜ TRÌNH NGHỈ PHÉP / NGHỈ NỬA BUỔI (0.5 NGÀY) -->
                <div class="tab-pane fade show active" id="tabLeave" role="tabpanel">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <form action="{{ route('client.portal.leave.store') }}" method="POST">
                                @csrf
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Loại nghỉ phép</label>
                                        <select name="leave_type" class="form-select form-select-sm">
                                            @foreach(\App\Models\LeaveRequest::LEAVE_TYPES as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Ca / Buổi nghỉ</label>
                                        <select name="leave_session" class="form-select form-select-sm">
                                            @foreach(\App\Models\LeaveRequest::SESSIONS as $sVal => $sLabel)
                                                <option value="{{ $sVal }}">{{ $sLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Từ ngày</label>
                                        <input type="date" name="start_date" value="{{ date('Y-m-d') }}" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Đến hết ngày (nếu nghỉ cả ngày)</label>
                                        <input type="date" name="end_date" value="{{ date('Y-m-d') }}" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Lý do xin nghỉ</label>
                                        <textarea name="reason" rows="2" class="form-control form-control-sm" placeholder="Nhập lý do cụ thể & người hỗ trợ bàn giao..." required></textarea>
                                    </div>
                                    <div class="col-12 text-end mt-2">
                                        <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4 rounded-pill">
                                            <i class="bi bi-send-fill me-1"></i> Gửi Tờ trình Nghỉ phép
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="col-lg-6">
                            <div class="fw-bold small mb-2">Tờ trình Nghỉ phép / Nghỉ buổi của bạn ({{ $leaveRequests->count() }})</div>
                            @forelse($leaveRequests as $lv)
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                                    <div>
                                        <div class="fw-semibold text-dark">
                                            {{ $lv->leave_type }} — <span class="text-primary">{{ $lv->formatted_days }} ngày</span>
                                            @if(($lv->leave_session ?? 'full_day') !== 'full_day')
                                                <span class="badge bg-info-subtle text-info-emphasis ms-1">{{ $lv->session_label }}</span>
                                            @endif
                                        </div>
                                        <div class="text-muted">{{ optional($lv->start_date)->format('d/m/Y') }} &rarr; {{ optional($lv->end_date)->format('d/m/Y') }}</div>
                                    </div>
                                    <span class="badge bg-{{ $lv->status_badge }}">{{ $lv->status_label }}</span>
                                </div>
                            @empty
                                <div class="small text-muted">Bạn chưa gửi tờ trình nghỉ phép / nghỉ buổi nào.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- TAB 2: TỜ TRÌNH LÀM THÊM GIỜ (OT) -->
                <div class="tab-pane fade" id="tabOt" role="tabpanel">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <form action="{{ route('client.portal.ot.store') }}" method="POST">
                                @csrf
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Ngày tăng ca</label>
                                        <input type="date" name="ot_date" value="{{ date('Y-m-d') }}" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Loại ngày & Hệ số</label>
                                        <select name="ot_type" class="form-select form-select-sm">
                                            @foreach(\App\Models\OvertimeRequest::OT_TYPES as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Từ giờ</label>
                                        <input type="time" name="start_time" value="17:30" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Đến giờ</label>
                                        <input type="time" name="end_time" value="20:30" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Nội dung công việc tăng ca</label>
                                        <textarea name="reason" rows="2" class="form-control form-control-sm" placeholder="Nhập lý do & công việc cần làm thêm giờ..." required></textarea>
                                    </div>
                                    <div class="col-12 text-end mt-2">
                                        <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4 rounded-pill">
                                            <i class="bi bi-send-fill me-1"></i> Trình Tờ trình OT
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="col-lg-6">
                            <div class="fw-bold small mb-2">Tờ trình OT của bạn ({{ $overtimeRequests->count() }})</div>
                            @forelse($overtimeRequests as $ot)
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                                    <div>
                                        <div class="fw-semibold text-dark">{{ $ot->request_code }} — {{ optional($ot->ot_date)->format('d/m/Y') }} ({{ $ot->total_hours }}h)</div>
                                        <div class="text-muted">{{ substr($ot->start_time, 0, 5) }} &rarr; {{ substr($ot->end_time, 0, 5) }} • {{ $ot->ot_type }}</div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-{{ $ot->manager_status_badge }}">TP: {{ $ot->manager_status_label }}</span>
                                        <span class="badge bg-{{ $ot->hr_status_badge }}">HCNS: {{ $ot->hr_status_label }}</span>
                                    </div>
                                </div>
                            @empty
                                <div class="small text-muted">Bạn chưa trình tờ trình OT nào.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- TAB 3: TỜ TRÌNH ĐỀ XUẤT TĂNG LƯƠNG / CHUYỂN CHÍNH / THĂNG TIẾN -->
                <div class="tab-pane fade" id="tabProposal" role="tabpanel">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <form action="{{ route('client.portal.proposal.store') }}" method="POST">
                                @csrf
                                <div class="row g-2">
                                    <div class="col-md-12">
                                        <label class="form-label small fw-semibold">Loại Đề xuất</label>
                                        <select name="proposal_type" class="form-select form-select-sm">
                                            @foreach(\App\Models\HrProposal::TYPES as $pKey => $pLabel)
                                                <option value="{{ $pKey }}">{{ $pLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Mức lương đề xuất (VNĐ)</label>
                                        <input type="number" name="proposed_salary" value="{{ (int) $employee->base_salary }}" min="0" step="500000" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Ngày dự kiến áp dụng</label>
                                        <input type="date" name="effective_date" value="{{ date('Y-m-d') }}" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Chức danh mong muốn (Nếu đề xuất thăng chức)</label>
                                        <input type="text" name="proposed_position" value="{{ $employee->position_title }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Thành tích đóng góp & Lý do đề xuất</label>
                                        <textarea name="reason" rows="2" class="form-control form-control-sm" placeholder="Nêu rõ kết quả công việc, KPI hoàn thành hoặc kết quả thử việc..." required></textarea>
                                    </div>
                                    <div class="col-12 text-end mt-2">
                                        <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4 rounded-pill">
                                            <i class="bi bi-send-fill me-1"></i> Gửi Tờ trình Đề xuất
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="col-lg-6">
                            <div class="fw-bold small mb-2">Tờ trình Đề xuất Lương / Bổ nhiệm của bạn ({{ $hrProposals->count() }})</div>
                            @forelse($hrProposals as $pr)
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                                    <div>
                                        <div class="fw-semibold text-dark">{{ $pr->proposal_code }} — {{ $pr->type_label }}</div>
                                        <div class="text-muted">
                                            Đề xuất: {{ $pr->formatted_proposed_salary }}
                                            @if($pr->approved_salary !== null)
                                                • <strong class="text-success">Duyệt: {{ $pr->formatted_approved_salary }}</strong>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="badge bg-{{ $pr->status_badge }}">{{ $pr->status_label }}</span>
                                </div>
                            @empty
                                <div class="small text-muted">Bạn chưa gửi tờ trình đề xuất lương / chuyển chính nào.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. TÀI SẢN CÔNG TY ĐANG CẤP PHÁT CHO BẠN (HÀNH CHÍNH) -->
    <section id="tai-san-cua-toi" class="mb-4">
        <div class="wp-card p-0 overflow-hidden">
            <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                <div class="fw-bold small text-dark">
                    <i class="bi bi-laptop-fill text-primary me-2"></i>Tài sản & Thiết bị Công ty đang cấp phát cho bạn ({{ $assignedAssets->count() }})
                </div>
                <span class="small text-muted">Quản lý bởi Phòng Hành chính</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Mã TS</th>
                            <th>Tên Thiết bị</th>
                            <th>Phân loại</th>
                            <th>Số Serial</th>
                            <th class="text-end pe-3">Ngày bàn giao</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assignedAssets as $asset)
                            <tr>
                                <td class="ps-3 fw-bold text-primary">{{ $asset->asset_code }}</td>
                                <td class="fw-semibold text-dark">{{ $asset->name }}</td>
                                <td>{{ $asset->category }}</td>
                                <td class="font-monospace text-muted">{{ $asset->serial_number ?: '—' }}</td>
                                <td class="text-end pe-3">{{ optional($asset->assigned_at)->format('d/m/Y') ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted">Hiện bạn chưa được cấp phát thiết bị công ty nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- 4. HỢP ĐỒNG LAO ĐỘNG ĐIỆN TỬ CỦA TÔI -->
    <section id="hop-dong-cua-toi">
        <div class="wp-card p-0 overflow-hidden">
            <div class="p-3 border-bottom bg-light fw-bold small text-dark">
                <i class="bi bi-file-earmark-check-fill text-primary me-2"></i>Hợp đồng Lao động Điện tử của tôi ({{ $contracts->count() }})
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Số Hợp đồng</th>
                            <th>Loại hợp đồng</th>
                            <th>Thời hạn</th>
                            <th>Chữ ký của bạn (Bên B)</th>
                            <th>Trạng thái</th>
                            <th class="text-end pe-3">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($contracts as $contract)
                            <tr>
                                <td class="ps-3 fw-bold text-primary">{{ $contract->contract_code }}</td>
                                <td>{{ $contract->contract_type }}</td>
                                <td>{{ optional($contract->start_date)->format('d/m/Y') }} &rarr; {{ $contract->end_date ? $contract->end_date->format('d/m/Y') : 'Vô thời hạn' }}</td>
                                <td>
                                    @if($contract->signed_scan_path)
                                        <span class="badge bg-success-subtle text-success"><i class="bi bi-file-earmark-pdf me-1"></i>Bản giấy (Có Scan)</span>
                                    @elseif($contract->employee_signature)
                                        <span class="badge bg-success-subtle text-success">Đã ký số</span>
                                    @elseif($contract->status === 'revision_requested')
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Đang chờ HCNS sửa</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Chờ bạn ký</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-{{ $contract->status_badge }}">{{ $contract->status_label }}</span></td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('client.portal.contract', $contract->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="bi bi-file-earmark-text me-1"></i> {{ $contract->canEmployeeSign() ? 'Xem & Ký ngay' : 'Xem chi tiết' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted">Chưa có hợp đồng lao động nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endif
@endsection
