@extends('layouts.admin')

@section('title', 'Biên tập Mẫu Văn bản - ' . $documentTemplate->code)
@section('breadcrumb_parent', 'Mẫu Văn bản & Luật')
@section('breadcrumb_current', 'Biên tập: ' . $documentTemplate->code)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="erp-page-title mb-0">Biên tập Mẫu Pháp lý: {{ $documentTemplate->code }}</h1>
        <small class="text-muted">Thay đổi mẫu chỉ áp dụng cho các văn bản khởi tạo mới hoặc đồng bộ lại — không làm thay đổi văn bản đã ký số!</small>
    </div>
    <a href="{{ route('admin.document-templates.index') }}" class="erp-btn-action">
        <i class="bi bi-arrow-left"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.document-templates.update', $documentTemplate->id) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.document_templates._form', [
            'templateData' => $documentTemplate->toArray(),
            'initialClauses' => is_array($documentTemplate->clauses) ? $documentTemplate->clauses : [],
        ])

        <hr class="my-4">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.document-templates.index') }}" class="btn btn-light px-4">Hủy bỏ</a>
            <button type="submit" class="btn btn-primary fw-semibold px-4">
                <i class="bi bi-check2-circle me-1"></i> Lưu Thay đổi Bộ Luật
            </button>
        </div>
    </form>
</div>
@endsection
