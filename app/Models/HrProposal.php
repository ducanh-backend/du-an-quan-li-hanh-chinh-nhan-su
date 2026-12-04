<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class HrProposal extends Model
{
    use SoftDeletes;

    protected $table = 'hr_proposals';

    protected $fillable = [
        'proposal_code',
        'employee_id',
        'proposal_type',
        'current_position',
        'proposed_position',
        'current_department_id',
        'proposed_department_id',
        'current_salary',
        'proposed_salary',
        'approved_salary',
        'effective_date',
        'assign_as_dept_manager',
        'promote_to_role',
        'reason',
        'status',
        'created_by',
        'hr_reviewed_by',
        'hr_reviewed_at',
        'hr_note',
        'approved_by',
        'approved_at',
        'director_note',
    ];

    protected $casts = [
        'current_salary' => 'decimal:0',
        'proposed_salary' => 'decimal:0',
        'approved_salary' => 'decimal:0',
        'effective_date' => 'date',
        'assign_as_dept_manager' => 'boolean',
        'hr_reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public const TYPES = [
        'probation_to_official' => 'Đề xuất Chuyển chính thức (Sau thử việc)',
        'salary_adjustment' => 'Đề xuất Điều chỉnh / Tăng lương',
        'promotion' => 'Đề xuất Bổ nhiệm Chức vụ & Điều chuyển',
    ];

    public const STATUS_LABELS = [
        'pending_hr' => 'Chờ HCNS thẩm định',
        'pending_director' => 'Chờ Giám đốc phê duyệt',
        'approved' => 'Đã phê duyệt (Chờ lập HĐ/Phụ lục)',
        'completed' => 'Đã hoàn tất ký HĐ / Phụ lục',
        'rejected' => 'Từ chối đề xuất',
    ];

    public const STATUS_BADGES = [
        'pending_hr' => 'warning text-dark',
        'pending_director' => 'info text-dark',
        'approved' => 'primary',
        'completed' => 'success',
        'rejected' => 'danger',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function currentDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'current_department_id');
    }

    public function proposedDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'proposed_department_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hrReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class, 'hr_proposal_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->proposal_type] ?? $this->proposal_type;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Không xác định';
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'secondary';
    }

    public function getFinalSalaryAttribute(): float
    {
        return (float) ($this->approved_salary ?? $this->proposed_salary);
    }

    public function getFormattedCurrentSalaryAttribute(): string
    {
        return number_format((float) $this->current_salary, 0, ',', '.') . ' đ';
    }

    public function getFormattedProposedSalaryAttribute(): string
    {
        return number_format((float) $this->proposed_salary, 0, ',', '.') . ' đ';
    }

    public function getFormattedApprovedSalaryAttribute(): string
    {
        return number_format($this->final_salary, 0, ',', '.') . ' đ';
    }
}
