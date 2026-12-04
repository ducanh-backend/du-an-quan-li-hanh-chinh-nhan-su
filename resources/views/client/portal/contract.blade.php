@extends('layouts.client')

@section('title', 'Hợp đồng Lao động của tôi - ' . $contract->contract_code)
@section('full_width', true)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 erp-no-print">
    <div>
        <h4 class="fw-bold text-dark mb-0">Hợp đồng Lao động ({{ $contract->contract_code }})</h4>
        <small class="text-muted">Vui lòng kiểm tra kỹ thông tin cá nhân, mức lương và 10 Điều khoản Pháp luật Lao động trước khi ký xác nhận (Bên B)</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('client.portal') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Quay lại Cổng Nhân viên
        </a>
        @if($contract->canEmployeeSign())
            <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-semibold rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#wpRevisionModal">
                <i class="bi bi-exclamation-circle me-1"></i> Báo sai / Yêu cầu điều chỉnh
            </button>
        @endif
        @if($contract->signed_scan_path)
            <a href="{{ asset($contract->signed_scan_path) }}" target="_blank" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Tải bản Scan đã ký tươi
            </a>
        @endif
        <button type="button" onclick="window.print()" class="btn btn-sm btn-primary rounded-pill px-3">
            <i class="bi bi-printer-fill me-1"></i> In bản A4 / PDF
        </button>
    </div>
</div>

<!-- Bản A4 đầy đủ 10 Điều khoản dùng chung 100% giống bản Admin -->
@include('partials.contract_a4', ['mode' => 'client', 'contract' => $contract, 'company' => $company, 'legalDoc' => $legalDoc])

<!-- Modal 1: Bảng vẽ Chữ ký điện tử (Chính chủ Bên B) -->
@if($contract->canEmployeeSign())
<div class="modal fade erp-no-print" id="erpSignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold" id="erpSignModalTitle">Người lao động Ký điện tử Hợp đồng (Bên B)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="erpSignatureForm" action="{{ route('client.portal.contract.sign', $contract->id) }}" method="POST">
                @csrf
                <input type="hidden" name="signature_data" id="erpSignatureDataInput">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Người lao động ký xác nhận (Chính chủ)</label>
                        <input type="text" id="erpSignerNameInput" value="{{ $contract->employee->full_name }}" class="form-control" readonly>
                    </div>
                    <div class="mb-2 d-flex justify-content-between align-items-center">
                        <label class="form-label fw-semibold small mb-0">Ký trực tiếp vào khung bên dưới:</label>
                        <div class="d-flex gap-1">
                            <button type="button" id="erpAutoSignatureBtn" class="btn btn-sm btn-outline-primary py-0 px-2">Tạo chữ ký mẫu</button>
                            <button type="button" id="erpClearSignatureBtn" class="btn btn-sm btn-outline-secondary py-0 px-2">Xóa</button>
                        </div>
                    </div>
                    <div class="erp-sig-canvas-wrap">
                        <canvas id="erpSignatureCanvas" class="erp-sig-canvas"></canvas>
                    </div>
                    <div class="form-text mt-2">
                        Sau khi bạn bấm xác nhận, toàn bộ nội dung hợp đồng sẽ được khóa bất biến và chuyển lên Giám đốc (Bên A) ký số & đóng dấu đỏ.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4">Xác nhận Ký điện tử (Bên B)</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Báo sai thông tin / Yêu cầu HCNS điều chỉnh trước khi ký -->
<div class="modal fade erp-no-print" id="wpRevisionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning-subtle">
                <h6 class="modal-title fw-bold text-dark">
                    <i class="bi bi-chat-left-text-fill text-warning me-1"></i> Báo sai thông tin / Yêu cầu HCNS điều chỉnh
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('client.portal.contract.revision', $contract->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <label class="form-label small fw-semibold">Nhập chi tiết thông tin cần điều chỉnh <span class="text-danger">*</span></label>
                    <textarea name="revision_note" rows="4" class="form-control"
                              placeholder="VD: Nhờ Phòng HCNS kiểm tra lại giúp em số CCCD và mức lương cơ bản thỏa thuận trong offer..." required></textarea>
                    <div class="form-text">Hợp đồng sẽ được trả về trạng thái Yêu cầu sửa để Chuyên viên HCNS cập nhật và gửi lại cho bạn.</div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-semibold px-4">Gửi Yêu cầu điều chỉnh</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
