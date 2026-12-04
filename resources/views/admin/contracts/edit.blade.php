@extends('layouts.admin')

@section('title', 'Chỉnh sửa Bản nháp Hợp đồng - ' . $contract->contract_code)
@section('breadcrumb_parent', 'Hợp đồng Lao động (HR)')
@section('breadcrumb_current', 'Hợp đồng: ' . $contract->contract_code)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="erp-page-title mb-0">
        Hợp đồng {{ $contract->contract_code }}
        <span class="badge bg-{{ $contract->status_badge }} fs-6 ms-2">{{ $contract->status_label }}</span>
    </h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.contracts.show', $contract->id) }}" class="erp-btn-detail">
            <i class="bi bi-file-earmark-text me-1"></i> Xem bản A4
        </a>
        <a href="{{ route('admin.contracts.index') }}" class="erp-btn-detail">
            <i class="bi bi-arrow-left me-1"></i> Danh sách
        </a>
    </div>
</div>

@if(!$contract->isEditable())
    <div class="erp-card p-4">
        <div class="alert alert-info border-info-subtle mb-3">
            <h6 class="fw-bold text-primary mb-1">
                <i class="bi bi-lock-fill me-1"></i> KHÓA BẤT BIẾN 100% — KHÔNG THỂ CHỈNH SỬA HỢP ĐỒNG ĐÃ GỬI / ĐÃ KÝ
            </h6>
            <p class="small text-dark mb-0">
                Hợp đồng <strong>{{ $contract->contract_code }}</strong> hiện ở trạng thái <strong>{{ $contract->status_label }}</strong>.
                Để đảm bảo tính toàn vẹn pháp lý, toàn bộ Mức lương, Thời hạn và 10 Điều khoản đã bị khóa hoàn toàn.
                Nếu có thỏa thuận thay đổi lương hoặc vị trí công tác mới, vui lòng lập <strong>Phụ lục điều chỉnh lương / vị trí</strong> đính kèm hợp đồng này!
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.contracts.show', $contract->id) }}" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-eye me-1"></i> Quay lại xem Bản A4
            </a>
            <a href="{{ route('admin.contracts.create', ['employee_id' => $contract->employee_id]) }}" class="btn btn-outline-primary btn-sm px-3">
                <i class="bi bi-file-earmark-plus me-1"></i> Lập Phụ lục điều chỉnh mới
            </a>
        </div>
    </div>
