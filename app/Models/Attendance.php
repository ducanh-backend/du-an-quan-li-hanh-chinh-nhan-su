<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use SoftDeletes;

    protected $table = 'attendances';

    protected $fillable = [
        'employee_id',
        'work_date',
        'check_in',
        'check_out',
        'work_hours',
        'status',
        'note',
    ];

    protected $casts = [
        'work_date' => 'date',
        'work_hours' => 'decimal:1',
    ];

    public const STATUS_LABELS = [
        'present' => 'Đúng giờ',
        'late' => 'Đi muộn / Về sớm',
        'on_leave' => 'Nghỉ có phép',
        'absent' => 'Vắng không phép',
    ];

    public const STATUS_BADGES = [
        'present' => 'success',
        'late' => 'warning text-dark',
        'on_leave' => 'info text-dark',
        'absent' => 'danger',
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
}
