@extends('layouts.admin')

@section('title', 'Quản lý Tài khoản Nội bộ')
@section('breadcrumb_parent', 'Quản lý Tài khoản')
@section('breadcrumb_current', 'Danh sách tài khoản đăng nhập')

@section('content')
<h1 class="erp-page-title">Danh sách tài khoản nhân sự & quản trị nội bộ</h1>

<!-- Thanh Bộ lọc 1 hàng ngang -->
<form action="{{ route('admin.users.index') }}" method="GET" class="erp-toolbar">
    <div class="erp-input-search">
        <i class="bi bi-search"></i>
        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Tìm Họ tên, Email hoặc Mã NV...">
    </div>

    <select name="role" class="erp-select">
        <option value="">Tất cả 4 vai trò</option>
        @foreach(\App\Models\User::ROLES as $rKey => $rLabel)
            <option value="{{ $rKey }}" {{ request('role') === $rKey ? 'selected' : '' }}>{{ $rLabel }}</option>
        @endforeach
    </select>

    <select name="is_active" class="erp-select">
        <option value="">Tất cả trạng thái</option>
        <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Đang hoạt động</option>
        <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Đã khóa / Chờ kích hoạt</option>
    </select>

    <button type="submit" class="erp-btn-search">
        <i class="bi bi-search"></i> Tìm kiếm
    </button>

    <a href="{{ route('admin.users.index') }}" class="erp-btn-reset" title="Đặt lại bộ lọc">
        <i class="bi bi-arrow-clockwise"></i>
    </a>

    <div class="erp-toolbar-actions">
        <span class="erp-btn-action active-action">Admin ({{ $adminCount }})</span>
        <span class="erp-btn-action active-action">Nhân viên ({{ $employeeUserCount }})</span>
        <a href="{{ route('admin.users.create') }}" class="erp-btn-action primary">
            <i class="bi bi-person-plus-fill"></i> Cấp tài khoản mới
        </a>
    </div>
</form>

<!-- Bảng dữ liệu Tài khoản (6 cột chuẩn ERP) -->
<div class="erp-table-card">
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th class="ps-4">Tài khoản & Email</th>
                    <th>Hồ sơ Nhân sự liên kết</th>
                    <th class="text-center">Vai trò</th>
                    <th class="text-center">Trạng thái</th>
                    <th>Ngày cấp</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td class="ps-4">
                            <div class="fw-semibold text-dark">{{ $user->name }}</div>
                            <div class="small text-muted">{{ $user->email }}</div>
                        </td>
                        <td>
                            @if($user->employee)
                                <a href="{{ route('admin.employees.show', $user->employee->id) }}" class="text-decoration-none fw-semibold text-primary">
                                    [{{ $user->employee->employee_code }}] {{ $user->employee->full_name }}
                                </a>
                                <div class="small text-muted">{{ $user->employee->department->name ?? '' }}</div>
                            @else
                                <span class="text-muted small fst-italic">Chưa gắn hồ sơ nhân sự</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $user->role_badge }}">{{ $user->role_label }}</span>
                        </td>
                        <td class="text-center">
                            @if($user->is_active)
                                <span class="badge bg-success-subtle text-success">Đang hoạt động</span>
                            @elseif($user->activation_token)
                                <span class="badge bg-warning-subtle text-warning-emphasis">Chờ kích hoạt Mail</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">Đã khóa</span>
                            @endif
                        </td>
                        <td>{{ optional($user->created_at)->format('d/m/Y') }}</td>
                        <td class="pe-4">
                            <div class="erp-action-cell">
                                <a href="{{ route('admin.users.edit', $user->id) }}" class="erp-btn-detail">
                                    Chi tiết
                                </a>
                                @if($user->id !== Auth::id())
                                    <div class="dropdown">
                                        <button class="erp-btn-dots" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                            <li>
                                                <a class="dropdown-item small" href="{{ route('admin.users.edit', $user->id) }}">
                                                    <i class="bi bi-pencil-square text-primary me-2"></i>Sửa quyền & mật khẩu
                                                </a>
                                            </li>
                                            <li>
                                                <form action="{{ route('admin.users.toggle-status', $user->id) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="dropdown-item small {{ $user->is_active ? 'text-warning-emphasis' : 'text-success' }} fw-semibold">
                                                        @if($user->is_active)
                                                            <i class="bi bi-lock-fill me-2"></i>Khóa tài khoản
                                                        @else
                                                            <i class="bi bi-unlock-fill me-2"></i>Kích hoạt / Mở khóa
                                                        @endif
                                                    </button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Xóa tài khoản [{{ $user->email }}] khỏi hệ thống?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item small text-danger">
                                                        <i class="bi bi-trash me-2"></i>Xóa tài khoản
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            Chưa có tài khoản nào phù hợp.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="erp-table-footer">
        <div>
            <form action="{{ route('admin.users.index') }}" method="GET" class="d-inline">
                @foreach(request()->except(['per_page', 'page']) as $key => $val)
                    <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                @endforeach
                <select name="per_page" class="erp-per-page-select" onchange="this.form.submit()">
                    @foreach([10, 20, 50] as $size)
                        <option value="{{ $size }}" {{ (int) request('per_page', 10) === $size ? 'selected' : '' }}>
                            {{ $size }} / trang
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="erp-pagination-wrap">
            <span>Tổng {{ $users->total() }} bản ghi</span>
            @if($users->hasPages())
                {{ $users->links() }}
            @else
                <div class="d-flex align-items-center gap-1">
                    <span class="text-muted px-1">&lt;</span>
                    <span class="erp-page-number">1</span>
                    <span class="text-muted px-1">&gt;</span>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
