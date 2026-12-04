@extends('layouts.admin')

@section('title', 'Hồ sơ Hợp đồng Hành chính - ' . $vendorContract->contract_code)
@section('breadcrumb_parent', 'Hợp đồng Hành chính & NCC')
@section('breadcrumb_current', 'Hồ sơ: ' . $vendorContract->contract_code)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 erp-no-print">
    <div>
        <h1 class="erp-page-title mb-0">
            Hợp đồng Hành chính: {{ $vendorContract->contract_code }}
            <span class="badge bg-{{ $vendorContract->status_badge }} fs-6 ms-2">{{ $vendorContract->status_label }}</span>
        </h1>
        <small class="text-muted">{{ $vendorContract->category }} — Đối tác: {{ $vendorContract->vendor_name }}</small>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.vendor-contracts.index') }}" class="erp-btn-detail">
            <i class="bi bi-arrow-left me-1"></i> Danh sách
        </a>

        @if($vendorContract->isEditable())
            <a href="{{ route('admin.vendor-contracts.edit', $vendorContract->id) }}" class="erp-btn-action active-action">
                <i class="bi bi-pencil-square"></i> Sửa hồ sơ
            </a>
        @endif

        @if($vendorContract->status === 'draft')
            <form action="{{ route('admin.vendor-contracts.submit', $vendorContract->id) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">
                    <i class="bi bi-send-fill me-1"></i> Trình Giám đốc phê duyệt
                </button>
            </form>
        @endif

        @if(Auth::user()->isAdmin() && in_array($vendorContract->status, ['draft', 'pending_approval'], true))
            <form action="{{ route('admin.vendor-contracts.approve', $vendorContract->id) }}" method="POST"
                  onsubmit="return confirm('Xác nhận PHÊ DUYỆT hiệu lực Hợp đồng Hành chính {{ $vendorContract->contract_code }} ({{ $vendorContract->formatted_value }})?')">
                @csrf
                <button type="submit" class="btn btn-sm btn-success fw-semibold px-3">
                    <i class="bi bi-patch-check-fill me-1"></i> Giám đốc Phê duyệt hiệu lực
                </button>
            </form>
        @endif

        @if(Auth::user()->isAdmin() && $vendorContract->status === 'pending_approval')
            <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#vcRejectModal">
                <i class="bi bi-arrow-return-left me-1"></i> Trả lại bổ sung
            </button>
        @endif

        @if(Auth::user()->isAdmin() && $vendorContract->status === 'active')
            <form action="{{ route('admin.vendor-contracts.terminate', $vendorContract->id) }}" method="POST"
                  onsubmit="return confirm('Xác nhận THANH LÝ / CHẤM DỨT hợp đồng {{ $vendorContract->contract_code }}?')">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-sm btn-danger fw-semibold px-3">
                    <i class="bi bi-file-earmark-x me-1"></i> Thanh lý Hợp đồng
                </button>
            </form>
        @endif

        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark fw-semibold px-3">
            <i class="bi bi-printer-fill me-1"></i> In tóm tắt hồ sơ
        </button>
    </div>
</div>

