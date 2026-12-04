<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use SoftDeletes;

    protected $table = 'assets';

    protected $fillable = [
        'asset_code',
        'name',
        'category',
        'serial_number',
        'purchase_date',
        'purchase_price',
        'status',
        'employee_id',
        'assigned_at',
        'notes',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'assigned_at' => 'date',
        'purchase_price' => 'decimal:0',
    ];

    public const CATEGORIES = [
        'Máy tính / Laptop' => 'Máy tính / Laptop',
        'Màn hình & Phụ kiện' => 'Màn hình & Phụ kiện',
        'Thẻ từ / Khóa văn phòng' => 'Thẻ từ / Khóa văn phòng',
        'Thiết bị Hội nghị' => 'Thiết bị Hội nghị',
        'Nội thất văn phòng' => 'Nội thất văn phòng',
    ];

    public const STATUS_LABELS = [
        'available' => 'Sẵn sàng trong kho',
        'assigned' => 'Đang cấp phát',
        'maintenance' => 'Đang bảo trì',
        'retired' => 'Đã thanh lý',
    ];

    public const STATUS_BADGES = [
        'available' => 'success-subtle text-success',
        'assigned' => 'primary-subtle text-primary',
        'maintenance' => 'warning-subtle text-warning-emphasis',
        'retired' => 'secondary-subtle text-secondary',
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

    public function getFormattedPriceAttribute(): string
    {
        return number_format((float) $this->purchase_price, 0, ',', '.') . ' đ';
    }
}
