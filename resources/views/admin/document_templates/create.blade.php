@extends('layouts.admin')

@section('title', 'Tạo Mẫu Văn bản & Luật mới')
@section('breadcrumb_parent', 'Mẫu Văn bản & Luật')
@section('breadcrumb_current', 'Tạo mẫu mới')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="erp-page-title mb-0">Tạo Mẫu Văn bản Pháp lý mới</h1>
    <a href="{{ route('admin.document-templates.index') }}" class="erp-btn-action">
        <i class="bi bi-arrow-left"></i> Quay lại danh sách
    </a>
</div>

<div class="erp-card p-4">
    <form action="{{ route('admin.document-templates.store') }}" method="POST">
        @csrf
        @include('admin.document_templates._form', [
            'templateData' => array_merge($defaultData, ['code' => $suggestedCode, 'is_default' => false]),
            'initialClauses' => $defaultData['clauses'],
        ])

        <hr class="my-4">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('admin.document-templates.index') }}" class="btn btn-light px-4">Hủy bỏ</a>
            <button type="submit" class="btn btn-primary fw-semibold px-4">
                <i class="bi bi-save2 me-1"></i> Lưu Mẫu Văn bản
            </button>
        </div>
    </form>
</div>
@endsection