@else
    @if($contract->status === 'revision_requested' && $contract->revision_note)
        <div class="alert alert-warning border-warning mb-3">
            <div class="fw-bold"><i class="bi bi-chat-left-text-fill me-1"></i>Nhân sự (Bên B) yêu cầu điều chỉnh:</div>
            <div class="mt-1">"{{ $contract->revision_note }}"</div>
        </div>
    @endif

    <div class="erp-card p-4">
        <form action="{{ route('admin.contracts.update', $contract->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Số Hợp đồng <span class="text-danger">*</span></label>
                    <input type="text" name="contract_code" value="{{ old('contract_code', $contract->contract_code) }}" class="form-control @error('contract_code') is-invalid @enderror" required>
                    @error('contract_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-semibold small">Nhân sự (Bên B) <span class="text-danger">*</span></label>
                    <select name="employee_id" class="form-select" required>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ (string) old('employee_id', $contract->employee_id) === (string) $emp->id ? 'selected' : '' }}>
                                [{{ $emp->employee_code }}] {{ $emp->full_name }} — {{ $emp->department->name ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Loại Hợp đồng / Phụ lục <span class="text-danger">*</span></label>
                    <select name="contract_type" class="form-select" required>
                        @foreach(\App\Models\Contract::CONTRACT_TYPES as $type)
                            <option value="{{ $type }}" {{ old('contract_type', $contract->contract_type) === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Hình thức Ký kết <span class="text-danger">*</span></label>
                    <select name="signing_method" class="form-select">
                        @foreach(\App\Models\Contract::SIGNING_METHODS as $mKey => $mLabel)
                            <option value="{{ $mKey }}" {{ old('signing_method', $contract->signing_method ?: 'paper') === $mKey ? 'selected' : '' }}>{{ $mLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mức lương theo HĐ (VNĐ) <span class="text-danger">*</span></label>
                    <input type="number" name="base_salary" value="{{ old('base_salary', (int) $contract->base_salary) }}" min="0" step="100000" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Ngày bắt đầu hiệu lực <span class="text-danger">*</span></label>
                    <input type="date" name="start_date" value="{{ old('start_date', optional($contract->start_date)->format('Y-m-d')) }}" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Ngày hết hạn</label>
                    <input type="date" name="end_date" value="{{ old('end_date', optional($contract->end_date)->format('Y-m-d')) }}" class="form-control">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Gắn Hợp đồng gốc (Nếu là Phụ lục)</label>
                    <select name="parent_contract_id" class="form-select">
                        <option value="">-- Không phải Phụ lục --</option>
                        @foreach($activeBaseContracts as $base)
                            <option value="{{ $base->id }}" {{ old('parent_contract_id', $contract->parent_contract_id) == $base->id ? 'selected' : '' }}>
                                {{ $base->contract_code }} — {{ $base->employee->full_name ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <div class="p-3 rounded-3 bg-light border">
                        <div class="fw-bold small text-primary mb-2">
                            <i class="bi bi-arrow-up-right-circle-fill me-1"></i>Chức danh, Phòng ban & Bổ nhiệm (Tự đồng bộ khi có hiệu lực)
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Chức danh áp dụng mới</label>
                                <input type="text" name="position_title" value="{{ old('position_title', $contract->position_title) }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Phòng ban công tác mới</label>
                                <select name="department_id" class="form-select form-select-sm">
                                    <option value="">-- Giữ nguyên phòng ban hiện tại --</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}" {{ old('department_id', $contract->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Tự nâng quyền tài khoản (RBAC)</label>
                                <select name="promote_to_role" class="form-select form-select-sm">
                                    <option value="">-- Giữ nguyên quyền cũ --</option>
                                    <option value="manager" {{ old('promote_to_role', $contract->promote_to_role) === 'manager' ? 'selected' : '' }}>Trưởng Phòng ban (manager)</option>
                                    <option value="hr_staff" {{ old('promote_to_role', $contract->promote_to_role) === 'hr_staff' ? 'selected' : '' }}>Chuyên viên HCNS (hr_staff)</option>
                                    <option value="employee" {{ old('promote_to_role', $contract->promote_to_role) === 'employee' ? 'selected' : '' }}>Nhân viên (employee)</option>
                                </select>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="assign_as_dept_manager" value="1" id="editAssignMgr" {{ old('assign_as_dept_manager', $contract->assign_as_dept_manager) ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold" for="editAssignMgr">Tự động bổ nhiệm làm Trưởng phòng ban này</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold small">Ghi chú & Thỏa thuận bổ sung riêng</label>
                    <textarea name="notes" rows="2" class="form-control">{{ old('notes', $contract->notes) }}</textarea>
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <h6 class="fw-bold text-primary mb-0">
                        <i class="bi bi-journal-check me-1"></i> Điều khoản Pháp lý của Bản nháp (10 Điều khoản Luật Lao động)
                    </h6>
                    <small class="text-muted">Được phép chỉnh sửa tự do trước khi gửi ký hoặc tải bản Scan ký tươi.</small>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold erp-add-clause-btn" data-target="#erpContractClausesList">
                    <i class="bi bi-plus-circle me-1"></i> Thêm Điều khoản mới
                </button>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Phiên bản Bộ Luật áp dụng</label>
                    <input type="text" name="legal_version" value="{{ old('legal_version', $editableVersion) }}" class="form-control form-control-sm">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Căn cứ Pháp lý</label>
                    <textarea name="legal_basis_snapshot" rows="4" class="form-control form-control-sm font-monospace">{{ old('legal_basis_snapshot', $editableBasis) }}</textarea>
                </div>
            </div>

            <div id="erpContractClausesList" class="d-flex flex-column gap-2 mb-3">
                @foreach($editableClauses as $idx => $cl)
                    <div class="border rounded-3 p-3 bg-light erp-clause-item">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <input type="text" name="clause_titles[]" value="{{ $cl['title'] ?? '' }}" class="form-control form-control-sm fw-bold text-primary" required>
                            <button type="button" class="btn btn-sm btn-outline-danger erp-remove-clause-btn" title="Xóa điều này">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>
                        <textarea name="clause_contents[]" rows="3" class="form-control form-control-sm">{{ $cl['content'] ?? '' }}</textarea>
                    </div>
                @endforeach
            </div>

            <hr class="my-4">
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('admin.contracts.show', $contract->id) }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
                <button type="submit" class="erp-btn-search px-4 py-2">
                    <i class="bi bi-save"></i> Lưu Bản nháp
                </button>
            </div>
        </form>

        @if(isset($templates) && $templates->isNotEmpty())
            <hr class="my-4">
            <form action="{{ route('admin.contracts.sync-template', $contract->id) }}" method="POST"
                  class="d-flex flex-wrap align-items-center gap-2 bg-light p-3 rounded-3 border"
                  onsubmit="return confirm('Nạp đè toàn bộ điều khoản bản nháp này theo Mẫu Luật đã chọn?')">
                @csrf
                <span class="small fw-bold text-dark"><i class="bi bi-arrow-repeat text-primary me-1"></i>Đồng bộ nhanh theo Mẫu Luật mới nhất:</span>
                <select name="document_template_id" class="form-select form-select-sm" style="max-width: 380px;">
                    @foreach($templates as $tpl)
                        <option value="{{ $tpl->id }}" {{ $tpl->is_default ? 'selected' : '' }}>
                            [{{ $tpl->code }}] {{ $tpl->name }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold">
                    <i class="bi bi-cloud-download me-1"></i> Nạp lại Điều khoản Mẫu
                </button>
            </form>
        @endif
    </div>
@endif
@endsection
