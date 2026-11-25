<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    protected $table = 'contracts';

    protected $fillable = [
        'employee_id',
        'contract_code',
        'contract_type',
        'base_salary',
        'start_date',
        'end_date',
        'status',
        'terminated_at',
        'termination_reason',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'terminated_at' => 'date',
        'base_salary' => 'decimal:0',
    ];

    /**
     * Các loại hợp đồng lao động chuẩn doanh nghiệp
     */
    public const CONTRACT_TYPES = [
        'Thử việc 2 tháng',
        'Hợp đồng 1 năm',
        'Hợp đồng 3 năm',
        'Không xác định thời hạn',
    ];

    /**
     * Nhãn trạng thái hợp đồng tiếng Việt
     */
    public const STATUS_LABELS = [
        'active' => 'Đang hiệu lực',
        'expired' => 'Đã hết hạn',
        'terminated' => 'Đã chấm dứt (Nghỉ việc)',
    ];

    /**
     * Màu sắc badge Bootstrap tương ứng
     */
    public const STATUS_BADGES = [
        'active' => 'success',
        'expired' => 'warning text-dark',
        'terminated' => 'danger',
    ];

    /**
     * Quan hệ Nhiều-1: Mỗi hợp đồng thuộc về một nhân viên
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Không xác định';
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'secondary';
    }

    public function getFormattedSalaryAttribute(): string
    {
        return number_format((float) $this->base_salary, 0, ',', '.') . ' đ';
    }
}
