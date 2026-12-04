<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $table = 'employees';

    protected $fillable = [
        'department_id',
        'employee_code',
        'full_name',
        'slug',
        'avatar',
        'gender',
        'date_of_birth',
        'identity_number',
        'email',
        'phone',
        'address',
        'position_title',
        'contract_type',
        'base_salary',
        'hire_date',
        'status',
        'is_featured',
        'views',
        'notes',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'hire_date' => 'date',
        'base_salary' => 'decimal:0',
        'is_featured' => 'boolean',
        'views' => 'integer',
    ];

    
    public const STATUS_LABELS = [
        'active' => 'Đang làm việc',
        'probation' => 'Thử việc',
        'on_leave' => 'Nghỉ phép / Tạm hoãn',
        'resigned' => 'Đã nghỉ việc',
    ];

  
    public const STATUS_BADGES = [
        'active' => 'success',
        'probation' => 'warning text-dark',
        'on_leave' => 'info text-dark',
        'resigned' => 'secondary',
    ];

    /**
     * Quan hệ Nhiều-1: Mỗi nhân viên thuộc về một phòng ban
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Quan hệ 1-Nhiều: Một nhân viên có nhiều đơn xin nghỉ phép
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'employee_id');
    }

    /**
     * Quan hệ 1-Nhiều: Một nhân viên có thể ký nhiều hợp đồng lao động
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'employee_id');
    }

    /**
     * Quan hệ 1-Nhiều: Một nhân viên có nhiều bản ghi chấm công
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'employee_id');
    }

    /**
     * Quan hệ 1-Nhiều: Một nhân viên có nhiều đơn đăng ký làm thêm giờ (OT)
     */
    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class, 'employee_id');
    }

    /**
     * Quan hệ 1-Nhiều: Các nhận xét / đánh giá nội bộ của đồng nghiệp (Y1)
     */
    public function comments(): HasMany
    {
        return $this->hasMany(EmployeeComment::class, 'employee_id');
    }

    /**
     * Quan hệ 1-Nhiều: Các tài sản & thiết bị công ty đang cấp phát cho nhân sự (Hành chính)
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'employee_id');
    }

    /**
     * Quan hệ 1-Nhiều: Lịch sử Tờ trình Đề xuất Lương / Bổ nhiệm / Chuyển chính
     */
    public function hrProposals(): HasMany
    {
        return $this->hasMany(HrProposal::class, 'employee_id');
    }

    
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Không xác định';
    }

    
    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'secondary';
    }

    /**
     * Định dạng mức lương cơ bản ra VNĐ
     */
    public function getFormattedSalaryAttribute(): string
    {
        return number_format((float) $this->base_salary, 0, ',', '.') . ' đ';
    }
}
