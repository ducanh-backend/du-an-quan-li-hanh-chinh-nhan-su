<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use SoftDeletes;

    protected $table = 'announcements';

    protected $fillable = [
        'title',
        'slug',
        'category',
        'thumbnail',
        'summary',
        'content',
        'author_id',
        'is_featured',
        'is_active',
        'views',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'views' => 'integer',
    ];

    public const CATEGORIES = [
        'thong-bao' => 'Thông báo Hành chính',
        'su-kien' => 'Sự kiện & Hoạt động',
        'chinh-sach' => 'Chính sách & Phúc lợi',
        'vinh-danh' => 'Vinh danh & Khen thưởng',
    ];

    public const CATEGORY_BADGES = [
        'thong-bao' => 'primary',
        'su-kien' => 'success',
        'chinh-sach' => 'info text-dark',
        'vinh-danh' => 'warning text-dark',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(AnnouncementComment::class, 'announcement_id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Thông báo chung';
    }

    public function getCategoryBadgeAttribute(): string
    {
        return self::CATEGORY_BADGES[$this->category] ?? 'secondary';
    }
}
