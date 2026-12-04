@extends('layouts.admin')

@section('title', 'Hợp đồng Lao động - ' . $contract->contract_code)
@section('breadcrumb_parent', 'Hợp đồng Lao động (HR)')
@section('breadcrumb_current', 'Hồ sơ: ' . $contract->contract_code)

@section('content')
<!-- Thanh công cụ nghiệp vụ Song song (Ký bản giấy A4 + Upload Scan PDF & Ký điện tử Online) -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 erp-no-print">
    <div>
        <h1 class="erp-page-title mb-0">
            Hợp đồng Lao động ({{ $contract->contract_code }})
        </h1>
        <small class="text-muted">
            Hỗ trợ song song: <strong>In bản giấy A4 ký tươi + Upload Scan PDF</strong> hoặc <strong>Gửi ký điện tử Online</strong> (Chống ký hộ Bên B)
        </small>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.contracts.index') }}" class="erp-btn-detail">
            <i class="bi bi-arrow-left me-1"></i> Danh sách
        </a>

        @if($contract->isEditable())
            <a href="{{ route('admin.contracts.edit', $contract->id) }}" class="erp-btn-action active-action">
                <i class="bi bi-pencil-square"></i> Sửa Bản nháp
            </a>
        @endif

        <!-- Nút In bản giấy A4 chuẩn để 2 bên ký tươi -->
        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark fw-semibold px-3">
            <i class="bi bi-printer-fill me-1"></i> In bản giấy A4 để ký tươi
        </button>

        <!-- LUỒNG 1 (KÝ BẢN GIẤY): Upload bản Scan PDF/Ảnh đã ký tươi + dấu đỏ -->
        @if($contract->canUploadPaperScan())
            <button type="button" class="btn btn-sm btn-success fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#erpPaperSignModal">
                <i class="bi bi-file-earmark-arrow-up-fill me-1"></i> Xác nhận Đã ký bản giấy (Scan PDF)
            </button>
        @endif

        <!-- GIÁM ĐỐC DUYỆT BẢN SCAN GIẤY DO CHUYÊN VIÊN HCNS TẢI LÊN -->
        @if(Auth::user()->isAdmin() && $contract->canApprovePaperScan())
            <form action="{{ route('admin.contracts.approve-paper', $contract->id) }}" method="POST"
                  onsubmit="return confirm('Bạn đã đối chiếu bản Scan ký tươi & xác nhận kích hoạt hiệu lực chính thức cho hợp đồng này?')">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">
                    <i class="bi bi-patch-check-fill me-1"></i> Giám đốc Duyệt Hiệu lực Bản giấy
                </button>
            </form>
        @endif

        <!-- LUỒNG 2 (KÝ ĐIỆN TỬ): Gửi sang /portal cho Nhân sự tự ký Bên B (+ Gửi Email) -->
        @if($contract->canSendForSignature())
            <form action="{{ route('admin.contracts.send', $contract->id) }}" method="POST"
                  onsubmit="return confirm('Gửi hợp đồng {{ $contract->contract_code }} sang Cổng Nhân viên (/portal) và gửi Email mời nhân sự kiểm tra, ký điện tử (Bên B)?')">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">
                    <i class="bi bi-send-check-fill me-1"></i> Gửi Nhân sự ký Online (+Email)
                </button>
            </form>
        @endif

        <!-- NÚT THAO TÁC NHANH CHUYỂN CHÍNH / LẬP PHỤ LỤC BỔ NHIỆM -->
        @if($contract->status === 'active')
            @if(str_contains(mb_strtolower($contract->contract_type), 'thử việc'))
                <a href="{{ route('admin.contracts.create', ['convert_from' => $contract->id]) }}" class="btn btn-sm btn-success fw-semibold px-3">
                    <i class="bi bi-arrow-up-circle-fill me-1"></i> Chuyển Chính thức (Lập HĐ mới)
                </a>
            @elseif(!str_contains(mb_strtolower($contract->contract_type), 'phụ lục'))
                <a href="{{ route('admin.contracts.create', ['addendum_for' => $contract->id]) }}" class="btn btn-sm btn-outline-primary fw-semibold px-3">
                    <i class="bi bi-file-earmark-plus me-1"></i> Lập Phụ lục Lương / Bổ nhiệm
                </a>
            @endif
        @endif

        @if($contract->proposal)
            <a href="{{ route('admin.hr-proposals.show', $contract->proposal->id) }}" class="erp-btn-detail text-primary">
                <i class="bi bi-link-45deg me-1"></i>Tờ trình {{ $contract->proposal->proposal_code }}
            </a>
        @endif

        <!-- CHẤM DỨT HỢP ĐỒNG (CHỈ GIÁM ĐỐC admin) -->
        @if(Auth::user()->isAdmin() && $contract->status === 'active')
            <form action="{{ route('admin.contracts.terminate', $contract->id) }}" method="POST"
                  onsubmit="return confirm('Xác nhận CHẤM DỨT hợp đồng {{ $contract->contract_code }}? Nhân sự sẽ chuyển sang Đã nghỉ việc, bị khóa tài khoản và kiểm tra thu hồi tài sản!')">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm btn-danger fw-semibold px-3">
                    <i class="bi bi-file-earmark-x me-1"></i> Chấm dứt HĐ
                </button>
            </form>
        @endif
    </div>
