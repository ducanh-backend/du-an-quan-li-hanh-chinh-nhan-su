<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorContract extends Model
{
    use SoftDeletes;

    protected $table = 'vendor_contracts';

    protected $fillable = [
        'contract_code',
        'title',
        'category',
        'vendor_name',
        'vendor_tax_code',
        'vendor_representative',
        'vendor_phone',
        'vendor_email',
        'vendor_address',
        'contract_value',
        'payment_cycle',
        'start_date',
        'end_date',
        'auto_renew',
        'remind_days_before',
        'status',
        'attachment_path',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
        'terminated_at',
        'termination_reason',
    ];

    protected $casts = [
        'contract_value' => 'decimal:0',
        'start_date' => 'date',
        'end_date' => 'date',
        'auto_renew' => 'boolean',
        'remind_days_before' => 'integer',
        'approved_at' => 'datetime',
        'terminated_at' => 'date',
    ];

    public const CATEGORIES = [
        'Thuê mặt bằng / Văn phòng / Kho' => 'Thuê mặt bằng / Văn phòng / Kho',
        'Dịch vụ Tòa nhà / Điện nước / Internet' => 'Dịch vụ Tòa nhà / Điện nước / Internet',
        'Dịch vụ Bảo vệ / An ninh' => 'Dịch vụ Bảo vệ / An ninh',
        'Dịch vụ Vệ sinh Công nghiệp' => 'Dịch vụ Vệ sinh Công nghiệp',
        'Chuyển phát nhanh / Logistics' => 'Chuyển phát nhanh / Logistics',
        'Mua sắm Thiết bị CNTT & Văn phòng' => 'Mua sắm Thiết bị CNTT & Văn phòng',
        'Bảo trì Máy móc / PCCC / Điều hòa' => 'Bảo trì Máy móc / PCCC / Điều hòa',
        'Hợp đồng Nguyên tắc Văn phòng phẩm' => 'Hợp đồng Nguyên tắc Văn phòng phẩm',
    ];

    public const PAYMENT_CYCLES = [
        'Hàng tháng' => 'Thanh toán Hàng tháng',
        'Hàng quý' => 'Thanh toán Hàng quý (3 tháng/lần)',
        '6 tháng/lần' => 'Thanh toán 6 tháng/lần',
        'Hàng năm' => 'Thanh toán Hàng năm',
        'Thanh toán 1 lần theo nghiệm thu' => 'Thanh toán 1 lần theo nghiệm thu',
    ];

    public const STATUS_LABELS = [
        'draft' => 'Bản nháp (Đang lập)',
        'pending_approval' => 'Chờ Giám đốc duyệt',
        'active' => 'Đang hiệu lực',
        'expired' => 'Đã hết hạn',
        'terminated' => 'Đã thanh lý / Chấm dứt',
    ];

    public const STATUS_BADGES = [
        'draft' => 'secondary',
        'pending_approval' => 'warning text-dark',
        'active' => 'success',
        'expired' => 'dark',
        'terminated' => 'danger',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function daysRemaining(): ?int
    {
        if (!$this->end_date) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->end_date->copy()->startOfDay(), false);
    }

    public function isExpiringSoon(): bool
    {
        if ($this->status !== 'active' || !$this->end_date) {
            return false;
        }

        $days = $this->daysRemaining();
        $threshold = max(1, (int) ($this->remind_days_before ?: 30));

        return $days !== null && $days >= 0 && $days <= $threshold;
    }

    public function isOverdue(): bool
    {
        if ($this->status !== 'active' || !$this->end_date) {
            return false;
        }

        $days = $this->daysRemaining();
        return $days !== null && $days < 0;
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'pending_approval'], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Không xác định';
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'secondary';
    }

    public function getFormattedValueAttribute(): string
    {
        return number_format((float) $this->contract_value, 0, ',', '.') . ' đ';
    }
}
