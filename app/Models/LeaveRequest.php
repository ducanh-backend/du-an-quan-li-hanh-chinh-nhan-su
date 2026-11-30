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
        'total_days' => 'integer',
    ];

    /**
     * Danh sách các loại đơn xin nghỉ phép / công tác
     */
    public const LEAVE_TYPES = [
        'Nghỉ phép năm' => 'Nghỉ phép năm (Hưởng nguyên lương)',
        'Nghỉ ốm' => 'Nghỉ ốm / Khám chữa bệnh',
        'Nghỉ việc riêng' => 'Nghỉ việc riêng (Không hưởng lương)',
        'Nghỉ thai sản / Hiếu hỉ' => 'Nghỉ thai sản / Hiếu hỉ (Theo chế độ)',
        'Đi công tác' => 'Đi công tác ngoài công ty',
    ];

    /**
     * Nhãn trạng thái duyệt đơn bằng tiếng Việt
     */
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

    /**
     * Quan hệ Nhiều-1: Mỗi đơn nghỉ phép thuộc về một nhân viên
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
}
