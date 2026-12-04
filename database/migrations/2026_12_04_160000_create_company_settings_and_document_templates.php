<?php

use App\Models\CompanySetting;
use App\Models\DocumentTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo hệ thống Cấu hình Doanh nghiệp (company_settings),
     * Quản lý Mẫu Văn bản & Luật Lao động theo năm (document_templates),
     * và cơ chế Legal Snapshot trên bảng contracts (đảm bảo hợp đồng đã ký không bị sửa đổi hồi tố).
     */
    public function up(): void
    {
        if (!Schema::hasTable('company_settings')) {
            Schema::create('company_settings', function (Blueprint $table) {
                $table->id();
                $table->string('company_name', 180);
                $table->string('company_short_name', 80);
                $table->string('hr_department_name', 120);
                $table->string('tax_code', 40)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('city', 80)->default('Hà Nội');
                $table->string('phone', 40)->nullable();
                $table->string('email', 120)->nullable();
                $table->string('representative_name', 120)->nullable();
                $table->string('representative_title', 150)->nullable();
                $table->string('work_hours_text', 255)->nullable();
                $table->string('payday_text', 255)->nullable();
                $table->timestamps();
            });

            DB::table('company_settings')->insert(array_merge(
                CompanySetting::defaults(),
                ['created_at' => now(), 'updated_at' => now()]
            ));
        }

        if (!Schema::hasTable('document_templates')) {
            Schema::create('document_templates', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->enum('type', ['contract', 'overtime'])->default('contract');
                $table->string('name', 180);
                $table->string('legal_version', 180)->nullable();
                $table->string('subtitle', 255)->nullable();
                $table->text('legal_basis')->nullable();
                $table->json('clauses');
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });

            $contractTpl = DocumentTemplate::defaultContractTemplateData();
            $otTpl = DocumentTemplate::defaultOvertimeTemplateData();

            DB::table('document_templates')->insert([
                [
                    'code' => $contractTpl['code'],
                    'type' => $contractTpl['type'],
                    'name' => $contractTpl['name'],
                    'legal_version' => $contractTpl['legal_version'],
                    'subtitle' => $contractTpl['subtitle'],
                    'legal_basis' => $contractTpl['legal_basis'],
                    'clauses' => json_encode($contractTpl['clauses'], JSON_UNESCAPED_UNICODE),
                    'is_default' => true,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'code' => $otTpl['code'],
                    'type' => $otTpl['type'],
                    'name' => $otTpl['name'],
                    'legal_version' => $otTpl['legal_version'],
                    'subtitle' => $otTpl['subtitle'],
                    'legal_basis' => $otTpl['legal_basis'],
                    'clauses' => json_encode($otTpl['clauses'], JSON_UNESCAPED_UNICODE),
                    'is_default' => true,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (Schema::hasTable('contracts')) {
            Schema::table('contracts', function (Blueprint $table) {
                if (!Schema::hasColumn('contracts', 'document_template_id')) {
                    $table->foreignId('document_template_id')->nullable()->after('employee_id')->constrained('document_templates')->nullOnDelete();
                }
                if (!Schema::hasColumn('contracts', 'legal_version')) {
                    $table->string('legal_version', 180)->nullable()->after('notes');
                }
                if (!Schema::hasColumn('contracts', 'legal_basis_snapshot')) {
                    $table->text('legal_basis_snapshot')->nullable()->after('legal_version');
                }
                if (!Schema::hasColumn('contracts', 'clauses_snapshot')) {
                    $table->json('clauses_snapshot')->nullable()->after('legal_basis_snapshot');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contracts')) {
            Schema::table('contracts', function (Blueprint $table) {
                if (Schema::hasColumn('contracts', 'document_template_id')) {
                    $table->dropConstrainedForeignId('document_template_id');
                }
                foreach (['legal_version', 'legal_basis_snapshot', 'clauses_snapshot'] as $col) {
                    if (Schema::hasColumn('contracts', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('document_templates');
        Schema::dropIfExists('company_settings');
    }
};
