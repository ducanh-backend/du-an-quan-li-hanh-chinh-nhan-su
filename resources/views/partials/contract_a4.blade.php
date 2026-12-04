@php
    $emp = $contract->employee;
    $mode = $mode ?? 'admin';
    $company = $company ?? \App\Models\CompanySetting::current();
    $legalDoc = $legalDoc ?? $contract->resolvedLegalDocument($company);
    $employerSigner = $contract->employer_signer_name ?: ($company->representative_name ?: 'Trưởng phòng Hành chính - Nhân sự');
    $isPaperSigned = !empty($contract->signed_scan_path);
    $isDirector = Auth::check() && Auth::user()->isAdmin();

    // Tính tiến độ 4 bước cho thanh Stepper (ẩn khi in giấy A4)
    $step = match ($contract->status) {
        'draft', 'revision_requested' => 1,
        'pending_employee' => 2,
        'pending_employer' => 3,
        'active', 'expired', 'terminated' => 4,
        default => 1,
    };
@endphp

<!-- THANH TIẾN ĐỘ VÒNG ĐỜI KÝ DUYỆT HỢP ĐỒNG (ẨN KHI IN GIẤY A4) -->
<div class="erp-card p-3 mb-3 erp-no-print">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div class="small fw-bold text-dark">
            <i class="bi bi-diagram-3-fill text-primary me-1"></i>
            Tiến độ Hợp đồng ({{ $contract->signing_method_label }})
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($isPaperSigned)
                <a href="{{ asset($contract->signed_scan_path) }}" target="_blank" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Xem / Tải bản Scan đã ký tươi
                </a>
            @endif
            <span class="badge bg-{{ $contract->status_badge }}">{{ $contract->status_label }}</span>
        </div>
    </div>

    <div class="erp-stepper">
        <div class="erp-step {{ $step >= 1 ? 'done' : '' }}">
            <span class="erp-step-dot">1</span>
            <span>HCNS Soạn thảo</span>
        </div>
        <div class="erp-step {{ $step >= 2 ? 'done' : '' }}">
            <span class="erp-step-dot">2</span>
            <span>{{ $contract->signing_method === 'paper' ? 'In A4 Ký tươi / Tải Scan' : 'Nhân sự (Bên B) Ký số' }}</span>
        </div>
        <div class="erp-step {{ $step >= 3 ? 'done' : '' }}">
            <span class="erp-step-dot">3</span>
            <span>Giám đốc (Bên A) Duyệt & Ký</span>
        </div>
        <div class="erp-step {{ $step >= 4 ? 'done' : '' }}">
            <span class="erp-step-dot">4</span>
            <span>Hiệu lực (Khóa 100%)</span>
        </div>
    </div>

    @if($contract->status === 'revision_requested' && $contract->revision_note)
        <div class="alert alert-warning border-warning mt-3 mb-0 py-2 px-3 small">
            <div class="fw-bold text-dark"><i class="bi bi-chat-left-text-fill text-warning me-1"></i>Phản hồi báo sai / Yêu cầu điều chỉnh từ Nhân sự ({{ optional($contract->revision_requested_at)->format('d/m/Y H:i') }}):</div>
            <div class="mt-1 text-dark">"{{ $contract->revision_note }}"</div>
        </div>
    @endif
</div>