</div>

<!-- Bản A4 Chuẩn Pháp luật Lao động Việt Nam 10 Điều khoản dùng chung -->
@include('partials.contract_a4', ['mode' => 'admin', 'contract' => $contract, 'company' => $company, 'legalDoc' => $legalDoc])

<!-- MODAL 1: XÁC NHẬN ĐÃ KÝ BẢN GIẤY (BẮT BUỘC UPLOAD SCAN PDF/ẢNH CHỨNG TỪ) -->
@if($contract->canUploadPaperScan())
<div class="modal fade erp-no-print" id="erpPaperSignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-file-earmark-check-fill me-1"></i> Xác nhận Đã ký Bản giấy & Lưu Chứng từ Scan
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.contracts.confirm-paper-signed', $contract->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-light border small mb-3">
                        Sau khi hai bên đã ký tươi bút bi và đóng dấu đỏ trên bản giấy A4, vui lòng tải lên <strong>file Scan PDF hoặc Ảnh chụp bản hợp đồng đã ký</strong> để lưu trữ số hóa làm bằng chứng pháp lý.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Ngày ký tươi trên bản giấy <span class="text-danger">*</span></label>
                        <input type="date" name="paper_signed_at" value="{{ old('paper_signed_at', date('Y-m-d')) }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Người đại diện Công ty (Bên A) đã ký</label>
                        <input type="text" name="employer_signer_name" value="{{ old('employer_signer_name', $company->representative_name) }}" class="form-control">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-semibold small">File Scan PDF / Ảnh chụp Hợp đồng đã ký tươi <span class="text-danger">*</span></label>
                        <input type="file" name="signed_scan_file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control" required>
                        <div class="form-text">Định dạng PDF, JPG, PNG, WEBP — tối đa 15MB.</div>
                    </div>

                    @if(!Auth::user()->isAdmin())
                        <div class="small text-primary mt-2">
                            <i class="bi bi-info-circle me-1"></i> Vì bạn là <strong>Chuyên viên HCNS</strong>, sau khi tải bản Scan lên, hợp đồng sẽ chuyển sang <strong>Chờ Giám đốc đối chiếu & kích hoạt hiệu lực</strong>.
                        </div>
                    @endif
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-sm btn-success fw-semibold px-4">
                        <i class="bi bi-cloud-upload-fill me-1"></i>
                        {{ Auth::user()->isAdmin() ? 'Lưu Scan & Kích hoạt Hiệu lực ngay' : 'Lưu Scan & Trình Giám đốc duyệt' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- MODAL 2: BẢNG VẼ CHỮ KÝ SỐ BÊN A (CHỈ GIÁM ĐỐC / admin) -->
@if(Auth::user()->isAdmin() && $contract->canEmployerSign())
<div class="modal fade erp-no-print" id="erpSignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold" id="erpSignModalTitle">
                    <i class="bi bi-award-fill me-1"></i> Giám đốc Ký số & Đóng dấu Công ty (Bên A)
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="erpSignatureForm" action="{{ route('admin.contracts.sign', $contract->id) }}" method="POST">
                @csrf
                <input type="hidden" name="signature_data" id="erpSignatureDataInput">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Họ tên Người đại diện Bên A ký xác thực</label>
                        <input type="text" name="signer_name" id="erpSignerNameInput" value="{{ $company->representative_name }}" class="form-control" required>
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
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="erp-btn-detail px-3 py-2" data-bs-dismiss="modal">Hủy bỏ</button>
                    <button type="submit" class="erp-btn-search px-4 py-2">
                        <i class="bi bi-patch-check-fill"></i> Ký số, Đóng dấu & Kích hoạt HĐ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
