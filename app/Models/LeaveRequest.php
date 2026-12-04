<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveRequest extends Model
{
    use SoftDeletes;

    protected $table = 'leave_requests';

    protected $fillable = [
        'employee_id',
        'leave_type',
        'leave_session',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'status',
        'admin_note',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_days' => 'float',
    ];

    /**
     * Danh sách các loại đơn xin nghỉ phép / nghỉ buổi / công tác
     */
    public const LEAVE_TYPES = [
        'Nghỉ phép năm' => 'Nghỉ phép năm (Hưởng nguyên lương)',
        'Nghỉ ốm' => 'Nghỉ ốm / Khám chữa bệnh',
        'Nghỉ việc riêng' => 'Nghỉ việc riêng (Không hưởng lương)',
        'Nghỉ thai sản / Hiếu hỉ' => 'Nghỉ thai sản / Hiếu hỉ (Theo chế độ)',
        'Đi công tác' => 'Đi công tác ngoài công ty',
    ];

    /**
     * Ca / Buổi nghỉ (Hỗ trợ Nghỉ cả ngày hoặc Nghỉ nửa buổi 0.5 ngày)
     */
    public const SESSIONS = [
        'full_day' => 'Cả ngày (1 ngày / nhiều ngày)',
        'morning' => 'Buổi sáng (0.5 ngày — 08h00 đến 12h00)',
        'afternoon' => 'Buổi chiều (0.5 ngày — 13h00 đến 17h30)',
    ];

    public const STATUS_LABELS = [
        'pending' => 'Chờ duyệt',
        'approved' => 'Đã phê duyệt',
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

    public function getSessionLabelAttribute(): string
    {
        return match ($this->leave_session ?? 'full_day') {
            'morning' => 'Buổi sáng (0.5 ngày)',
            'afternoon' => 'Buổi chiều (0.5 ngày)',
            default => 'Cả ngày',
        };
    }

    public function getFormattedDaysAttribute(): string
    {
        $val = (float) $this->total_days;
        return fmod($val, 1.0) === 0.0 ? (string) (int) $val : number_format($val, 1);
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
