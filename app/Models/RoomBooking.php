<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomBooking extends Model
{
    use SoftDeletes;

    protected $table = 'room_bookings';

    protected $fillable = [
        'meeting_room_id',
        'user_id',
        'employee_id',
        'title',
        'booking_date',
        'start_time',
        'end_time',
        'attendees_count',
        'status',
        'notes',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'attendees_count' => 'integer',
    ];

    public const STATUS_LABELS = [
        'approved' => 'Đã giữ phòng',
        'cancelled' => 'Đã hủy lịch',
    ];

    public const STATUS_BADGES = [
        'approved' => 'success-subtle text-success',
        'cancelled' => 'secondary-subtle text-secondary',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(MeetingRoom::class, 'meeting_room_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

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
