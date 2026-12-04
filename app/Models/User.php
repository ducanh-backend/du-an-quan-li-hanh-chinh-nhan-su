<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'employee_id',
    'activation_token',
    'is_active',
    'email_verified_at',
])]
#[Hidden(['password', 'remember_token', 'activation_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin' => 'Giám đốc / Đại diện Bên A (Toàn quyền)',
        'hr_staff' => 'Chuyên viên Hành chính - Nhân sự',
        'manager' => 'Trưởng Phòng ban (Duyệt Cấp 1)',
        'employee' => 'Nhân viên (Cổng Nội bộ)',
    ];

    public const ROLE_BADGES = [
        'admin' => 'primary',
        'hr_staff' => 'success',
        'manager' => 'warning text-dark',
        'employee' => 'info-subtle text-info-emphasis border border-info-subtle',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Giám đốc / Đại diện Pháp luật Bên A (Toàn quyền hệ thống, ký Bên A, duyệt ngân sách, quản trị luật)
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Chuyên viên Hành chính - Nhân sự (Soạn hợp đồng, quản lý hồ sơ, tài sản, phòng họp, chấm công)
     */
    public function isHrStaff(): bool
    {
        return $this->role === 'hr_staff';
    }

    /**
     * Trưởng Phòng ban (Chỉ duyệt OT & Nghỉ phép Cấp 1 của đúng phòng ban mình, không xem lương/HĐ)
     */
    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    /**
     * Có quyền truy cập phân hệ Quản trị /admin (admin, hr_staff, manager)
     */
    public function canAccessBackoffice(): bool
    {
        return in_array($this->role, ['admin', 'hr_staff', 'manager'], true);
    }

    /**
     * Có quyền vận hành nghiệp vụ Hành chính - Nhân sự (admin, hr_staff)
     */
    public function canManageHr(): bool
    {
        return in_array($this->role, ['admin', 'hr_staff'], true);
    }

    /**
     * Kiểm tra nằm trong danh sách vai trò cho phép
     */
    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? 'Nhân viên';
    }

    public function getRoleBadgeAttribute(): string
    {
        return self::ROLE_BADGES[$this->role] ?? 'secondary';
    }

    /**
     * Liên kết tài khoản User với Hồ sơ Nhân sự (nếu có)
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Các bình luận / đánh giá mà User đã đăng
     */
    public function comments(): HasMany
    {
        return $this->hasMany(EmployeeComment::class, 'user_id');
    }
}
