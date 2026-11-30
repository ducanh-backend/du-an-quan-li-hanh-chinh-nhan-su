@extends('layouts.admin')

@section('title', 'Hợp đồng Lao động Điện tử - ' . $contract->contract_code)
@section('breadcrumb_parent', 'Quản lý Hợp đồng')
@section('breadcrumb_current', 'Bản điện tử: ' . $contract->contract_code)

@section('content')
<!-- Thanh công cụ phía trên tờ Hợp đồng Điện tử -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 erp-no-print">
    <div>
        <h1 class="erp-page-title mb-0">
            Hợp đồng Lao động Điện tử ({{ $contract->contract_code }})
            <span class="badge bg-{{ $contract->status_badge }} fs-6 ms-2">{{ $contract->status_label }}</span>
        </h1>
        <small class="text-muted">Dữ liệu hợp đồng được tự động trích xuất từ Hồ sơ Nhân sự và lưu trữ chữ ký số</small>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.contracts.index') }}" class="erp-btn-detail">
            <i class="bi bi-arrow-left me-1"></i> Danh sách HĐ
        </a>
        <a href="{{ route('admin.contracts.edit', $contract->id) }}" class="erp-btn-action active-action">
            <i class="bi bi-pencil-square"></i> Chỉnh sửa điều khoản
        </a>
        <button type="button" onclick="window.print()" class="erp-btn-search">
            <i class="bi bi-printer-fill"></i> In bản điện tử / PDF
        </button>
    </div>
</div>

