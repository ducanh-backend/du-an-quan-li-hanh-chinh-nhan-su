<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bổ sung cột deleted_at (SoftDeletes) cho toàn bộ 5 bảng quản lý HRM
     * Giúp khi xóa trên giao diện thì dữ liệu vẫn được bảo toàn trong Database
     */
    public function up(): void
    {
        $tables = [
            'departments',
            'employees',
            'contracts',
            'leave_requests',
            'attendances',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }
    }

    /**
     * Gỡ cột deleted_at khi rollback
     */
    public function down(): void
    {
        $tables = [
            'departments',
            'employees',
            'contracts',
            'leave_requests',
            'attendances',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
