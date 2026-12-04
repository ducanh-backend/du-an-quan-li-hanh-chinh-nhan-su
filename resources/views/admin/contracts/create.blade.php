@extends('layouts.admin')

@section('title', 'Soạn Hợp đồng Lao động / Phụ lục mới')
@section('breadcrumb_parent', 'Hợp đồng Lao động (HR)')
@section('breadcrumb_current', 'Soạn hợp đồng mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="erp-page-title mb-0">Soạn Hợp đồng Lao động / Phụ lục Điều chỉnh mới</h1>
        <small class="text-muted">Hợp đồng khởi tạo ở trạng thái <strong>Bản nháp</strong> — chỉ chuyển Đang hiệu lực sau khi hoàn tất ký giấy (có bản Scan) hoặc ký điện tử 2 bên</small>
    </div>
    <a href="{{ route('admin.contracts.index') }}" class="erp-btn-detail">
        <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    @if(!empty($prefill['banner']))
        <div class="alert alert-success border-success-subtle small mb-3">
            <i class="bi bi-magic me-1"></i> {{ $prefill['banner'] }}
        </div>
    @endif

    <form action="{{ route('admin.contracts.store') }}" method="POST">
        @csrf
        @if(!empty($prefill['hr_proposal_id']))
            <input type="hidden" name="hr_proposal_id" value="{{ $prefill['hr_proposal_id'] }}">
        @endif

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold small">Số Hợp đồng / Số Phụ lục <span class="text-danger">*</span></label>
                <input type="text" name="contract_code" value="{{ old('contract_code', $suggestedCode) }}" class="form-control @error('contract_code') is-invalid @enderror" required>
                @error('contract_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-8">
                <label class="form-label fw-semibold small">Nhân sự (Bên B) <span class="text-danger">*</span></label>
                <select name="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                    <option value="">-- Chọn Nhân sự --</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ (string) old('employee_id', $prefill['employee_id'] ?? $selectedEmployeeId) === (string) $emp->id ? 'selected' : '' }}>
                            [{{ $emp->employee_code }}] {{ $emp->full_name }} — {{ $emp->department->name ?? 'Chưa phân phòng' }}
                        </option>
                    @endforeach
                </select>
                @error('employee_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Loại Hợp đồng / Phụ lục <span class="text-danger">*</span></label>
                <select name="contract_type" class="form-select @error('contract_type') is-invalid @enderror" required>
                    @foreach(\App\Models\Contract::CONTRACT_TYPES as $type)
                        <option value="{{ $type }}" {{ old('contract_type', $prefill['contract_type'] ?? 'Hợp đồng 1 năm') === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Hình thức Ký kết <span class="text-danger">*</span></label>
                <select name="signing_method" class="form-select">
                    @foreach(\App\Models\Contract::SIGNING_METHODS as $mKey => $mLabel)
                        <option value="{{ $mKey }}" {{ old('signing_method', 'paper') === $mKey ? 'selected' : '' }}>{{ $mLabel }}</option>
                    @endforeach
                </select>
                <div class="form-text">Hỗ trợ song song cả In giấy ký tươi + Scan PDF lẫn Ký điện tử Online.</div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Mức lương theo HĐ (VNĐ) <span class="text-danger">*</span></label>
                <input type="number" name="base_salary" value="{{ old('base_salary', $prefill['base_salary'] ?? 12000000) }}" min="0" step="100000" class="form-control @error('base_salary') is-invalid @enderror" required>
                @error('base_salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Ngày bắt đầu hiệu lực <span class="text-danger">*</span></label>
                <input type="date" name="start_date" value="{{ old('start_date', $prefill['start_date'] ?? date('Y-m-d')) }}" class="form-control @error('start_date') is-invalid @enderror" required>
                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Ngày hết hạn (Bỏ trống nếu Vô thời hạn)</label>
                <input type="date" name="end_date" value="{{ old('end_date') }}" class="form-control @error('end_date') is-invalid @enderror">
                @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold small">Gắn với Hợp đồng gốc (Nếu lập Phụ lục)</label>
                <select name="parent_contract_id" class="form-select">
                    <option value="">-- Không phải Phụ lục (HĐ chính) --</option>
                    @foreach($activeBaseContracts as $base)
                        <option value="{{ $base->id }}" {{ old('parent_contract_id', $prefill['parent_contract_id'] ?? null) == $base->id ? 'selected' : '' }}>
                            {{ $base->contract_code }} — {{ $base->employee->full_name ?? '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- KHỐI BỔ NHIỆM CHỨC VỤ, PHÒNG BAN & NÂNG QUYỀN RBAC TỰ ĐỘNG -->
            <div class="col-12">
                <div class="p-3 rounded-3 bg-light border">
                    <div class="fw-bold small text-primary mb-2">
                        <i class="bi bi-arrow-up-right-circle-fill me-1"></i>Chức danh, Phòng ban & Bổ nhiệm (Tự động đồng bộ khi HĐ/Phụ lục có hiệu lực)
                    </div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Chức danh áp dụng mới</label>
                            <input type="text" name="position_title" value="{{ old('position_title', $prefill['position_title'] ?? '') }}" class="form-control form-control-sm" placeholder="VD: Trưởng phòng Kinh doanh">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Phòng ban công tác mới</label>
                            <select name="department_id" class="form-select form-select-sm">
                                <option value="">-- Giữ nguyên phòng ban hiện tại --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ old('department_id', $prefill['department_id'] ?? null) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tự động nâng quyền tài khoản (RBAC)</label>
                            <select name="promote_to_role" class="form-select form-select-sm">
                                <option value="">-- Giữ nguyên quyền cũ --</option>
                                <option value="manager" {{ old('promote_to_role', $prefill['promote_to_role'] ?? '') === 'manager' ? 'selected' : '' }}>Trưởng Phòng ban (manager)</option>
                                <option value="hr_staff" {{ old('promote_to_role', $prefill['promote_to_role'] ?? '') === 'hr_staff' ? 'selected' : '' }}>Chuyên viên HCNS (hr_staff)</option>
                                <option value="employee" {{ old('promote_to_role', $prefill['promote_to_role'] ?? '') === 'employee' ? 'selected' : '' }}>Nhân viên (employee)</option>
                            </select>
                        </div>
                        <div class="col-12 mt-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="assign_as_dept_manager" value="1" id="cAssignMgr" {{ old('assign_as_dept_manager', $prefill['assign_as_dept_manager'] ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="cAssignMgr">
                                    Tự động cập nhật tên nhân sự này làm <strong>Trưởng phòng ban</strong> trong bảng Phòng ban
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if(isset($templates) && $templates->isNotEmpty())
                <div class="col-12">
                    <label class="form-label fw-semibold small">Mẫu Hợp đồng & Bộ Luật Lao động áp dụng</label>
                    <select name="document_template_id" class="form-select">
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}" {{ old('document_template_id') == $tpl->id || (!old('document_template_id') && $tpl->is_default) ? 'selected' : '' }}>
                                [{{ $tpl->code }}] {{ $tpl->name }} — ({{ $tpl->legal_version ?: 'Mặc định' }}) {{ $tpl->is_default ? '★ Mặc định' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Hệ thống tự chụp Snapshot 10 Điều khoản Luật Lao động vào bản hợp đồng này.</div>
                </div>
            @endif

            <div class="col-12">
                <label class="form-label fw-semibold small">Ghi chú & Thỏa thuận bổ sung riêng</label>
                <textarea name="notes" rows="3" class="form-control" placeholder="VD: Phụ cấp ăn trưa, điều chỉnh lương lên bậc Senior, thưởng KPI...">{{ old('notes', $prefill['notes'] ?? '') }}</textarea>
            </div>
        </div>

        <hr class="my-4">

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.contracts.index') }}" class="erp-btn-detail px-3 py-2">Hủy bỏ</a>
            <button type="submit" class="erp-btn-search px-4 py-2">
                <i class="bi bi-save2"></i> Lưu Bản nháp & Mở bản A4
            </button>
        </div>
    </form>
</div>
@endsection
