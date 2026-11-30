<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OvertimeRequest extends Model
{
    use SoftDeletes;

    protected $table = 'overtime_requests';

    protected $fillable = [
        'request_code',
        'employee_id',
        'ot_date',
        'start_time',
        'end_time',
        'total_hours',
        'ot_type',
        'reason',
        'deliverable',
        'employee_signature',
        'employee_signed_at',
        'manager_status',
        'manager_signer_name',
        'manager_signature',
        'manager_signed_at',
        'hr_status',
        'hr_signer_name',
        'hr_signature',
        'hr_signed_at',
        'admin_note',
    ];

    protected $casts = [
        'ot_date' => 'date',
        'total_hours' => 'decimal:1',
        'employee_signed_at' => 'datetime',
        'manager_signed_at' => 'datetime',
        'hr_signed_at' => 'datetime',
    ];

    public const OT_TYPES = [
        'Ngày thường (150%)' => 'Tăng ca Ngày thường (Hệ số 150%)',
        'Cuối tuần (200%)' => 'Tăng ca Ngày nghỉ hàng tuần (Hệ số 200%)',
        'Ngày Lễ / Tết (300%)' => 'Tăng ca Ngày Lễ / Tết (Hệ số 300%)',
    ];

    public const STATUS_LABELS = [
        'pending' => 'Chờ ký duyệt',
        'approved' => 'Đã ký duyệt',
        'rejected' => 'Từ chối',
    ];

    public const STATUS_BADGES = [
        'pending' => 'warning text-dark',
        'approved' => 'success',
        'rejected' => 'danger',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function getManagerStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->manager_status] ?? 'Chờ ký';
    }

    public function getManagerStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->manager_status] ?? 'secondary';
    }

    public function getHrStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->hr_status] ?? 'Chờ duyệt';
    }

    public function getHrStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->hr_status] ?? 'secondary';
    }
}