<!-- KHUNG TỜ GIẤY A4 HỢP ĐỒNG LAO ĐỘNG ĐIỆN TỬ (ĐẦY ĐỦ 6 ĐIỀU KHOẢN PHÁP LÝ) -->
<div class="erp-edoc-wrapper">
    <div class="erp-a4-paper">
        <!-- Quốc hiệu & Tiêu ngữ -->
        <div class="erp-a4-header">
            <div class="text-center" style="width: 44%;">
                <div class="fw-bold text-uppercase">CÔNG TY CỔ PHẦN DOANH NGHIỆP HR</div>
                <div class="fw-semibold">PHÒNG HÀNH CHÍNH - NHÂN SỰ</div>
                <hr class="my-1 mx-auto" style="width: 120px; border-top: 1.5px solid #000;">
                <div class="small mt-1">Số: <strong>{{ $contract->contract_code }}/HĐLĐ-HR</strong></div>
            </div>
            <div class="text-center" style="width: 54%;">
                <div class="fw-bold text-uppercase">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                <div class="fw-bold">Độc lập - Tự do - Hạnh phúc</div>
                <hr class="my-1 mx-auto" style="width: 160px; border-top: 1.5px solid #000;">
                <div class="small fst-italic mt-1">
                    Hà Nội, ngày {{ optional($contract->start_date)->format('d') ?? date('d') }}
                    tháng {{ optional($contract->start_date)->format('m') ?? date('m') }}
                    năm {{ optional($contract->start_date)->format('Y') ?? date('Y') }}
                </div>
            </div>
        </div>

        <!-- Tiêu đề Hợp đồng -->
        <div class="erp-a4-title">HỢP ĐỒNG LAO ĐỘNG</div>
        <div class="erp-a4-subtitle">(Bản điện tử xác thực chữ ký số nội bộ — Loại: {{ $contract->contract_type }})</div>

        <!-- Căn cứ pháp lý -->
        <div class="fst-italic mb-3" style="font-size: 0.95rem;">
            <div>- Căn cứ Bộ luật Lao động nước Cộng hòa Xã hội Chủ nghĩa Việt Nam ngày 20 tháng 11 năm 2019;</div>
            <div>- Căn cứ Nội quy lao động, Quy chế tổ chức và hoạt động của Công ty Cổ phần Doanh nghiệp HR;</div>
            <div>- Căn cứ nhu cầu sử dụng nhân sự của Doanh nghiệp và năng lực chuyên môn của Người lao động.</div>
        </div>

        <div class="mb-2">Hôm nay, tại Trụ sở Phòng Hành chính - Nhân sự Công ty Cổ phần Doanh nghiệp HR, chúng tôi gồm có:</div>

        <!-- MỤC I: BÊN A -->
        <div class="erp-a4-section-title">I. BÊN SỬ DỤNG LAO ĐỘNG (GỌI TẮT LÀ BÊN A)</div>
        <div class="row g-1 mb-2">
            <div class="col-md-7"><strong>Đơn vị:</strong> CÔNG TY CỔ PHẦN DOANH NGHIỆP HR</div>
            <div class="col-md-5"><strong>Mã số doanh nghiệp:</strong> 0108899668</div>
            <div class="col-md-7"><strong>Người đại diện:</strong> {{ $contract->employer_signer_name ?: 'Trưởng phòng Hành chính - Nhân sự' }}</div>
            <div class="col-md-5"><strong>Chức vụ:</strong> Đại diện Quản trị Nhân sự</div>
            <div class="col-12"><strong>Trụ sở chính:</strong> Tòa nhà HR Enterprise Tower, Quận Cầu Giấy, Thành phố Hà Nội</div>
        </div>

        <!-- MỤC II: BÊN B (TỰ ĐỘNG ĐIỀN TỪ HỒ SƠ NHÂN SỰ) -->
        <div class="erp-a4-section-title">II. NGƯỜI LAO ĐỘNG (GỌI TẮT LÀ BÊN B)</div>
        @php $emp = $contract->employee; @endphp
        <div class="row g-1 mb-3">
            <div class="col-md-7"><strong>Họ và tên:</strong> <span class="text-uppercase fw-bold">{{ $emp->full_name ?? '---' }}</span></div>
            <div class="col-md-5"><strong>Mã nhân viên:</strong> <strong>{{ $emp->employee_code ?? '---' }}</strong></div>
            <div class="col-md-4"><strong>Giới tính:</strong> {{ $emp->gender ?? '---' }}</div>
            <div class="col-md-4"><strong>Ngày sinh:</strong> {{ optional($emp?->date_of_birth)->format('d/m/Y') ?: 'Chưa cập nhật' }}</div>
            <div class="col-md-4"><strong>Số CCCD/CMND:</strong> {{ $emp->identity_number ?: 'Chưa cập nhật' }}</div>
            <div class="col-md-7"><strong>Email công việc:</strong> {{ $emp->email ?? '---' }}</div>
            <div class="col-md-5"><strong>Số điện thoại:</strong> {{ $emp->phone ?: 'Chưa cập nhật' }}</div>
            <div class="col-12"><strong>Địa chỉ thường trú:</strong> {{ $emp->address ?: 'Theo hồ sơ nhân sự lưu trữ tại Phòng Hành chính' }}</div>
        </div>

        <div class="mb-2 fst-italic">Sau khi thỏa thuận, hai bên thống nhất giao kết Hợp đồng lao động điện tử với các điều khoản cụ thể như sau:</div>

        <!-- ĐIỀU 1 -->
        <div class="erp-a4-section-title">ĐIỀU 1: CÔNG VIỆC, ĐỊA ĐIỂM VÀ THỜI HẠN HỢP ĐỒNG</div>
        <div><strong>1.1. Loại hợp đồng lao động:</strong> {{ $contract->contract_type }}.</div>
        <div>
            <strong>1.2. Thời hạn hợp đồng:</strong>
            Kể từ ngày <strong>{{ optional($contract->start_date)->format('d/m/Y') }}</strong>
            @if($contract->end_date)
                đến hết ngày <strong>{{ $contract->end_date->format('d/m/Y') }}</strong>.
            @else
                (Hợp đồng không xác định thời hạn).
            @endif
        </div>
        <div><strong>1.3. Bộ phận / Phòng ban công tác:</strong> <strong>{{ $emp->department->name ?? 'Chưa phân phòng' }}</strong> (Mã phòng: {{ $emp->department->code ?? '---' }}).</div>
        <div><strong>1.4. Chức danh chuyên môn (Chức vụ):</strong> <strong>{{ $emp->position_title ?? 'Chuyên viên' }}</strong>.</div>
        <div><strong>1.5. Nhiệm vụ công việc:</strong> Thực hiện các công việc chuyên môn theo Bản mô tả công việc của vị trí {{ $emp->position_title ?? '' }} dưới sự phân công và quản lý trực tiếp của Trưởng bộ phận ({{ $emp->department->manager_name ?? 'Ban Lãnh đạo' }}).</div>

        <!-- ĐIỀU 2 -->
        <div class="erp-a4-section-title">ĐIỀU 2: THỜI GIỜ LÀM VIỆC VÀ THỜI GIỜ NGHỈ NGƠI</div>
        <div><strong>2.1. Thời giờ làm việc chuẩn:</strong> 08 giờ/ngày (44 - 48 giờ/tuần). Buổi sáng từ 08h00 đến 12h00, buổi chiều từ 13h00 đến 17h30.</div>
        <div><strong>2.2. Chế độ chấm công & Làm thêm giờ (OT):</strong> Người lao động có trách nhiệm thực hiện chấm công hàng ngày. Khi phát sinh nhu cầu làm thêm giờ (Overtime), Người lao động phải lập Tờ trình đăng ký OT trên hệ thống có xác nhận của Trưởng bộ phận và phê duyệt của Phòng Hành chính - Nhân sự.</div>
        <div><strong>2.3. Chế độ nghỉ ngơi:</strong> Người lao động được nghỉ lễ, Tết, nghỉ phép năm hưởng nguyên lương (12 ngày phép/năm đối với nhân sự chính thức) theo đúng quy định của Bộ luật Lao động.</div>

        <!-- ĐIỀU 3 -->
        <div class="erp-a4-section-title">ĐIỀU 3: CHẾ ĐỘ TIỀN LƯƠNG, PHỤ CẤP VÀ BẢO HIỂM XÃ HỘI</div>
        <table class="erp-a4-table">
            <thead>
                <tr>
                    <th>Khoản mục chế độ</th>
                    <th>Mức áp dụng theo Hợp đồng</th>
                    <th>Quy định & Hình thức chi trả</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>1. Mức lương cơ bản theo Hợp đồng</strong></td>
                    <td class="text-end fw-bold text-danger">{{ $contract->formatted_salary }} / tháng</td>
                    <td>Tính trên định mức ngày công chuẩn hàng tháng</td>
                </tr>
                <tr>
                    <td><strong>2. Tiền lương làm thêm giờ (OT)</strong></td>
                    <td class="text-center">150% - 200% - 300%</td>
                    <td>Tính theo tổng số giờ OT đã được ký duyệt điện tử</td>
                </tr>
                <tr>
                    <td><strong>3. Bảo hiểm (BHXH, BHYT, BHTN)</strong></td>
                    <td class="text-center">Theo Luật BHXH hiện hành</td>
                    <td>Trích nộp hàng tháng theo quy định của Nhà nước</td>
                </tr>
            </tbody>
        </table>
        <div><strong>3.1. Phương thức thanh toán lương:</strong> Phòng Hành chính - Nhân sự có trách nhiệm chốt Bảng tổng hợp chấm công, nghỉ phép và giờ tăng ca (OT) vào ngày cuối tháng để bàn giao cho Phòng Tài chính - Kế toán thực hiện chi trả lương vào ngày 05 đến ngày 10 của tháng kế tiếp.</div>

        <!-- ĐIỀU 4 & ĐIỀU 5 -->
        <div class="erp-a4-section-title">ĐIỀU 4: QUYỀN LỢI VÀ NGHĨA VỤ CỦA NGƯỜI LAO ĐỘNG (BÊN B)</div>
        <div><strong>4.1. Quyền lợi:</strong> Được trang bị đầy đủ phương tiện làm việc; được hưởng lương, thưởng, chế độ phúc lợi, đào tạo nâng cao nghiệp vụ theo quy chế của Công ty.</div>
        <div><strong>4.2. Nghĩa vụ:</strong> Chấp hành nghiêm chỉnh Nội quy lao động, kỷ luật giờ giấc chấm công, bảo mật thông tin dữ liệu doanh nghiệp và hoàn thành tốt nhiệm vụ được giao.</div>

        <div class="erp-a4-section-title">ĐIỀU 5: QUYỀN HẠN VÀ NGHĨA VỤ CỦA NGƯỜI SỬ DỤNG LAO ĐỘNG (BÊN A)</div>
        <div><strong>5.1.</strong> Bảo đảm việc làm, thanh toán đầy đủ và đúng hạn các chế độ quyền lợi cho Bên B theo thỏa thuận trong hợp đồng.</div>
        <div><strong>5.2.</strong> Có quyền điều chuyển công tác, khen thưởng, kỷ luật hoặc chấm dứt hợp đồng lao động theo quy định của Bộ luật Lao động.</div>

        @if($contract->notes)
            <div class="erp-a4-section-title">ĐIỀU 6: GHI CHÚ & ĐIỀU KHOẢN RIÊNG</div>
            <div>{{ $contract->notes }}</div>
        @endif

        @if($contract->status === 'terminated')
            <div class="alert alert-danger mt-3 mb-2">
                <div class="fw-bold text-uppercase"><i class="bi bi-exclamation-octagon-fill me-1"></i> BIÊN BẢN CHẤM DỨT / THANH LÝ HỢP ĐỒNG LAO ĐỘNG</div>
                <div><strong>Ngày chấm dứt hiệu lực:</strong> {{ optional($contract->terminated_at)->format('d/m/Y') ?? 'Đã chấm dứt' }}</div>
                <div><strong>Lý do chấm dứt hợp đồng:</strong> {{ $contract->termination_reason ?: 'Chấm dứt hợp đồng theo quy định.' }}</div>
            </div>
        @endif

        <!-- KHU VỰC CHỮ KÝ ĐIỆN TỬ 2 BÊN DƯỚI CHÂN HỢP ĐỒNG -->
        <div class="row g-4 mt-4 pt-2">
            <!-- BÊN B: NGƯỜI LAO ĐỘNG -->
            <div class="col-md-6">
                <div class="erp-signature-box {{ $contract->employee_signature ? 'signed' : '' }}">
                    <div>
                        <div class="fw-bold text-uppercase">NGƯỜI LAO ĐỘNG (BÊN B)</div>
                        <div class="small fst-italic text-muted">(Ký điện tử xác nhận đồng ý điều khoản)</div>
                    </div>

                    <div class="my-2">
                        @if($contract->employee_signature)
                            <img src="{{ $contract->employee_signature }}" alt="Chữ ký NLĐ" class="erp-signature-img">
                        @else
                            <div class="text-muted small py-3 erp-no-print">
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary erp-open-sign-modal"
                                    data-bs-toggle="modal"
                                    data-bs-target="#erpSignModal"
                                    data-role="employee"
                                    data-signer="{{ $emp->full_name ?? 'Người lao động' }}"
                                    data-title="Ký điện tử Người lao động (Bên B)">
                                    <i class="bi bi-pen-fill me-1"></i> Nhân sự Ký điện tử (Bên B)
                                </button>
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="fw-bold text-dark">{{ $emp->full_name ?? '---' }}</div>
                        @if($contract->employee_signed_at)
                            <div class="badge bg-success-subtle text-success border border-success-subtle mt-1">
                                <i class="bi bi-patch-check-fill me-1"></i> Đã ký điện tử: {{ $contract->employee_signed_at->format('d/m/Y H:i') }}
                            </div>
                        @else
                            <div class="small text-warning-emphasis">Chưa ký điện tử</div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- BÊN A: ĐẠI DIỆN CÔNG TY / PHÒNG HÀNH CHÍNH - NHÂN SỰ -->
            <div class="col-md-6">
                <div class="erp-signature-box {{ $contract->employer_signature ? 'signed' : '' }}">
                    <div>
                        <div class="fw-bold text-uppercase">ĐẠI DIỆN BÊN SỬ DỤNG LAO ĐỘNG (BÊN A)</div>
                        <div class="small fst-italic text-muted">(Ký số phê duyệt & Đóng dấu Phòng HCNS)</div>
                    </div>

                    @if($contract->employer_signature)
                        <!-- Con dấu mộc đỏ tròn doanh nghiệp -->
                        <div class="erp-red-stamp">
                            <span>CÔNG TY CP HR</span>
                            <span style="font-size: 0.72rem; margin: 2px 0;">★ ĐÃ KÝ SỐ ★</span>
                            <span>PHÒNG HCNS</span>
                        </div>
                    @endif

                    <div class="my-2">
                        @if($contract->employer_signature)
                            <img src="{{ $contract->employer_signature }}" alt="Chữ ký Bên A" class="erp-signature-img">
                        @else
                            <div class="text-muted small py-3 erp-no-print">
                                <button type="button"
                                    class="btn btn-sm btn-primary erp-open-sign-modal"
                                    data-bs-toggle="modal"
                                    data-bs-target="#erpSignModal"
                                    data-role="employer"
                                    data-signer="{{ $contract->employer_signer_name ?: 'Trưởng phòng Hành chính - Nhân sự' }}"
                                    data-title="Ký số & Đóng dấu Đại diện Phòng Hành chính (Bên A)">
                                    <i class="bi bi-award-fill me-1"></i> Ký số & Đóng dấu Công ty (Bên A)
                                </button>
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="fw-bold text-dark">{{ $contract->employer_signer_name ?: 'Trưởng phòng Hành chính - Nhân sự' }}</div>
                        @if($contract->employer_signed_at)
                            <div class="badge bg-danger-subtle text-danger border border-danger-subtle mt-1">
                                <i class="bi bi-shield-fill-check me-1"></i> Đã ký số & đóng dấu: {{ $contract->employer_signed_at->format('d/m/Y H:i') }}
                            </div>
                        @else
                            <div class="small text-warning-emphasis">Chờ Phòng Hành chính ký số</div>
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
                    <i class="bi bi-pen-fill me-1"></i> Ký số Hợp đồng Lao động Điện tử
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <form id="erpSignatureForm" action="{{ route('admin.contracts.sign', $contract->id) }}" method="POST">
                @csrf
                <input type="hidden" name="party" id="erpSignRoleInput" value="employer">
                <input type="hidden" name="signature_data" id="erpSignatureDataInput">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Họ tên & Chức danh người ký xác thực</label>
                        <input type="text" name="signer_name" id="erpSignerNameInput" class="form-control" required>
                    </div>

                    <div class="mb-2 d-flex justify-content-between align-items-center">
                        <label class="form-label fw-semibold small mb-0">Vẽ chữ ký tay trực tiếp vào khung bên dưới:</label>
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
                        Dùng chuột giữ và kéo để ký chữ ký tay, hoặc bấm <strong>"Tạo chữ ký mẫu"</strong> để sinh chữ ký số tự động.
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
