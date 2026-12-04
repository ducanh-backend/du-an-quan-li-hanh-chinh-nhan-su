@php
    $clauses = old('clause_titles')
        ? collect(old('clause_titles'))->map(fn ($t, $i) => ['title' => $t, 'content' => old('clause_contents')[$i] ?? ''])->all()
        : $initialClauses;
@endphp

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <label class="form-label fw-semibold small">Mã Mẫu Văn bản <span class="text-danger">*</span></label>
        <input type="text" name="code" value="{{ old('code', $templateData['code'] ?? '') }}"
               class="form-control @error('code') is-invalid @enderror" placeholder="VD: HDLD-VN-2026" required>
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label fw-semibold small">Loại Văn bản <span class="text-danger">*</span></label>
        <select name="type" class="form-select">
            @foreach(\App\Models\DocumentTemplate::TYPES as $key => $label)
                <option value="{{ $key }}" {{ old('type', $templateData['type'] ?? 'contract') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-5">
        <label class="form-label fw-semibold small">Phiên bản Luật áp dụng (VD theo năm)</label>
        <input type="text" name="legal_version" value="{{ old('legal_version', $templateData['legal_version'] ?? '') }}"
               class="form-control" placeholder="VD: BLLĐ 45/2019/QH14 • Luật BHXH 41/2024/QH15">
    </div>

    <div class="col-md-7">
        <label class="form-label fw-semibold small">Tên Mẫu Văn bản <span class="text-danger">*</span></label>
        <input type="text" name="name" value="{{ old('name', $templateData['name'] ?? '') }}"
               class="form-control @error('name') is-invalid @enderror" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-5">
        <label class="form-label fw-semibold small">Dòng phụ đề dưới tiêu đề A4</label>
        <input type="text" name="subtitle" value="{{ old('subtitle', $templateData['subtitle'] ?? '') }}" class="form-control">
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold small">Căn cứ Pháp lý (Mỗi dòng là một căn cứ Luật / Nghị định / Thông tư)</label>
        <textarea name="legal_basis" rows="5" class="form-control font-monospace small">{{ old('legal_basis', $templateData['legal_basis'] ?? '') }}</textarea>
    </div>

    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_default" value="1" id="tplDefault"
                   {{ old('is_default', $templateData['is_default'] ?? false) ? 'checked' : '' }}>
            <label class="form-check-label small fw-semibold" for="tplDefault">Đặt làm Mẫu Mặc định cho các văn bản tạo mới</label>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="tplActive"
                   {{ old('is_active', $templateData['is_active'] ?? true) ? 'checked' : '' }}>
            <label class="form-check-label small fw-semibold" for="tplActive">Đang mở áp dụng</label>
        </div>
    </div>
</div>

<!-- Bảng tra cứu Biến trộn tự động (Click để copy nhanh) -->
<div class="alert alert-light border mb-4">
    <div class="fw-bold small text-primary mb-2">
        <i class="bi bi-braces me-1"></i> Biến trộn dữ liệu động (Bấm vào thẻ để copy và dán vào bất kỳ Điều khoản nào):
    </div>
    <div class="d-flex flex-wrap gap-1">
        @foreach(\App\Models\DocumentTemplate::PLACEHOLDERS as $token => $desc)
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 erp-copy-token"
                    data-token="{{ $token }}" title="{{ $desc }}">
                <code>{{ $token }}</code>
            </button>
        @endforeach
    </div>
</div>

<!-- Trình biên tập Danh sách Điều khoản Động -->
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="fw-bold text-dark mb-0">
        <i class="bi bi-list-ol text-primary me-1"></i> Danh sách Điều khoản Pháp lý (Có thể sửa từng chữ, thêm hoặc xóa Điều)
    </h6>
    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold erp-add-clause-btn" data-target="#erpClausesList">
        <i class="bi bi-plus-circle me-1"></i> Thêm Điều khoản mới
    </button>
</div>

<div id="erpClausesList" class="d-flex flex-column gap-3">
    @foreach($clauses as $idx => $clause)
        <div class="border rounded-3 p-3 bg-light erp-clause-item">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                <input type="text" name="clause_titles[]" value="{{ $clause['title'] ?? '' }}"
                       class="form-control form-control-sm fw-bold text-primary"
                       placeholder="VD: ĐIỀU {{ $idx + 1 }}: TIÊU ĐỀ ĐIỀU KHOẢN..." required>
                <button type="button" class="btn btn-sm btn-outline-danger erp-remove-clause-btn" title="Xóa điều khoản này">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>
            <textarea name="clause_contents[]" rows="4" class="form-control form-control-sm"
                      placeholder="Nhập nội dung chi tiết điều khoản (mỗi khoản xuống 1 dòng)...">{{ $clause['content'] ?? '' }}</textarea>
        </div>
    @endforeach
</div>
