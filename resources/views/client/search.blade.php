@extends('layouts.client')

@section('title', 'Tìm kiếm Hoạt động Công ty')

@section('content')
<div class="wp-card">
    <h5 class="fw-bold text-dark mb-3">
        <i class="bi bi-search text-primary me-2"></i>Tìm kiếm Hoạt động & Thông báo Công ty
    </h5>
    <form action="{{ route('client.search') }}" method="GET" class="d-flex gap-2">
        <input type="text" name="q" value="{{ $keyword }}" class="form-control" placeholder="Nhập từ khóa trong tiêu đề, tóm tắt hoặc nội dung...">
        <button type="submit" class="btn btn-primary px-4 fw-semibold">Tìm kiếm</button>
    </form>
    @if($keyword !== '')
        <div class="small text-muted mt-3">
            Từ khóa: <strong class="text-dark">"{{ $keyword }}"</strong> — Tìm thấy <strong class="text-primary">{{ $activities->total() }}</strong> kết quả.
        </div>
    @endif
</div>

@if($keyword === '')
    <div class="wp-card text-center py-5 text-muted">
        <i class="bi bi-search fs-1 d-block mb-2 opacity-50"></i>
        Vui lòng nhập từ khóa vào ô tìm kiếm phía trên.
    </div>
@elseif($activities->count() > 0)
    @foreach($activities as $item)
        @php
            $catLabel = \App\Models\Announcement::CATEGORIES[$item->category] ?? 'Thông báo';
            $catBadge = \App\Models\Announcement::CATEGORY_BADGES[$item->category] ?? 'primary';
        @endphp
        <div class="wp-feed-card">
            <div class="wp-feed-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-{{ $catBadge }} rounded-pill">{{ $catLabel }}</span>
                    <small class="text-muted">{{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y') }} • {{ $item->views }} lượt xem</small>
                </div>
                <h6 class="fw-bold mb-2">
                    <a href="{{ route('client.announcement.show', $item->slug) }}" class="text-dark text-decoration-none">{{ $item->title }}</a>
                </h6>
                <p class="small text-secondary mb-2">{{ $item->summary ?: \Illuminate\Support\Str::limit(strip_tags($item->content), 160) }}</p>
                <a href="{{ route('client.announcement.show', $item->slug) }}" class="small fw-semibold text-primary text-decoration-none">Xem chi tiết &rarr;</a>
            </div>
        </div>
    @endforeach

    <div class="mt-3 d-flex justify-content-center">
        {{ $activities->links() }}
    </div>
@else
    <div class="wp-card text-center py-5 text-muted">
        <i class="bi bi-emoji-frown fs-1 d-block mb-2 text-warning"></i>
        <h6 class="fw-bold text-dark">Không tìm thấy kết quả trùng khớp!</h6>
        <p class="small mb-3">Không có hoạt động hoặc thông báo nào chứa từ khóa <strong>"{{ $keyword }}"</strong>.</p>
        <a href="{{ route('client.home') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">Quay về Trang chủ</a>
    </div>
@endif
@endsection
