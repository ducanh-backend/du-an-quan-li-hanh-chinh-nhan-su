<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use SoftDeletes;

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
        'employee_signature',
        'employee_signed_at',
        'employer_signer_name',
        'employer_signature',
        'employer_signed_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'terminated_at' => 'date',
        'employee_signed_at' => 'datetime',
        'employer_signed_at' => 'datetime',
        'base_salary' => 'decimal:0',
    ];

    public const CONTRACT_TYPES = [
        'Thử việc 2 tháng',
        'Hợp đồng 1 năm',
        'Hợp đồng 3 năm',
        'Không xác định thời hạn',
    ];

    public const STATUS_LABELS = [
        'active' => 'Đang hiệu lực',
        'expired' => 'Đã hết hạn',
        'terminated' => 'Đã chấm dứt (Nghỉ việc)',
    ];

    public const STATUS_BADGES = [
        'active' => 'success',
        'expired' => 'warning text-dark',
        'terminated' => 'danger',
    ];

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
