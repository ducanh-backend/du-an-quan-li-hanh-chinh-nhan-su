<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'module',
        'action',
        'description',
        'ip_address',
    ];

    public const MODULES = [
        'Nhân sự' => 'Nhân sự',
        'Hợp đồng' => 'Hợp đồng',
        'Tăng ca (OT)' => 'Tăng ca (OT)',
        'Chấm công' => 'Chấm công',
        'Tài sản' => 'Tài sản',
        'Phòng họp' => 'Phòng họp',
        'Hệ thống' => 'Hệ thống',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Helper tĩnh ghi vết Audit Trail an toàn từ mọi Controller
     */
    public static function record(string $module, string $action, string $description): void
    {
        try {
            if (!Schema::hasTable('activity_logs')) {
                return;
            }

            self::create([
                'user_id' => Auth::id(),
                'module' => $module,
                'action' => $action,
                'description' => $description,
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Không thể ghi ActivityLog: ' . $e->getMessage());
        }
    }
}