<!-- KHUNG TỜ GIẤY A4 HỢP ĐỒNG LAO ĐỘNG CHUẨN PHÁP LUẬT VIỆT NAM (TỐI ƯU IN GIẤY KÝ TƯƠI + KÝ ĐIỆN TỬ) -->
<div class="erp-edoc-wrapper">
    <div class="erp-a4-paper">
        <!-- Quốc hiệu & Tiêu ngữ -->
        <div class="erp-a4-header">
            <div class="text-center" style="width: 44%;">
                <div class="fw-bold text-uppercase">{{ $company->company_name }}</div>
                <div class="fw-semibold text-uppercase">{{ $company->hr_department_name }}</div>
                <hr class="my-1 mx-auto" style="width: 120px; border-top: 1.5px solid #000;">
                <div class="small mt-1">Số: <strong>{{ $contract->contract_code }}/HĐLĐ</strong></div>
            </div>
            <div class="text-center" style="width: 54%;">
                <div class="fw-bold text-uppercase">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                <div class="fw-bold">Độc lập - Tự do - Hạnh phúc</div>
                <hr class="my-1 mx-auto" style="width: 160px; border-top: 1.5px solid #000;">
                <div class="small fst-italic mt-1">
                    {{ $company->city ?: 'Hà Nội' }}, ngày {{ optional($contract->start_date)->format('d') ?? date('d') }}
                    tháng {{ optional($contract->start_date)->format('m') ?? date('m') }}
                    năm {{ optional($contract->start_date)->format('Y') ?? date('Y') }}
                </div>
            </div>
        </div>

        <!-- Tiêu đề Hợp đồng -->
        <div class="erp-a4-title">
            {{ str_contains(mb_strtolower($contract->contract_type), 'phụ lục') ? 'PHỤ LỤC HỢP ĐỒNG LAO ĐỘNG' : 'HỢP ĐỒNG LAO ĐỘNG' }}
        </div>
        <div class="erp-a4-subtitle">{{ $legalDoc['subtitle'] }}</div>
        @if($contract->parentContract)
            <div class="text-center small fw-semibold mb-2">
                (Đính kèm Hợp đồng gốc số: {{ $contract->parentContract->contract_code }} ký ngày {{ optional($contract->parentContract->start_date)->format('d/m/Y') }})
            </div>
        @endif

        @if(!empty($legalDoc['legal_version']))
            <div class="text-center small text-muted mb-3 erp-no-print">
                <span class="badge bg-light text-secondary border">
                    <i class="bi bi-shield-check me-1"></i>Phiên bản Luật: {{ $legalDoc['legal_version'] }}
                    @if($contract->isLockedForLegalEdit())
                        • <strong class="text-success">Đã khóa bất biến</strong>
                    @endif
                </span>
            </div>
        @endif

        <!-- Căn cứ pháp lý (Đọc động từ Mẫu / Snapshot) -->
        @if(!empty($legalDoc['legal_basis_lines']))
            <div class="fst-italic mb-3" style="font-size: 0.94rem;">
                @foreach($legalDoc['legal_basis_lines'] as $basisLine)
                    <div>{{ $basisLine }}</div>
                @endforeach
            </div>
        @endif

        <div class="mb-2">
            Hôm nay, ngày {{ optional($contract->start_date)->format('d/m/Y') ?? date('d/m/Y') }},
            tại trụ sở <strong>{{ $company->company_name }}</strong>, chúng tôi gồm có:
        </div>

        <!-- MỤC I: BÊN A (Cấu hình Doanh nghiệp) -->
        <div class="erp-a4-section-title">I. BÊN SỬ DỤNG LAO ĐỘNG (GỌI TẮT LÀ BÊN A)</div>
        <div class="row g-1 mb-2">
            <div class="col-md-7"><strong>Đơn vị:</strong> <span class="text-uppercase fw-bold">{{ $company->company_name }}</span></div>
            <div class="col-md-5"><strong>Mã số doanh nghiệp:</strong> {{ $company->tax_code ?: 'Chưa cập nhật' }}</div>
            <div class="col-md-7"><strong>Người đại diện:</strong> {{ $employerSigner }}</div>
            <div class="col-md-5"><strong>Chức vụ:</strong> {{ $company->representative_title ?: 'Đại diện pháp luật' }}</div>
            <div class="col-md-7"><strong>Trụ sở chính:</strong> {{ $company->address ?: 'Chưa cập nhật' }}</div>
            <div class="col-md-5"><strong>Điện thoại / Email:</strong> {{ $company->phone ?: '---' }} • {{ $company->email ?: '---' }}</div>
        </div>

        <!-- MỤC II: BÊN B (Hồ sơ Nhân sự) -->
        <div class="erp-a4-section-title">II. NGƯỜI LAO ĐỘNG (GỌI TẮT LÀ BÊN B)</div>
        <div class="row g-1 mb-3">
            <div class="col-md-7"><strong>Họ và tên:</strong> <span class="text-uppercase fw-bold">{{ $emp->full_name ?? '---' }}</span></div>
            <div class="col-md-5"><strong>Mã nhân viên:</strong> <strong>{{ $emp->employee_code ?? '---' }}</strong></div>
            <div class="col-md-4"><strong>Giới tính:</strong> {{ $emp->gender ?? '---' }}</div>
            <div class="col-md-4"><strong>Ngày sinh:</strong> {{ optional($emp?->date_of_birth)->format('d/m/Y') ?: 'Chưa cập nhật' }}</div>
            <div class="col-md-4"><strong>Số CCCD/CMND:</strong> {{ $emp->identity_number ?: 'Chưa cập nhật' }}</div>
            <div class="col-md-7"><strong>Email công việc:</strong> {{ $emp->email ?? '---' }}</div>
            <div class="col-md-5"><strong>Số điện thoại:</strong> {{ $emp->phone ?: 'Chưa cập nhật' }}</div>
            <div class="col-12"><strong>Địa chỉ thường trú:</strong> {{ $emp->address ?: 'Theo hồ sơ nhân sự lưu trữ tại ' . $company->hr_department_name }}</div>
        </div>

        <div class="mb-2 fst-italic">Sau khi thỏa thuận tự nguyện, bình đẳng và thiện chí, hai bên thống nhất giao kết văn bản này với các điều khoản cụ thể như sau:</div>

        <!-- Bảng tóm tắt chế độ lương & thời hạn -->
        <table class="erp-a4-table my-3">
            <thead>
                <tr>
                    <th>Hạng mục chính</th>
                    <th>Nội dung áp dụng theo Hợp đồng</th>
                    <th>Căn cứ & Chế độ chi trả</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>1. Vị trí & Phòng ban</strong></td>
                    <td class="fw-semibold">{{ $emp->position_title ?? 'Chuyên viên' }} — {{ $emp->department->name ?? 'Chưa phân phòng' }}</td>
                    <td>Loại: {{ $contract->contract_type }}</td>
                </tr>
                <tr>
                    <td><strong>2. Mức lương cơ bản</strong></td>
                    <td class="fw-bold text-danger">{{ $contract->formatted_salary }} / tháng</td>
                    <td>{{ $company->payday_text }}</td>
                </tr>
                <tr>
                    <td><strong>3. Thời hạn hiệu lực</strong></td>
                    <td class="fw-semibold">
                        {{ optional($contract->start_date)->format('d/m/Y') }} &rarr;
                        {{ $contract->end_date ? $contract->end_date->format('d/m/Y') : 'Không xác định thời hạn' }}
                    </td>
                    <td>OT: 150% – 200% – 300% (Điều 98 BLLĐ)</td>
                </tr>
            </tbody>
        </table>

        <!-- TOÀN BỘ 10 ĐIỀU KHOẢN PHÁP LUẬT LAO ĐỘNG VIỆT NAM -->
        @foreach($legalDoc['clauses'] as $clause)
            <div class="erp-a4-section-title">{{ $clause['title'] }}</div>
            @foreach($clause['lines'] as $line)
                <div class="mb-1">{{ $line }}</div>
            @endforeach
        @endforeach

        @if($contract->notes)
            <div class="erp-a4-section-title">THỎA THUẬN & GHI CHÚ BỔ SUNG RIÊNG</div>
            <div class="mb-2">{{ $contract->notes }}</div>
        @endif

        @if($contract->status === 'terminated')
            <div class="alert alert-danger mt-3 mb-2">
                <div class="fw-bold text-uppercase"><i class="bi bi-exclamation-octagon-fill me-1"></i> QUYẾT ĐỊNH / BIÊN BẢN CHẤM DỨT HỢP ĐỒNG LAO ĐỘNG</div>
                <div><strong>Ngày chấm dứt hiệu lực:</strong> {{ optional($contract->terminated_at)->format('d/m/Y') ?? 'Đã chấm dứt' }}</div>
                <div><strong>Lý do chấm dứt hợp đồng:</strong> {{ $contract->termination_reason ?: 'Chấm dứt hợp đồng theo quy định.' }}</div>
            </div>
        @endif

        <!-- KHU VỰC CHỮ KÝ 2 BÊN (TỐI ƯU CẢ KÝ BÚT BI TRÊN GIẤY A4 LẪN KÝ ĐIỆN TỬ) -->
        <div class="row g-4 mt-4 pt-2 erp-sign-row">
            <!-- BÊN B: NGƯỜI LAO ĐỘNG -->
            <div class="col-6">
                <div class="erp-signature-box {{ ($contract->employee_signature || $isPaperSigned) ? 'signed' : '' }}">
                    <div>
                        <div class="fw-bold text-uppercase">NGƯỜI LAO ĐỘNG (BÊN B)</div>
                        <div class="small fst-italic text-muted">(Ký và ghi rõ họ tên)</div>
                    </div>

                    <div class="my-2 erp-sign-space">
                        @if($contract->employee_signature)
                            <img src="{{ $contract->employee_signature }}" alt="Chữ ký NLĐ" class="erp-signature-img">
                        @elseif($isPaperSigned)
                            <div class="py-3 text-success fw-semibold small erp-no-print">
                                <i class="bi bi-file-earmark-check-fill fs-4 d-block mb-1"></i>
                                Đã ký tươi trên bản giấy<br>
                                ({{ optional($contract->paper_signed_at)->format('d/m/Y') }})
                            </div>
                        @elseif($mode === 'client' && $contract->canEmployeeSign())
                            <div class="py-3 erp-no-print">
                                <button type="button"
                                    class="btn btn-sm btn-primary erp-open-sign-modal"
                                    data-bs-toggle="modal"
                                    data-bs-target="#erpSignModal"
                                    data-role="employee"
                                    data-signer="{{ $emp->full_name ?? 'Người lao động' }}"
                                    data-title="Người lao động Ký điện tử xác nhận (Bên B)">
                                    <i class="bi bi-pen-fill me-1"></i> Ký điện tử ngay (Bên B)
                                </button>
                            </div>
                        @else
                            <!-- Chống ký hộ: Ở trang Admin KHÔNG BAO GIỜ có nút ký thay Bên B! -->
                            <div class="text-muted small py-3 fst-italic erp-no-print">
                                @if($contract->status === 'draft')
                                    Bản nháp — Chờ in giấy ký tươi hoặc gửi Bên B ký online
                                @elseif($contract->status === 'pending_employee')
                                    Đang chờ chính chủ Nhân sự ký trên /portal
                                @elseif($contract->status === 'revision_requested')
                                    Nhân sự đang yêu cầu điều chỉnh trước khi ký
                                @else
                                    Chưa có chữ ký Bên B
                                @endif
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="fw-bold text-dark">{{ $emp->full_name ?? '---' }}</div>
                        @if($contract->employee_signed_at)
                            <div class="badge bg-success-subtle text-success border border-success-subtle mt-1 erp-no-print">
                                <i class="bi bi-patch-check-fill me-1"></i> Đã ký điện tử: {{ $contract->employee_signed_at->format('d/m/Y H:i') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- BÊN A: ĐẠI DIỆN CÔNG TY (CHỈ GIÁM ĐỐC / admin ĐƯỢC KÝ) -->
            <div class="col-6">
                <div class="erp-signature-box {{ ($contract->employer_signature || ($isPaperSigned && $contract->status === 'active')) ? 'signed' : '' }}">
                    <div>
                        <div class="fw-bold text-uppercase">ĐẠI DIỆN BÊN SỬ DỤNG LAO ĐỘNG (BÊN A)</div>
                        <div class="small fst-italic text-muted">(Ký, ghi rõ họ tên và đóng dấu)</div>
                    </div>

                    @if($contract->employer_signature)
                        <div class="erp-red-stamp">
                            <span>{{ mb_strtoupper($company->company_short_name) }}</span>
                            <span style="font-size: 0.72rem; margin: 2px 0;">★ ĐÃ KÝ SỐ ★</span>
                            <span>PHÒNG HCNS</span>
                        </div>
                    @endif

                    <div class="my-2 erp-sign-space">
                        @if($contract->employer_signature)
                            <img src="{{ $contract->employer_signature }}" alt="Chữ ký Bên A" class="erp-signature-img">
                        @elseif($isPaperSigned)
                            <div class="py-3 {{ $contract->status === 'active' ? 'text-danger' : 'text-primary' }} fw-semibold small erp-no-print">
                                <i class="bi bi-award-fill fs-4 d-block mb-1"></i>
                                {{ $contract->status === 'active' ? 'Đã ký tươi & đóng dấu bản giấy' : 'Đã tải Scan — Chờ Giám đốc duyệt hiệu lực' }}
                            </div>
                        @elseif($mode === 'admin' && $isDirector && $contract->canEmployerSign())
                            <div class="py-3 erp-no-print">
                                <button type="button"
                                    class="btn btn-sm btn-primary erp-open-sign-modal"
                                    data-bs-toggle="modal"
                                    data-bs-target="#erpSignModal"
                                    data-role="employer"
                                    data-signer="{{ $employerSigner }}"
                                    data-title="Giám đốc Ký số & Đóng dấu Công ty (Bên A)">
                                    <i class="bi bi-award-fill me-1"></i> Ký số & Đóng dấu Công ty (Bên A)
                                </button>
                            </div>
                        @else
                            <div class="small text-muted fst-italic py-3 erp-no-print">
                                @if($contract->status === 'pending_employer')
                                    {{ $isDirector ? 'Sẵn sàng duyệt' : 'Chờ Giám đốc (admin) ký & đóng dấu Bên A' }}
                                @else
                                    Chờ hoàn tất chữ ký Bên B trước
                                @endif
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="fw-bold text-dark">{{ $employerSigner }}</div>
                        @if($contract->employer_signed_at)
                            <div class="badge bg-danger-subtle text-danger border border-danger-subtle mt-1 erp-no-print">
                                <i class="bi bi-shield-fill-check me-1"></i> Xác thực Bên A: {{ $contract->employer_signed_at->format('d/m/Y H:i') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
