@extends('layouts.admin')

@section('title', 'Tờ trình & Phiếu đăng ký OT Điện tử - ' . $overtimeRequest->request_code)
@section('breadcrumb_parent', 'Quản lý Đơn tăng ca (OT)')
@section('breadcrumb_current', 'Bản điện tử: ' . $overtimeRequest->request_code)

@section('content')
<!-- Thanh công cụ phía trên tờ Đơn OT Điện tử -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 erp-no-print">
    <div>
        <h1 class="erp-page-title mb-0">
            Tờ trình & Phiếu đăng ký Làm thêm giờ Điện tử ({{ $overtimeRequest->request_code }})
            <span class="badge bg-{{ $overtimeRequest->hr_status_badge }} fs-6 ms-2">HCNS: {{ $overtimeRequest->hr_status_label }}</span>
        </h1>
        <small class="text-muted">Quy trình ký số 2 cấp: Trưởng bộ phận xác nhận &rarr; Phòng Hành chính phê duyệt đưa vào Bảng Excel cuối tháng</small>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.overtime-requests.index') }}" class="erp-btn-detail">
            <i class="bi bi-arrow-left me-1"></i> Danh sách Tờ trình OT
        </a>
        <button type="button" onclick="window.print()" class="erp-btn-search">
            <i class="bi bi-printer-fill"></i> In bản điện tử / PDF
        </button>
    </div>
</div>