@if($vendorContract->isExpiringSoon())
    <div class="alert alert-warning border-warning d-flex align-items-center gap-2 mb-3 erp-no-print">
        <i class="bi bi-alarm-fill fs-5"></i>
        <div>
            <strong>Cảnh báo sắp hết hạn:</strong> Hợp đồng này còn <strong>{{ $vendorContract->daysRemaining() }} ngày</strong> (hết hạn ngày {{ $vendorContract->end_date->format('d/m/Y') }}). Phòng Hành chính cần sớm đàm phán gia hạn hoặc tìm nhà cung cấp thay thế!
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <div class="erp-card p-4">
            <div class="border-bottom pb-3 mb-3 d-flex justify-content-between align-items-start">
                <div>
                    <div class="small text-uppercase fw-bold text-primary">{{ $company->company_name }}</div>
                    <h5 class="fw-bold text-dark mb-1">{{ $vendorContract->title }}</h5>
                    <div class="small text-muted">Số hợp đồng: <strong>{{ $vendorContract->contract_code }}</strong> • Phân loại: {{ $vendorContract->category }}</div>
                </div>
                <div class="text-end">
                    <div class="small text-muted">Tổng giá trị hợp đồng</div>
                    <div class="fs-4 fw-bold text-danger">{{ $vendorContract->formatted_value }}</div>
                    <div class="small text-muted">{{ $vendorContract->payment_cycle }}</div>
                </div>
            </div>

            <div class="row g-3 mb-4 small">
                <div class="col-md-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-primary mb-2">BÊN A — ĐƠN VỊ SỬ DỤNG DỊCH VỤ</div>
                        <div><strong>Đơn vị:</strong> {{ $company->company_name }}</div>
                        <div><strong>MST:</strong> {{ $company->tax_code ?: '---' }}</div>
                        <div><strong>Đại diện:</strong> {{ $company->representative_name }}</div>
                        <div><strong>Địa chỉ:</strong> {{ $company->address ?: '---' }}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="fw-bold text-primary mb-2">BÊN B — NHÀ CUNG CẤP / ĐỐI TÁC</div>
                        <div><strong>Đơn vị:</strong> {{ $vendorContract->vendor_name }}</div>
                        <div><strong>MST:</strong> {{ $vendorContract->vendor_tax_code ?: '---' }}</div>
                        <div><strong>Đại diện:</strong> {{ $vendorContract->vendor_representative ?: '---' }}</div>
                        <div><strong>Liên hệ:</strong> {{ $vendorContract->vendor_phone ?: '---' }} • {{ $vendorContract->vendor_email ?: '---' }}</div>
                        <div><strong>Địa chỉ:</strong> {{ $vendorContract->vendor_address ?: '---' }}</div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3 small">
                <div class="col-md-4"><strong>Ngày hiệu lực:</strong> {{ optional($vendorContract->start_date)->format('d/m/Y') }}</div>
                <div class="col-md-4"><strong>Ngày hết hạn:</strong> {{ $vendorContract->end_date ? $vendorContract->end_date->format('d/m/Y') : 'Không thời hạn' }}</div>
                <div class="col-md-4"><strong>Tự động gia hạn:</strong> {{ $vendorContract->auto_renew ? 'Có' : 'Không' }}</div>
                <div class="col-md-6"><strong>Chuyên viên lập hồ sơ:</strong> {{ $vendorContract->creator->name ?? '---' }}</div>
                <div class="col-md-6">
                    <strong>Giám đốc phê duyệt:</strong>
                    {{ $vendorContract->approver->name ?? 'Chưa phê duyệt' }}
                    @if($vendorContract->approved_at) ({{ $vendorContract->approved_at->format('d/m/Y H:i') }}) @endif
                </div>
            </div>

            @if($vendorContract->notes)
                <div class="p-3 rounded-3 bg-light border small mt-3">
                    <div class="fw-bold text-dark mb-1">Ghi chú & Cam kết dịch vụ (SLA):</div>
                    <div style="white-space: pre-line;">{{ $vendorContract->notes }}</div>
                </div>
            @endif

            @if($vendorContract->status === 'terminated')
                <div class="alert alert-danger mt-3 mb-0 small">
                    <div class="fw-bold">ĐÃ THANH LÝ HỢP ĐỒNG ({{ optional($vendorContract->terminated_at)->format('d/m/Y') }})</div>
                    <div>Lý do: {{ $vendorContract->termination_reason }}</div>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-4 erp-no-print">
        <div class="erp-card p-4">
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i>Bản Scan Hợp đồng Đính kèm</h6>
            @if($vendorContract->attachment_path && file_exists(public_path($vendorContract->attachment_path)))
                @php $ext = strtolower(pathinfo($vendorContract->attachment_path, PATHINFO_EXTENSION)); @endphp
                @if(in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true))
                    <a href="{{ asset($vendorContract->attachment_path) }}" target="_blank">
                        <img src="{{ asset($vendorContract->attachment_path) }}" alt="Bản scan hợp đồng" class="img-fluid rounded border mb-3">
                    </a>
                @else
                    <div class="p-4 bg-light border rounded text-center mb-3">
                        <i class="bi bi-file-earmark-pdf text-danger" style="font-size: 2.5rem;"></i>
                        <div class="small fw-semibold mt-2">{{ basename($vendorContract->attachment_path) }}</div>
                    </div>
                @endif
                <a href="{{ asset($vendorContract->attachment_path) }}" target="_blank" class="btn btn-sm btn-primary w-100 fw-semibold">
                    <i class="bi bi-download me-1"></i> Mở / Tải bản Scan chứng từ
                </a>
            @else
                <div class="text-center py-4 text-muted small">
                    <i class="bi bi-cloud-upload fs-3 d-block mb-2 opacity-50"></i>
                    Chưa tải lên file Scan PDF bản hợp đồng đã ký đóng dấu với nhà cung cấp.
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Giám đốc trả lại yêu cầu bổ sung -->
@if(Auth::user()->isAdmin() && $vendorContract->status === 'pending_approval')
<div class="modal fade erp-no-print" id="vcRejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning-subtle">
                <h6 class="modal-title fw-bold text-dark">Trả lại Hồ sơ yêu cầu bổ sung</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.vendor-contracts.reject', $vendorContract->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <label class="form-label small fw-semibold">Ý kiến chỉ đạo của Giám đốc</label>
                    <textarea name="reject_reason" rows="3" class="form-control" placeholder="VD: Đề nghị thương lượng giảm giá thêm 5% hoặc bổ sung bản scan báo giá 3 nhà cung cấp..." required></textarea>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-semibold px-4">Trả lại Bản nháp</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
