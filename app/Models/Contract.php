<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use SoftDeletes;

    protected $table = 'contracts';

    protected $fillable = [
        'employee_id',
        'document_template_id',
        'parent_contract_id',
        'hr_proposal_id',
        'contract_code',
        'contract_type',
        'position_title',
        'department_id',
        'promote_to_role',
        'assign_as_dept_manager',
        'base_salary',
        'start_date',
        'end_date',
        'status',
        'signing_method',
        'signed_scan_path',
        'paper_signed_at',
        'created_by',
        'sent_for_signature_at',
        'revision_note',
        'revision_requested_at',
        'terminated_at',
        'termination_reason',
        'notes',
        'legal_version',
        'legal_basis_snapshot',
        'clauses_snapshot',
        'employee_signature',
        'employee_signed_at',
        'employer_signer_name',
        'employer_signature',
        'employer_signed_at',
        'employer_signed_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'paper_signed_at' => 'date',
        'terminated_at' => 'date',
        'sent_for_signature_at' => 'datetime',
        'revision_requested_at' => 'datetime',
        'employee_signed_at' => 'datetime',
        'employer_signed_at' => 'datetime',
        'base_salary' => 'decimal:0',
        'assign_as_dept_manager' => 'boolean',
        'clauses_snapshot' => 'array',
    ];

    public const CONTRACT_TYPES = [
        'Thử việc 2 tháng',
        'Hợp đồng 1 năm',
        'Hợp đồng 3 năm',
        'Không xác định thời hạn',
        'Phụ lục điều chỉnh lương / vị trí',
    ];

    public const SIGNING_METHODS = [
        'paper' => 'Ký bản giấy A4 & Lưu Scan PDF',
        'electronic' => 'Ký điện tử Online (Canvas)',
    ];

    public const STATUS_LABELS = [
        'draft' => 'Bản nháp (HCNS soạn)',
        'pending_employee' => 'Chờ Nhân sự ký (Bên B)',
        'revision_requested' => 'Nhân sự báo sai / Yêu cầu sửa',
        'pending_employer' => 'Chờ Giám đốc duyệt / ký (Bên A)',
        'active' => 'Đang hiệu lực',
        'expired' => 'Đã hết hạn',
        'terminated' => 'Đã chấm dứt (Nghỉ việc)',
    ];

    public const STATUS_BADGES = [
        'draft' => 'secondary',
        'pending_employee' => 'info text-dark',
        'revision_requested' => 'warning text-dark',
        'pending_employer' => 'primary',
        'active' => 'success',
        'expired' => 'dark',
        'terminated' => 'danger',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function documentTemplate(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'document_template_id');
    }

    public function parentContract(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_contract_id');
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(HrProposal::class, 'hr_proposal_id');
    }

    public function targetDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function addendums(): HasMany
    {
        return $this->hasMany(self::class, 'parent_contract_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function employerSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employer_signed_by');
    }

    /**
     * Khóa bất biến 100% nội dung (lương, thời hạn, điều khoản) khi đã có bất kỳ chữ ký nào hoặc đã upload scan ký tươi hoặc đang hiệu lực
     */
    public function isLockedForLegalEdit(): bool
    {
        return !empty($this->employee_signature)
            || !empty($this->employer_signature)
            || !empty($this->signed_scan_path)
            || in_array($this->status, ['pending_employer', 'active', 'expired', 'terminated'], true);
    }

    /**
     * Chỉ cho phép chỉnh sửa khi còn ở Bản nháp hoặc Nhân sự gửi Yêu cầu điều chỉnh (và chưa khóa)
     */
    public function isEditable(): bool
    {
        return !$this->isLockedForLegalEdit()
            && in_array($this->status, ['draft', 'revision_requested'], true);
    }

    /**
     * Có thể bấm "Gửi cho Nhân sự ký Online"
     */
    public function canSendForSignature(): bool
    {
        return !$this->isLockedForLegalEdit()
            && in_array($this->status, ['draft', 'revision_requested'], true);
    }

    /**
     * Nhân sự (Bên B) được phép ký điện tử trên /portal
     */
    public function canEmployeeSign(): bool
    {
        return $this->status === 'pending_employee'
            && empty($this->employee_signature)
            && empty($this->signed_scan_path);
    }

    /**
     * Giám đốc / Đại diện Bên A được phép ký số & đóng dấu đỏ (khi Bên B đã ký điện tử xong)
     */
    public function canEmployerSign(): bool
    {
        return $this->status === 'pending_employer'
            && !empty($this->employee_signature)
            && empty($this->employer_signature);
    }

    /**
     * Có thể tải bản Scan PDF đã ký tươi trên giấy (hỗ trợ cả lúc nháp hoặc khi NV muốn ra phòng HCNS ký giấy trực tiếp)
     */
    public function canUploadPaperScan(): bool
    {
        return empty($this->signed_scan_path)
            && empty($this->employer_signature)
            && in_array($this->status, ['draft', 'pending_employee', 'revision_requested'], true);
    }

    /**
     * Giám đốc duyệt hiệu lực bản Scan giấy mà Chuyên viên HCNS đã tải lên
     */
    public function canApprovePaperScan(): bool
    {
        return $this->status === 'pending_employer' && !empty($this->signed_scan_path);
    }

    /**
     * Chỉ được xóa hợp đồng khi còn là Bản nháp chưa có chữ ký / scan
     */
    public function canDelete(): bool
    {
        return $this->status === 'draft' && !$this->isLockedForLegalEdit();
    }

    public function getSigningMethodLabelAttribute(): string
    {
        return self::SIGNING_METHODS[$this->signing_method ?? 'paper'] ?? 'Ký bản giấy A4';
    }

    /**
     * Trả về mảng biến trộn tự động từ Công ty + Hồ sơ Nhân sự + Hợp đồng này
     */
    public function templateVariables(?CompanySetting $company = null): array
    {
        $company = $company ?: CompanySetting::current();
        $emp = $this->employee;
        $dept = $this->targetDepartment ?: $emp?->department;
        $positionTitle = $this->position_title ?: ($emp->position_title ?? 'Chuyên viên');

        return [
            '{{TEN_CONG_TY}}' => $company->company_name,
            '{{PHONG_HCNS}}' => $company->hr_department_name,
            '{{DIA_CHI_CONG_TY}}' => $company->address ?: 'Trụ sở chính Công ty',
            '{{NGUOI_DAI_DIEN}}' => $this->employer_signer_name ?: ($company->representative_name ?: 'Trưởng phòng Hành chính - Nhân sự'),
            '{{HO_TEN_NLD}}' => $emp->full_name ?? '---',
            '{{MA_NV}}' => $emp->employee_code ?? '---',
            '{{PHONG_BAN}}' => $dept->name ?? 'Chưa phân phòng',
            '{{MA_PHONG_BAN}}' => $dept->code ?? '---',
            '{{CHUC_VU}}' => $positionTitle,
            '{{TRUONG_BO_PHAN}}' => $dept?->manager_name ?: 'Ban Lãnh đạo',
            '{{LOAI_HOP_DONG}}' => $this->contract_type,
            '{{NGAY_BAT_DAU}}' => optional($this->start_date)->format('d/m/Y') ?? date('d/m/Y'),
            '{{NGAY_KET_THUC}}' => $this->end_date ? $this->end_date->format('d/m/Y') : 'Không xác định thời hạn',
            '{{LUONG_CO_BAN}}' => $this->formatted_salary,
            '{{GIO_LAM_VIEC}}' => $company->work_hours_text ?: '08 giờ/ngày (Sáng 08h00 - 12h00, Chiều 13h00 - 17h30)',
            '{{NGAY_TRA_LUONG}}' => $company->payday_text ?: 'Ngày 05 đến ngày 10 hàng tháng',
        ];
    }

    /**
     * Lấy bộ điều khoản & căn cứ pháp lý đã trộn dữ liệu thật (ưu tiên Snapshot lưu trong hợp đồng)
     */
    public function resolvedLegalDocument(?CompanySetting $company = null): array
    {
        $company = $company ?: CompanySetting::current();
        $variables = $this->templateVariables($company);
        $fallbackTpl = $this->documentTemplate ?: DocumentTemplate::defaultFor('contract');

        $legalVersion = $this->legal_version ?: ($fallbackTpl->legal_version ?? '');
        $subtitle = DocumentTemplate::renderText(
            $fallbackTpl->subtitle ?: '(Ban hành theo Điều 21 Bộ luật Lao động 2019 — Loại: {{LOAI_HOP_DONG}})',
            $variables
        );

        $rawBasis = $this->legal_basis_snapshot ?: ($fallbackTpl->legal_basis ?? '');
        $legalBasisLines = DocumentTemplate::parseLines($rawBasis, $variables);

        $rawClauses = (is_array($this->clauses_snapshot) && count($this->clauses_snapshot) > 0)
            ? $this->clauses_snapshot
            : (is_array($fallbackTpl->clauses) ? $fallbackTpl->clauses : []);

        $clauses = [];
        foreach ($rawClauses as $clause) {
            $title = trim((string) ($clause['title'] ?? ''));
            $content = trim((string) ($clause['content'] ?? ''));
            if ($title === '' && $content === '') {
                continue;
            }
            $clauses[] = [
                'title' => DocumentTemplate::renderText($title, $variables),
                'lines' => DocumentTemplate::parseLines($content, $variables),
            ];
        }

        return [
            'legal_version' => $legalVersion,
            'subtitle' => $subtitle,
            'legal_basis_lines' => $legalBasisLines,
            'clauses' => $clauses,
            'is_snapshot' => is_array($this->clauses_snapshot) && count($this->clauses_snapshot) > 0,
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Không xác định';
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'secondary';
    }

    public function getFormattedSalaryAttribute(): string
    {
        return number_format((float) $this->base_salary, 0, ',', '.') . ' đ';
    }
}