<!-- KHUNG TỜ GIẤY A4 TỜ TRÌNH & PHIẾU ĐĂNG KÝ LÀM THÊM GIỜ (FULL 5 MỤC HÀNH CHÍNH) -->
<div class="erp-edoc-wrapper">
    <div class="erp-a4-paper">
        @php
            $emp = $overtimeRequest->employee;
            $company = $company ?? \App\Models\CompanySetting::current();
            $otTemplate = $otTemplate ?? \App\Models\DocumentTemplate::defaultFor('overtime');
            $otVars = [
                '{{TEN_CONG_TY}}' => $company->company_name,
                '{{PHONG_HCNS}}' => $company->hr_department_name,
                '{{HO_TEN_NLD}}' => $emp->full_name ?? '---',
                '{{PHONG_BAN}}' => $emp->department->name ?? '---',
            ];
            $otSubtitle = \App\Models\DocumentTemplate::renderText($otTemplate->subtitle ?: '(Bản điện tử trình ký 2 cấp)', $otVars);
            $otLegalLines = \App\Models\DocumentTemplate::parseLines($otTemplate->legal_basis, $otVars);
            $otClauses = is_array($otTemplate->clauses) ? $otTemplate->clauses : [];
        @endphp

        <!-- Quốc hiệu & Tiêu ngữ -->
        <div class="erp-a4-header">
            <div class="text-center" style="width: 44%;">
                <div class="fw-bold text-uppercase">{{ $company->company_name }}</div>
                <div class="fw-semibold text-uppercase">{{ $company->hr_department_name }}</div>
                <hr class="my-1 mx-auto" style="width: 120px; border-top: 1.5px solid #000;">
                <div class="small mt-1">Số hiệu: <strong>{{ $overtimeRequest->request_code }}/TTr-OT</strong></div>
            </div>
            <div class="text-center" style="width: 54%;">
                <div class="fw-bold text-uppercase">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                <div class="fw-bold">Độc lập - Tự do - Hạnh phúc</div>
                <hr class="my-1 mx-auto" style="width: 160px; border-top: 1.5px solid #000;">
                <div class="small fst-italic mt-1">
                    {{ $company->city ?: 'Hà Nội' }}, ngày {{ optional($overtimeRequest->ot_date)->format('d') ?? date('d') }}
                    tháng {{ optional($overtimeRequest->ot_date)->format('m') ?? date('m') }}
                    năm {{ optional($overtimeRequest->ot_date)->format('Y') ?? date('Y') }}
                </div>
            </div>
        </div>

        <!-- Tiêu đề Tờ trình -->
        <div class="erp-a4-title">TỜ TRÌNH & PHIẾU ĐĂNG KÝ LÀM THÊM GIỜ (OVERTIME)</div>
        <div class="erp-a4-subtitle">{{ $otSubtitle }}</div>

        @if(!empty($otLegalLines))
            <div class="fst-italic small mb-2">
                @foreach($otLegalLines as $line)
                    <div>{{ $line }}</div>
                @endforeach
            </div>
        @endif

        <!-- Kính gửi -->
        <div class="mb-3 ps-3">
            <div><strong>Kính gửi:</strong></div>
            <div class="ps-4">- Ban Giám đốc {{ $company->company_name }};</div>
            <div class="ps-4">- {{ $company->hr_department_name }};</div>
            <div class="ps-4">- Trưởng bộ phận: <strong>{{ $emp->department->name ?? 'Bộ phận chuyên môn' }}</strong>.</div>
        </div>

        <!-- MỤC I: THÔNG TIN NHÂN SỰ (TỰ ĐỘNG ĐIỀN TỪ HỒ SƠ) -->
        <div class="erp-a4-section-title">I. THÔNG TIN CÁN BỘ NHÂN VIÊN ĐỀ NGHỊ</div>
        <div class="row g-1 mb-2">
            <div class="col-md-6"><strong>Họ và tên nhân sự:</strong> <span class="text-uppercase fw-bold">{{ $emp->full_name ?? '---' }}</span></div>
            <div class="col-md-6"><strong>Mã nhân viên:</strong> <strong>{{ $emp->employee_code ?? '---' }}</strong></div>
            <div class="col-md-6"><strong>Phòng ban trực thuộc:</strong> {{ $emp->department->name ?? '---' }} ({{ $emp->department->code ?? '---' }})</div>
            <div class="col-md-6"><strong>Chức danh / Chức vụ:</strong> {{ $emp->position_title ?? '---' }}</div>
            <div class="col-md-6"><strong>Trưởng bộ phận quản lý:</strong> {{ $emp->department->manager_name ?: 'Ban Lãnh đạo' }}</div>
            <div class="col-md-6"><strong>Điện thoại / Email:</strong> {{ $emp->phone ?: '---' }} • {{ $emp->email ?? '---' }}</div>
        </div>

        <!-- MỤC II: LÝ DO & SỰ CẦN THIẾT -->
        <div class="erp-a4-section-title">II. LÝ DO & SỰ CẦN THIẾT PHẢI LÀM THÊM GIỜ</div>
        <div class="mb-2">
            Căn cứ kế hoạch triển khai công việc thực tế tại <strong>{{ $emp->department->name ?? 'đơn vị' }}</strong> và yêu cầu đảm bảo tiến độ bàn giao nhiệm vụ đúng thời hạn, tôi lập tờ trình này kính đề nghị Trưởng bộ phận và Phòng Hành chính - Nhân sự xem xét, phê duyệt cho tôi được thực hiện làm thêm giờ ngoài khung giờ hành chính với nội dung cụ thể như sau:
        </div>
        <div class="p-2 border rounded bg-light mb-2">
            <strong>Nội dung công việc thực hiện:</strong> {{ $overtimeRequest->reason }}
        </div>

        <!-- MỤC III: BẢNG KÊ CHI TIẾT THỜI GIAN LÀM THÊM -->
        <div class="erp-a4-section-title">III. BẢNG KÊ CHI TIẾT THỜI GIAN & KHỐI LƯỢNG CÔNG VIỆC LÀM THÊM</div>
        <table class="erp-a4-table">
            <thead>
                <tr>
                    <th style="width: 45px;">STT</th>
                    <th>Ngày tăng ca</th>
                    <th>Khung giờ đăng ký</th>
                    <th>Số giờ OT</th>
                    <th>Loại ngày & Hệ số</th>
                    <th>Kết quả / Sản phẩm bàn giao</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">01</td>
                    <td class="text-center fw-semibold">{{ optional($overtimeRequest->ot_date)->format('d/m/Y') }}</td>
                    <td class="text-center">{{ substr($overtimeRequest->start_time, 0, 5) }} &rarr; {{ substr($overtimeRequest->end_time, 0, 5) }}</td>
                    <td class="text-center fw-bold text-danger">{{ $overtimeRequest->total_hours }} giờ</td>
                    <td class="text-center">{{ $overtimeRequest->ot_type }}</td>
                    <td>{{ $overtimeRequest->deliverable ?: 'Hoàn thành hạng mục công việc được giao' }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-end fw-bold">TỔNG SỐ GIỜ LÀM THÊM ĐỀ NGHỊ PHÊ DUYỆT:</td>
                    <td class="text-center fw-bold text-danger">{{ $overtimeRequest->total_hours }} giờ</td>
                    <td colspan="2" class="fst-italic small">Tự động kết chuyển vào Bảng chấm công Excel cuối tháng sau khi hoàn tất 2 cấp ký số</td>
                </tr>
            </tfoot>
        </table>

        <!-- MỤC IV: CAM KẾT & ĐIỀU KHOẢN TỪ MẪU TỜ TRÌNH OT ĐỘNG -->
        @forelse($otClauses as $clause)
            <div class="erp-a4-section-title">{{ \App\Models\DocumentTemplate::renderText($clause['title'] ?? '', $otVars) }}</div>
            @foreach(\App\Models\DocumentTemplate::parseLines($clause['content'] ?? '', $otVars) as $cLine)
                <div class="mb-1">{{ $cLine }}</div>
            @endforeach
        @empty
            <div class="erp-a4-section-title">IV. CAM KẾT CỦA NGƯỜI LAO ĐỘNG & ĐÁNH GIÁ CỦA TRƯỞNG BỘ PHẬN</div>
            <div>1. Người lao động cam kết làm việc đúng khung giờ đã đăng ký và hoàn thành 100% khối lượng công việc ghi tại Mục III.</div>
            <div>2. Trưởng bộ phận chuyên môn chịu trách nhiệm giám sát và nghiệm thu kết quả làm thêm giờ của nhân sự trực thuộc.</div>
        @endforelse

        <!-- MỤC V: Ý KIẾN THẨM ĐỊNH CỦA PHÒNG HÀNH CHÍNH - NHÂN SỰ -->
        <div class="erp-a4-section-title">V. Ý KIẾN THẨM ĐỊNH & PHÊ DUYỆT CỦA PHÒNG HÀNH CHÍNH - NHÂN SỰ</div>
        <div class="p-2 border rounded bg-light mb-3">
            @if($overtimeRequest->hr_status === 'approved')
                <span class="text-success fw-bold">[ĐÃ THẨM ĐỊNH & PHÊ DUYỆT]</span>
                {{ $overtimeRequest->admin_note ?: 'Phòng Hành chính - Nhân sự xác nhận tờ trình hợp lệ, đồng ý ghi nhận ' . $overtimeRequest->total_hours . ' giờ OT vào bảng tổng hợp công tháng ' . optional($overtimeRequest->ot_date)->format('m/Y') . ' để chuyển Phòng Kế toán.' }}
            @elseif($overtimeRequest->hr_status === 'rejected')
                <span class="text-danger fw-bold">[TỪ CHỐI PHÊ DUYỆT]</span>
                {{ $overtimeRequest->admin_note ?: 'Không phê duyệt tính giờ làm thêm.' }}
            @else
                <span class="text-muted fst-italic">Đang chờ Phòng Hành chính - Nhân sự thẩm định và ký số phê duyệt...</span>
            @endif
        </div>

        <!-- KHU VỰC 3 CỘT CHỮ KÝ ĐIỆN TỬ DƯỚI CHÂN TỜ ĐƠN OT -->
        <div class="row g-3 mt-3 pt-2">
            <!-- CỘT 1: NGƯỜI LẬP ĐƠN (NHÂN VIÊN) -->
            <div class="col-md-4">
                <div class="erp-signature-box {{ $overtimeRequest->employee_signature ? 'signed' : '' }}">
                    <div>
                        <div class="fw-bold text-uppercase" style="font-size: 0.9rem;">1. NGƯỜI LẬP ĐƠN</div>
                        <div class="small fst-italic text-muted">(Ký điện tử trình đơn)</div>
                    </div>

                    <div class="my-2">
                        @if($overtimeRequest->employee_signature)
                            <img src="{{ $overtimeRequest->employee_signature }}" alt="Chữ ký NV" class="erp-signature-img">
                        @else
                            <div class="erp-no-print py-2">
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary erp-open-sign-modal"
                                    data-bs-toggle="modal"
                                    data-bs-target="#erpSignModal"
                                    data-role="employee"
                                    data-signer="{{ $emp->full_name ?? 'Nhân viên' }}"
                                    data-title="Ký điện tử Người lập đơn (Nhân sự)">
                                    <i class="bi bi-pen me-1"></i> Nhân viên Ký
                                </button>
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="fw-bold text-dark">{{ $emp->full_name ?? '---' }}</div>
                        <div class="small text-success">
                            <i class="bi bi-check2-circle"></i> Đã trình: {{ optional($overtimeRequest->employee_signed_at ?? $overtimeRequest->created_at)->format('d/m/Y H:i') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- CỘT 2: TRƯỞNG BỘ PHẬN KÝ XÁC NHẬN -->
            <div class="col-md-4">
                <div class="erp-signature-box {{ $overtimeRequest->manager_status === 'approved' ? 'signed' : '' }}">
                    <div>
                        <div class="fw-bold text-uppercase" style="font-size: 0.9rem;">2. TRƯỞNG BỘ PHẬN</div>
                        <div class="small fst-italic text-muted">(Ký xác nhận giao việc)</div>
                    </div>

                    <div class="my-2">
                        @if($overtimeRequest->manager_status === 'approved')
                            <div class="erp-blue-stamp">★ ĐÃ XÁC NHẬN ★</div>
                            @if($overtimeRequest->manager_signature)
                                <div><img src="{{ $overtimeRequest->manager_signature }}" alt="Chữ ký TP" class="erp-signature-img"></div>
                            @endif
                        @else
                            <div class="erp-no-print py-2">
                                <button type="button"
                                    class="btn btn-sm btn-info text-white fw-semibold erp-open-sign-modal"
                                    data-bs-toggle="modal"
                                    data-bs-target="#erpSignModal"
                                    data-role="manager"
                                    data-signer="{{ $overtimeRequest->manager_signer_name ?: ($emp->department->manager_name ?? 'Trưởng bộ phận') }}"
                                    data-title="Trưởng bộ phận Ký số xác nhận OT (Cấp 1)">
                                    <i class="bi bi-pen-fill me-1"></i> Trưởng phòng Ký
                                </button>
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="fw-bold text-dark">{{ $overtimeRequest->manager_signer_name ?: ($emp->department->manager_name ?? 'Trưởng bộ phận') }}</div>
                        @if($overtimeRequest->manager_signed_at)
                            <div class="small text-primary fw-semibold">
                                <i class="bi bi-patch-check-fill"></i> Ký số: {{ $overtimeRequest->manager_signed_at->format('d/m/Y H:i') }}
                            </div>
                        @else
                            <div class="small text-warning-emphasis">Chờ Trưởng phòng ký</div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- CỘT 3: PHÒNG HÀNH CHÍNH - NHÂN SỰ (BẠN) KÝ DUYỆT & ĐÓNG DẤU ĐỎ -->
            <div class="col-md-4">
                <div class="erp-signature-box {{ $overtimeRequest->hr_status === 'approved' ? 'signed' : '' }}">
                    <div>
                        <div class="fw-bold text-uppercase" style="font-size: 0.9rem;">3. PHÒNG HÀNH CHÍNH</div>
                        <div class="small fst-italic text-muted">(Ký duyệt & Đóng dấu chốt công)</div>
                    </div>

                    @if($overtimeRequest->hr_status === 'approved')
                        <div class="erp-red-stamp" style="width: 98px; height: 98px; top: 44px; right: 10px;">
                            <span>{{ mb_strtoupper($company->company_short_name) }}</span>
                            <span style="font-size: 0.68rem; margin: 2px 0;">★ ĐÃ DUYỆT ★</span>
                            <span>CHỐT CÔNG OT</span>
                        </div>
                    @endif

                    <div class="my-2">
                        @if($overtimeRequest->hr_signature)
                            <img src="{{ $overtimeRequest->hr_signature }}" alt="Chữ ký HCNS" class="erp-signature-img">
                        @else
                            <div class="erp-no-print py-2">
                                <button type="button"
                                    class="btn btn-sm btn-primary fw-semibold erp-open-sign-modal"
                                    data-bs-toggle="modal"
                                    data-bs-target="#erpSignModal"
                                    data-role="hr"
                                    data-signer="{{ $overtimeRequest->hr_signer_name ?: 'Trưởng phòng Hành chính - Nhân sự' }}"
                                    data-title="Phòng Hành chính - Nhân sự Ký duyệt & Đóng dấu (Cấp 2)">
                                    <i class="bi bi-award-fill me-1"></i> Hành chính Ký duyệt
                                </button>
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="fw-bold text-dark">{{ $overtimeRequest->hr_signer_name ?: 'Trưởng phòng Hành chính - Nhân sự' }}</div>
                        @if($overtimeRequest->hr_signed_at)
                            <div class="small text-danger fw-semibold">
                                <i class="bi bi-shield-fill-check"></i> Đã ký & đóng dấu: {{ $overtimeRequest->hr_signed_at->format('d/m/Y H:i') }}
                            </div>
                        @else
                            <div class="small text-warning-emphasis">Chờ Hành chính ký duyệt</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL BẢNG VẼ CHỮ KÝ ĐIỆN TỬ (SIGNATURE PAD CANVAS) -->
<div class="modal fade erp-no-print" id="erpSignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold" id="erpSignModalTitle">
                    <i class="bi bi-pen-fill me-1"></i> Ký điện tử Phê duyệt Tờ trình OT
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <form id="erpSignatureForm" action="{{ route('admin.overtime-requests.sign', $overtimeRequest->id) }}" method="POST">
                @csrf
                <input type="hidden" name="role" id="erpSignRoleInput" value="hr">
                <input type="hidden" name="decision" value="approved">
                <input type="hidden" name="signature_data" id="erpSignatureDataInput">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Họ tên & Chức danh người ký</label>
                        <input type="text" name="signer_name" id="erpSignerNameInput" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Ý kiến thẩm định / Ghi chú phê duyệt</label>
                        <input type="text" name="admin_note" class="form-control" placeholder="VD: Đồng ý phê duyệt và kết chuyển giờ OT vào bảng công tháng...">
                    </div>

                    <div class="mb-2 d-flex justify-content-between align-items-center">
                        <label class="form-label fw-semibold small mb-0">Bảng vẽ chữ ký tay điện tử:</label>
                        <div class="d-flex gap-1">
                            <button type="button" id="erpAutoSignatureBtn" class="btn btn-xs btn-outline-primary py-1 px-2 small">
                                <i class="bi bi-magic"></i> Tạo chữ ký mẫu
                            </button>
                            <button type="button" id="erpClearSignatureBtn" class="btn btn-xs btn-outline-secondary py-1 px-2 small">
                                <i class="bi bi-eraser"></i> Xóa ký lại
                            </button>
                        </div>
                    </div>

                    <div class="erp-sig-canvas-wrap">
                        <canvas id="erpSignatureCanvas" class="erp-sig-canvas"></canvas>
                    </div>
                    <div class="form-text small">
                        Dùng chuột vẽ trực tiếp chữ ký tay hoặc bấm <strong>"Tạo chữ ký mẫu"</strong> để ký nhanh.
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="erp-btn-detail px-3 py-2" data-bs-dismiss="modal">Hủy bỏ</button>
                    <button type="submit" class="erp-btn-search px-4 py-2">
                        <i class="bi bi-patch-check-fill"></i> Xác nhận Ký số & Đóng dấu
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
