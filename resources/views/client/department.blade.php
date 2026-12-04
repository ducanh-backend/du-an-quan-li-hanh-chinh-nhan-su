@extends('layouts.client')

@section('title', 'Phòng ban: ' . $department->name)

@section('content')
<div class="bg-white rounded-3 border p-4 mb-4">
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('client.home') }}" class="text-decoration-none">Trang chủ</a></li>
            <li class="breadcrumb-item active">{{ $department->name }}</li>
        </ol>
    </nav>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <span class="badge bg-primary me-2">{{ $department->code }}</span>{{ $department->name }}
            </h4>
            @if($department->description)
                <p class="text-muted small mb-1">{{ $department->description }}</p>
            @endif
            <div class="small text-secondary">
                @if($department->manager_name)
                    <i class="bi bi-person-badge text-primary me-1"></i>Trưởng phòng: <strong>{{ $department->manager_name }}</strong>
                @endif
                @if($department->phone)
                    <span class="ms-3"><i class="bi bi-telephone text-primary me-1"></i>SĐT: {{ $department->phone }}</span>
                @endif
            </div>
        </div>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
            {{ $employees->total() }} nhân sự trực thuộc
        </span>
    </div>
</div>

<!-- Danh sách Nhân sự thuộc Phòng ban (Y1.2) -->
@if($employees->count() > 0)
    <div class="row g-3">
        @foreach($employees as $emp)
            <div class="col-md-6">
                <div class="client-emp-card p-3">
                    <div class="d-flex align-items-center gap-3">
                        @if($emp->avatar && file_exists(public_path($emp->avatar)))
                            <img src="{{ asset($emp->avatar) }}" alt="{{ $emp->full_name }}" class="client-emp-avatar">
                        @else
                            <div class="client-emp-avatar bg-primary-subtle text-primary fw-bold fs-4 d-flex align-items-center justify-content-center">
                                {{ mb_strtoupper(mb_substr($emp->full_name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="flex-grow-1 overflow-hidden">
                            <a href="{{ route('client.employee.show', $emp->slug) }}" class="fw-bold text-dark text-decoration-none d-block text-truncate">
                                {{ $emp->full_name }}
                            </a>
                            <div class="small text-primary fw-medium">{{ $emp->position_title }}</div>
                            <div class="small text-muted">Mã NV: {{ $emp->employee_code }}</div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top small text-muted">
                        <span><i class="bi bi-calendar3 me-1"></i>Vào làm: {{ \Carbon\Carbon::parse($emp->hire_date)->format('d/m/Y') }}</span>
                        <span><i class="bi bi-eye me-1"></i>{{ $emp->views }} lượt xem</span>
                        <a href="{{ route('client.employee.show', $emp->slug) }}" class="fw-semibold text-decoration-none">Xem chi tiết &rarr;</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $employees->links() }}
    </div>
@else
    <div class="bg-white rounded-3 border p-5 text-center text-muted">
        <i class="bi bi-people fs-1 d-block mb-2 text-secondary"></i>
        Hiện chưa có nhân sự nào thuộc phòng ban <strong>{{ $department->name }}</strong>.
    </div>
@endif
@endsection
