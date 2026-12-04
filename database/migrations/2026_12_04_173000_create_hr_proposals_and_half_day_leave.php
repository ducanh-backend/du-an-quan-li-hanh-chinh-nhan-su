<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 1. Nâng cấp leave_requests hỗ trợ Nghỉ nửa buổi (0.5 ngày: Buổi sáng / Buổi chiều)
     * 2. Tạo bảng hr_proposals (Tờ trình Đề xuất Lương / Bổ nhiệm / Chuyển chính thức)
     * 3. Mở rộng contracts gắn hr_proposal_id + tự động đồng bộ Chức vụ, Phòng ban, Trưởng phòng & Nâng quyền RBAC
     */
    public function up(): void
    {
        if (Schema::hasTable('leave_requests')) {
            Schema::table('leave_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('leave_requests', 'leave_session')) {
                    $table->string('leave_session', 20)->default('full_day')->after('leave_type'); // full_day | morning | afternoon
                }
                $table->decimal('total_days', 5, 1)->default(1.0)->change();
            });
        }

        if (!Schema::hasTable('hr_proposals')) {
            Schema::create('hr_proposals', function (Blueprint $table) {
                $table->id();
                $table->string('proposal_code', 40)->unique();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('proposal_type', 40)->default('salary_adjustment'); // probation_to_official | salary_adjustment | promotion
                $table->string('current_position', 120)->nullable();
                $table->string('proposed_position', 120)->nullable();
                $table->foreignId('current_department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->foreignId('proposed_department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->decimal('current_salary', 15, 0)->default(0);
                $table->decimal('proposed_salary', 15, 0)->default(0);
                $table->decimal('approved_salary', 15, 0)->nullable();
                $table->date('effective_date');
                $table->boolean('assign_as_dept_manager')->default(false);
                $table->string('promote_to_role', 30)->nullable();
                $table->text('reason');
                $table->string('status', 30)->default('pending_hr'); // pending_hr | pending_director | approved | rejected | completed
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('hr_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('hr_reviewed_at')->nullable();
                $table->text('hr_note')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('director_note')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('contracts')) {
            Schema::table('contracts', function (Blueprint $table) {
                if (!Schema::hasColumn('contracts', 'hr_proposal_id')) {
                    $table->foreignId('hr_proposal_id')->nullable()->after('parent_contract_id')->constrained('hr_proposals')->nullOnDelete();
                }
                if (!Schema::hasColumn('contracts', 'position_title')) {
                    $table->string('position_title', 120)->nullable()->after('contract_type');
                }
                if (!Schema::hasColumn('contracts', 'department_id')) {
                    $table->foreignId('department_id')->nullable()->after('position_title')->constrained('departments')->nullOnDelete();
                }
                if (!Schema::hasColumn('contracts', 'promote_to_role')) {
                    $table->string('promote_to_role', 30)->nullable()->after('department_id');
                }
                if (!Schema::hasColumn('contracts', 'assign_as_dept_manager')) {
                    $table->boolean('assign_as_dept_manager')->default(false)->after('promote_to_role');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contracts')) {
            Schema::table('contracts', function (Blueprint $table) {
                foreach (['hr_proposal_id', 'department_id'] as $fk) {
                    if (Schema::hasColumn('contracts', $fk)) {
                        $table->dropConstrainedForeignId($fk);
                    }
                }
                foreach (['position_title', 'promote_to_role', 'assign_as_dept_manager'] as $col) {
                    if (Schema::hasColumn('contracts', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('hr_proposals');

        if (Schema::hasTable('leave_requests')) {
            Schema::table('leave_requests', function (Blueprint $table) {
                if (Schema::hasColumn('leave_requests', 'leave_session')) {
                    $table->dropColumn('leave_session');
                }
            });
        }
    }
};
