@extends('layouts.client')

@section('title', $announcement->title)

@section('content')
@php
    $catLabel = \App\Models\Announcement::CATEGORIES[$announcement->category] ?? 'Thông báo chung';
    $catBadge = \App\Models\Announcement::CATEGORY_BADGES[$announcement->category] ?? 'primary';
@endphp

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('client.home') }}" class="text-decoration-none">Trang chủ</a></li>
        <li class="breadcrumb-item"><a href="{{ route('client.home', ['chuyen-muc' => $announcement->category]) }}" class="text-decoration-none">{{ $catLabel }}</a></li>
        <li class="breadcrumb-item active">Chi tiết hoạt động</li>
    </ol>
</nav>

<div class="wp-feed-card">
    @if($announcement->thumbnail && file_exists(public_path($announcement->thumbnail)))
        <img src="{{ asset($announcement->thumbnail) }}" alt="{{ $announcement->title }}" class="w-100" style="max-height: 360px; object-fit: cover;">
    @endif

    <div class="wp-feed-body">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="badge bg-{{ $catBadge }} rounded-pill px-3">{{ $catLabel }}</span>
            <span class="small text-muted"><i class="bi bi-calendar3 me-1"></i>{{ \Carbon\Carbon::parse($announcement->created_at)->format('d/m/Y H:i') }}</span>
            <span class="small text-muted"><i class="bi bi-eye me-1"></i>{{ $announcement->views }} lượt xem</span>
            <span class="small text-muted"><i class="bi bi-person-badge me-1"></i>Đăng bởi: {{ $announcement->author_name ?: 'Phòng Hành chính - Nhân sự' }}</span>
        </div>

        <h3 class="fw-bold text-dark mb-3">{{ $announcement->title }}</h3>

        @if($announcement->summary)
            <div class="p-3 rounded-3 bg-light border-start border-primary border-4 fw-medium text-secondary mb-3">
                {{ $announcement->summary }}
            </div>
        @endif

        <div class="text-dark" style="line-height: 1.8; white-space: pre-line;">
            {{ $announcement->content }}
        </div>
    </div>
</div>

<!-- KHU VỰC BÌNH LUẬN & TƯƠNG TÁC NỘI BỘ (CHỈ KHI ĐÃ ĐĂNG NHẬP) -->
<div class="wp-card">
    <h6 class="fw-bold text-dark mb-3">
        <i class="bi bi-chat-dots-fill text-primary me-2"></i>Thảo luận & Bình luận nội bộ ({{ $comments->count() }})
    </h6>

    @auth
        <form action="{{ route('client.announcement.comment', $announcement->slug) }}" method="POST" class="mb-4">
            @csrf
            <textarea name="content" rows="3" class="form-control mb-2 @error('content') is-invalid @enderror" placeholder="Viết ý kiến trao đổi hoặc phản hồi của bạn về hoạt động này..." required>{{ old('content') }}</textarea>
            @error('content')
                <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
            @enderror
            <div class="text-end">
                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-4 rounded-pill">
                    <i class="bi bi-send-fill me-1"></i> Gửi bình luận
                </button>
            </div>
        </form>
    @else
        <div class="alert alert-light border d-flex justify-content-between align-items-center mb-4">
            <span class="small text-muted"><i class="bi bi-lock-fill text-primary me-1"></i> Vui lòng <strong>đăng nhập</strong> để tham gia bình luận dưới bài hoạt động này.</span>
            <a href="{{ route('login') }}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">Đăng nhập</a>
        </div>
    @endauth

    @forelse($comments as $cmt)
        <div class="d-flex gap-3 py-3 border-top">
            <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                {{ mb_strtoupper(mb_substr($cmt->user_name, 0, 1)) }}
            </div>
            <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <div>
                        <strong class="small text-dark">{{ $cmt->user_name }}</strong>
                        @if($cmt->user_role === 'admin')
                            <span class="badge bg-primary-subtle text-primary ms-1" style="font-size: 0.68rem;">Phòng Hành chính</span>
                        @endif
                    </div>
                    <small class="text-muted">{{ \Carbon\Carbon::parse($cmt->created_at)->format('d/m/Y H:i') }}</small>
                </div>
                <div class="small text-secondary">{{ $cmt->content }}</div>
            </div>
        </div>
    @empty
        <div class="text-center text-muted small py-3 border-top">
            Chưa có bình luận nào. Hãy là người đầu tiên thảo luận!
        </div>
    @endforelse
</div>

@if($relatedActivities->isNotEmpty())
    <div class="mt-4">
        <h6 class="wp-section-title"><i class="bi bi-collection text-primary"></i> Hoạt động cùng chuyên mục</h6>
        <div class="row g-3">
            @foreach($relatedActivities as $rel)
                <div class="col-md-4">
                    <a href="{{ route('client.announcement.show', $rel->slug) }}" class="wp-card d-block text-decoration-none h-100 mb-0">
                        <div class="fw-bold text-dark small mb-2">{{ $rel->title }}</div>
                        <div class="small text-muted">{{ \Carbon\Carbon::parse($rel->created_at)->format('d/m/Y') }} • {{ $rel->views }} lượt xem</div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection
