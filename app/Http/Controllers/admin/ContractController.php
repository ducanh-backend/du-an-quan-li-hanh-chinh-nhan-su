<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ContractNotificationMail;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\CompanySetting;
use App\Models\Contract;
use App\Models\Department;
use App\Models\DocumentTemplate;
use App\Models\Employee;
use App\Models\HrProposal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ContractController extends Controller
{
    /**
     * Danh sách Hợp đồng Lao động & Phụ lục (HR Contracts)
     */
    public function index(Request $request)
    {
        $query = Contract::with(['employee.department', 'parentContract', 'creator']);

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('contract_code', 'like', "%{$keyword}%")
                  ->orWhere('contract_type', 'like', "%{$keyword}%")
                  ->orWhereHas('employee', function ($empQuery) use ($keyword) {
                      $empQuery->where('full_name', 'like', "%{$keyword}%")
                               ->orWhere('employee_code', 'like', "%{$keyword}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('contract_type')) {
            $query->where('contract_type', $request->contract_type);
        }

        if ($request->filled('signing_method')) {
            $query->where('signing_method', $request->signing_method);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $contracts = $query->latest()->paginate($perPage)->withQueryString();

        $draftCount = Contract::whereIn('status', ['draft', 'revision_requested'])->count();
        $pendingCount = Contract::whereIn('status', ['pending_employee', 'pending_employer'])->count();
        $activeCount = Contract::where('status', 'active')->count();
        $terminatedCount = Contract::where('status', 'terminated')->count();

        return view('admin.contracts.index', compact(
            'contracts',
            'draftCount',
            'pendingCount',
            'activeCount',
            'terminatedCount'
        ));
    }

    /**
     * Xem Bản A4 Hợp đồng Lao động (Hỗ trợ In bản giấy A4, Tải Scan PDF ký tươi & Ký số Bên A)
     */
    public function show(Contract $contract)
    {
        $contract->load(['employee.department', 'documentTemplate', 'parentContract', 'proposal', 'targetDepartment', 'creator', 'employerSigner']);
        $company = CompanySetting::current();
        $legalDoc = $contract->resolvedLegalDocument($company);

        return view('admin.contracts.show', compact('contract', 'company', 'legalDoc'));
    }

    /**
     * Bước 1 (Luồng Ký điện tử): HCNS / Giám đốc gửi Hợp đồng cho Nhân sự (Bên B) xem & ký + gửi Email thông báo
     */
    public function sendForSignature(Contract $contract)
    {
        if (!$contract->canSendForSignature()) {
            return redirect()->back()->with('error', 'Chỉ có thể gửi ký đối với Hợp đồng đang ở trạng thái Bản nháp hoặc Yêu cầu điều chỉnh!');
        }

        $contract->load('employee');
        $updatePayload = [
            'status' => 'pending_employee',
            'signing_method' => 'electronic',
            'sent_for_signature_at' => now(),
            'revision_note' => null,
        ];

        // Chụp Snapshot nếu chưa có
        if (Schema::hasColumn('contracts', 'clauses_snapshot') && empty($contract->clauses_snapshot)) {
            $tpl = $contract->documentTemplate ?: DocumentTemplate::defaultFor('contract');
            $updatePayload['document_template_id'] = $tpl->exists ? $tpl->id : null;
            $updatePayload['legal_version'] = $tpl->legal_version;
            $updatePayload['legal_basis_snapshot'] = $tpl->legal_basis;
            $updatePayload['clauses_snapshot'] = $tpl->clauses;
        }

        $contract->update($updatePayload);

        $mailNotice = $this->notifyEmployeeEmail($contract, 'sent_for_signature');

        ActivityLog::record(
            'Hợp đồng',
            'Gửi Hợp đồng cho Nhân sự ký',
            'Đã gửi hợp đồng [' . $contract->contract_code . '] cho nhân sự ' . ($contract->employee->full_name ?? 'N/A') . ' kiểm tra & ký điện tử (Bên B).'
        );

        return redirect()
            ->route('admin.contracts.show', $contract->id)
            ->with('success', 'Đã gửi hợp đồng "' . $contract->contract_code . '" sang Cổng Nhân viên (/portal) chờ Bên B kiểm tra & ký điện tử!' . $mailNotice);
    }

    /**
     * Luồng Ký bản giấy A4: Upload bản Scan PDF/Ảnh đã ký tươi + dấu đỏ để xác nhận Đã ký bản giấy!
     * - Nếu Giám đốc (admin) tải lên -> chuyển thẳng Đang hiệu lực (active)
     * - Nếu Chuyên viên HCNS (hr_staff) tải lên -> chuyển Chờ Giám đốc phê duyệt hiệu lực (pending_employer)
     */
    public function confirmPaperSigned(Request $request, Contract $contract)
    {
        if (!$contract->canUploadPaperScan()) {
            return redirect()->back()->with('error', 'Hợp đồng này đã được xác nhận hoặc không nằm trong trạng thái cho phép tải bản Scan ký giấy.');
        }

        $validated = $request->validate([
            'paper_signed_at' => ['required', 'date'],
            'signed_scan_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:15360'],
            'employer_signer_name' => ['nullable', 'string', 'max:120'],
        ], [
            'paper_signed_at.required' => 'Vui lòng chọn ngày hai bên đã ký tươi trên bản giấy.',
            'signed_scan_file.required' => 'Bắt buộc tải lên file Scan PDF hoặc Ảnh chụp bản hợp đồng đã có chữ ký tươi & dấu đỏ!',
            'signed_scan_file.mimes' => 'File scan chứng từ chỉ chấp nhận định dạng PDF, JPG, PNG hoặc WEBP.',
            'signed_scan_file.max' => 'Dung lượng file scan tối đa 15MB.',
        ]);

        $file = $request->file('signed_scan_file');
        $uploadDir = public_path('uploads/contracts');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }
        $fileName = strtolower($contract->contract_code) . '_signed_' . time() . '.' . $file->getClientOriginalExtension();
        $file->move($uploadDir, $fileName);
        $scanPath = 'uploads/contracts/' . $fileName;

        $company = CompanySetting::current();
        $isDirector = Auth::user()->isAdmin();

        $payload = [
            'signing_method' => 'paper',
            'signed_scan_path' => $scanPath,
            'paper_signed_at' => $validated['paper_signed_at'],
            'employer_signer_name' => $validated['employer_signer_name'] ?: ($company->representative_name ?: Auth::user()->name),
            'revision_note' => null,
            'status' => $isDirector ? 'active' : 'pending_employer',
        ];

        if ($isDirector) {
            $payload['employer_signed_at'] = now();
            $payload['employer_signed_by'] = Auth::id();
        }

        // Chụp Snapshot bất biến ngay lúc xác nhận ký giấy
        if (Schema::hasColumn('contracts', 'clauses_snapshot') && empty($contract->clauses_snapshot)) {
            $tpl = $contract->documentTemplate ?: DocumentTemplate::defaultFor('contract');
            $payload['document_template_id'] = $tpl->exists ? $tpl->id : null;
            $payload['legal_version'] = $tpl->legal_version;
            $payload['legal_basis_snapshot'] = $tpl->legal_basis;
            $payload['clauses_snapshot'] = $tpl->clauses;
        }

        $contract->update($payload);

        if ($isDirector) {
            $this->activateAndSyncEmployee($contract);
            $mailNotice = $this->notifyEmployeeEmail($contract, 'activated');
            $msg = 'Giám đốc đã lưu bản Scan ký tươi và kích hoạt hiệu lực chính thức cho hợp đồng "' . $contract->contract_code . '"!' . $mailNotice;
        } else {
            $msg = 'Chuyên viên HCNS đã tải lên bản Scan ký giấy! Hợp đồng chuyển sang trạng thái Chờ Giám đốc đối chiếu & phê duyệt hiệu lực.';
        }

        ActivityLog::record(
            'Hợp đồng',
            'Xác nhận Ký bản giấy (Scan PDF)',
            'Đã lưu chứng từ Scan ký tươi cho hợp đồng [' . $contract->contract_code . '] (Trạng thái mới: ' . $contract->status_label . ').'
        );

        return redirect()
            ->route('admin.contracts.show', $contract->id)
            ->with('success', $msg);
    }

    /**
     * Giám đốc (admin) phê duyệt hiệu lực bản Scan ký giấy do Chuyên viên HCNS tải lên
     */
    public function approvePaperContract(Contract $contract)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Chỉ Giám đốc / Đại diện Bên A mới có thẩm quyền phê duyệt hiệu lực hợp đồng.');
        }

        if (!$contract->canApprovePaperScan()) {
            return redirect()->back()->with('error', 'Hợp đồng này không ở trạng thái chờ phê duyệt bản Scan ký giấy.');
        }

        $company = CompanySetting::current();
        $contract->update([
            'status' => 'active',
            'employer_signer_name' => $contract->employer_signer_name ?: ($company->representative_name ?: Auth::user()->name),
            'employer_signed_at' => now(),
            'employer_signed_by' => Auth::id(),
        ]);

        $this->activateAndSyncEmployee($contract);
        $mailNotice = $this->notifyEmployeeEmail($contract, 'activated');

        ActivityLog::record(
            'Hợp đồng',
            'Phê duyệt Hiệu lực Hợp đồng giấy',
            'Giám đốc đã đối chiếu bản Scan ký tươi và phê duyệt hiệu lực hợp đồng [' . $contract->contract_code . '].'
        );

        return redirect()
            ->route('admin.contracts.show', $contract->id)
            ->with('success', 'Đã phê duyệt hiệu lực chính thức cho hợp đồng bản giấy "' . $contract->contract_code . '"!' . $mailNotice);
    }

    /**
     * Ký điện tử (E-Signature) — CHỈ DÀNH CHO GIÁM ĐỐC / ĐẠI DIỆN BÊN A (admin)!
     * Cấm tuyệt đối ký hộ Bên B (Nhân sự bắt buộc tự ký bằng tài khoản mình trên /portal).
     */
    public function sign(Request $request, Contract $contract)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Chỉ Giám đốc / Đại diện Pháp luật (Bên A) mới có thẩm quyền ký số và đóng dấu công ty.');
        }

        if (!$contract->canEmployerSign()) {
            return redirect()
                ->back()
                ->with('error', 'Chưa thể ký Bên A! Hợp đồng phải đang ở trạng thái "Chờ Giám đốc ký (Bên A)" sau khi Nhân sự (Bên B) đã tự ký điện tử trên Cổng Nhân viên.');
        }

        $validated = $request->validate([
            'signer_name' => ['nullable', 'string', 'max:120'],
            'signature_data' => ['required', 'string'],
        ], [
            'signature_data.required' => 'Vui lòng ký vào bảng chữ ký điện tử trước khi xác nhận.',
        ]);

        $company = CompanySetting::current();

        $contract->update([
            'employer_signer_name' => $validated['signer_name'] ?: ($company->representative_name ?: Auth::user()->name),
            'employer_signature' => $validated['signature_data'],
            'employer_signed_at' => now(),
            'employer_signed_by' => Auth::id(),
            'status' => 'active',
        ]);

        $this->activateAndSyncEmployee($contract);
        $mailNotice = $this->notifyEmployeeEmail($contract, 'activated');

        ActivityLog::record(
            'Hợp đồng',
            'Giám đốc Ký số & Đóng dấu Bên A',
            'Đại diện Bên A (' . $contract->employer_signer_name . ') đã ký số & kích hoạt hiệu lực hợp đồng [' . $contract->contract_code . '].'
        );

        return redirect()
            ->route('admin.contracts.show', $contract->id)
            ->with('success', 'Đại diện Công ty (Bên A) đã ký số, đóng dấu đỏ và kích hoạt hiệu lực hợp đồng "' . $contract->contract_code . '"!' . $mailNotice);
    }

    /**
     * Form lập Hợp đồng Lao động / Phụ lục mới (Hỗ trợ 1-click từ Tờ trình đã duyệt / Chuyển chính / Lập Phụ lục)
     */
    public function create(Request $request)
    {
        $employees = Employee::with('department')->orderBy('full_name')->get();
        $departments = Department::orderBy('name')->get();
        $selectedEmployeeId = $request->query('employee_id');

        $nextNumber = Contract::withTrashed()->count() + 1;
        $suggestedCode = 'HD-' . date('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        $templates = Schema::hasTable('document_templates')
            ? DocumentTemplate::where('type', 'contract')->where('is_active', true)->orderByDesc('is_default')->latest()->get()
            : collect();

        $activeBaseContracts = Contract::with('employee')
            ->where('status', 'active')
            ->orderByDesc('id')
            ->get();

        $prefill = [
            'employee_id' => $selectedEmployeeId,
            'contract_type' => 'Hợp đồng 1 năm',
            'parent_contract_id' => null,
            'hr_proposal_id' => null,
            'base_salary' => 12000000,
            'start_date' => date('Y-m-d'),
            'position_title' => '',
            'department_id' => null,
            'promote_to_role' => null,
            'assign_as_dept_manager' => false,
            'notes' => '',
            'banner' => null,
        ];

        if ($request->filled('proposal_id') && Schema::hasTable('hr_proposals')) {
            $proposal = HrProposal::with(['employee.department', 'proposedDepartment'])->find($request->query('proposal_id'));
            if ($proposal && $proposal->status === 'approved') {
                $isProbation = $proposal->proposal_type === 'probation_to_official';
                $baseContract = !$isProbation
                    ? Contract::where('employee_id', $proposal->employee_id)->where('status', 'active')->where('contract_type', 'not like', '%Phụ lục%')->latest()->first()
                    : null;

                $suggestedCode = ($isProbation ? 'HD-' : 'PL-') . date('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
                $prefill = [
                    'employee_id' => $proposal->employee_id,
                    'contract_type' => $isProbation ? 'Hợp đồng 1 năm' : 'Phụ lục điều chỉnh lương / vị trí',
                    'parent_contract_id' => $baseContract?->id,
                    'hr_proposal_id' => $proposal->id,
                    'base_salary' => (int) $proposal->final_salary,
                    'start_date' => optional($proposal->effective_date)->format('Y-m-d') ?: date('Y-m-d'),
                    'position_title' => $proposal->proposed_position ?: ($proposal->employee->position_title ?? ''),
                    'department_id' => $proposal->proposed_department_id ?: ($proposal->employee->department_id ?? null),
                    'promote_to_role' => $proposal->promote_to_role,
                    'assign_as_dept_manager' => (bool) $proposal->assign_as_dept_manager,
                    'notes' => 'Căn cứ Tờ trình số ' . $proposal->proposal_code . ' đã được Giám đốc phê duyệt ngày ' . optional($proposal->approved_at)->format('d/m/Y') . '.',
                    'banner' => 'Đang khởi tạo tự động từ Tờ trình ' . $proposal->proposal_code . ' (' . $proposal->type_label . ') — Mức lương Giám đốc chốt: ' . $proposal->formatted_approved_salary . '.',
                ];
            }
        } elseif ($request->filled('convert_from')) {
            $oldContract = Contract::with('employee')->find($request->query('convert_from'));
            if ($oldContract) {
                $nextStart = $oldContract->end_date ? $oldContract->end_date->copy()->addDay()->format('Y-m-d') : date('Y-m-d');
                $prefill['employee_id'] = $oldContract->employee_id;
                $prefill['contract_type'] = 'Hợp đồng 1 năm';
                $prefill['base_salary'] = (int) $oldContract->base_salary;
                $prefill['start_date'] = $nextStart;
                $prefill['position_title'] = $oldContract->employee->position_title ?? '';
                $prefill['department_id'] = $oldContract->employee->department_id ?? null;
                $prefill['notes'] = 'Chuyển chính thức sau khi hoàn thành Hợp đồng thử việc số ' . $oldContract->contract_code . '.';
                $prefill['banner'] = 'Chuyển chính thức từ HĐ Thử việc ' . $oldContract->contract_code . ' — khi HĐ này có hiệu lực, HĐ thử việc cũ sẽ tự chuyển sang Đã hết hạn.';
            }
        } elseif ($request->filled('addendum_for')) {
            $baseContract = Contract::with('employee')->find($request->query('addendum_for'));
            if ($baseContract) {
                $suggestedCode = 'PL-' . date('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
                $prefill['employee_id'] = $baseContract->employee_id;
                $prefill['contract_type'] = 'Phụ lục điều chỉnh lương / vị trí';
                $prefill['parent_contract_id'] = $baseContract->id;
                $prefill['base_salary'] = (int) $baseContract->base_salary;
                $prefill['position_title'] = $baseContract->employee->position_title ?? '';
                $prefill['department_id'] = $baseContract->employee->department_id ?? null;
                $prefill['notes'] = 'Phụ lục điều chỉnh mức lương / chức danh công việc đính kèm Hợp đồng gốc số ' . $baseContract->contract_code . '.';
                $prefill['banner'] = 'Đang lập Phụ lục đính kèm Hợp đồng gốc ' . $baseContract->contract_code . ' (giữ nguyên hiệu lực HĐ gốc).';
            }
        }

        return view('admin.contracts.create', compact(
            'employees',
            'departments',
            'selectedEmployeeId',
            'suggestedCode',
            'templates',
            'activeBaseContracts',
            'prefill'
        ));
    }

    /**
     * Lưu Hợp đồng / Phụ lục mới (Bản nháp) + Chụp Snapshot 10 Điều khoản
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'document_template_id' => ['nullable', 'integer'],
            'parent_contract_id' => ['nullable', 'exists:contracts,id'],
            'hr_proposal_id' => ['nullable', 'integer'],
            'contract_code' => ['required', 'string', 'max:30', 'unique:contracts,contract_code'],
            'contract_type' => ['required', 'string', 'max:100'],
            'position_title' => ['nullable', 'string', 'max:120'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'promote_to_role' => ['nullable', Rule::in(['', 'employee', 'manager', 'hr_staff'])],
            'signing_method' => ['required', Rule::in(array_keys(Contract::SIGNING_METHODS))],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'employee_id.required' => 'Vui lòng chọn nhân sự ký hợp đồng.',
            'contract_code.required' => 'Vui lòng nhập số hợp đồng.',
            'contract_code.unique' => 'Số hợp đồng này đã tồn tại.',
            'contract_type.required' => 'Vui lòng chọn loại hợp đồng.',
            'base_salary.required' => 'Vui lòng nhập mức lương cơ bản.',
            'start_date.required' => 'Vui lòng chọn ngày hiệu lực.',
            'end_date.after_or_equal' => 'Ngày hết hạn phải sau hoặc bằng ngày hiệu lực.',
        ]);

        $validated['contract_code'] = strtoupper(trim($validated['contract_code']));
        $validated['status'] = 'draft';
        $validated['promote_to_role'] = $validated['promote_to_role'] ?: null;
        $validated['assign_as_dept_manager'] = $request->boolean('assign_as_dept_manager');

        if (!Schema::hasColumn('contracts', 'hr_proposal_id')) {
            unset($validated['hr_proposal_id'], $validated['position_title'], $validated['department_id'], $validated['promote_to_role'], $validated['assign_as_dept_manager']);
        }

        if (Schema::hasColumn('contracts', 'created_by')) {
            $validated['created_by'] = Auth::id();
        }

        if (Schema::hasTable('document_templates') && Schema::hasColumn('contracts', 'clauses_snapshot')) {
            $tpl = !empty($validated['document_template_id'])
                ? DocumentTemplate::where('type', 'contract')->find($validated['document_template_id'])
                : null;
            $tpl = $tpl ?: DocumentTemplate::defaultFor('contract');

            $validated['document_template_id'] = $tpl->exists ? $tpl->id : null;
            $validated['legal_version'] = $tpl->legal_version;
            $validated['legal_basis_snapshot'] = $tpl->legal_basis;
            $validated['clauses_snapshot'] = $tpl->clauses;
        } else {
            unset($validated['document_template_id']);
        }

        $contract = Contract::create($validated);

        ActivityLog::record(
            'Hợp đồng',
            'Soạn Bản nháp Hợp đồng',
            'Đã soạn bản nháp [' . $contract->contract_code . '] (' . $contract->contract_type . ' — ' . $contract->signing_method_label . ').'
        );

        return redirect()
            ->route('admin.contracts.show', $contract->id)
            ->with('success', 'Đã lưu Bản nháp "' . $contract->contract_code . '"! Bạn có thể In bản giấy A4 để ký tươi, hoặc bấm "Gửi cho Nhân sự ký Online".');
    }

    /**
     * Form chỉnh sửa Hợp đồng (Khóa 100% nếu đã gửi ký / đã ký số / đã lưu Scan)
     */
    public function edit(Contract $contract)
    {
        $contract->load(['employee.department', 'documentTemplate']);
        $employees = Employee::with('department')->orderBy('full_name')->get();
        $departments = Department::orderBy('name')->get();
        $templates = Schema::hasTable('document_templates')
            ? DocumentTemplate::where('type', 'contract')->where('is_active', true)->orderByDesc('is_default')->latest()->get()
            : collect();
        $activeBaseContracts = Contract::with('employee')
            ->where('status', 'active')
            ->where('id', '!=', $contract->id)
            ->orderByDesc('id')
            ->get();

        $fallbackTpl = $contract->documentTemplate ?: DocumentTemplate::defaultFor('contract');
        $editableBasis = $contract->legal_basis_snapshot ?: ($fallbackTpl->legal_basis ?? '');
        $editableClauses = (is_array($contract->clauses_snapshot) && count($contract->clauses_snapshot) > 0)
            ? $contract->clauses_snapshot
            : (is_array($fallbackTpl->clauses) ? $fallbackTpl->clauses : []);
        $editableVersion = $contract->legal_version ?: ($fallbackTpl->legal_version ?? '');

        return view('admin.contracts.edit', compact(
            'contract',
            'employees',
            'departments',
            'templates',
            'activeBaseContracts',
            'editableBasis',
            'editableClauses',
            'editableVersion'
        ));
    }

    /**
     * Cập nhật Hợp đồng — CHẶN TUYỆT ĐỐI nếu Hợp đồng đã khóa (đã gửi/đã ký/đã hiệu lực)
     */
    public function update(Request $request, Contract $contract)
    {
        if (!$contract->isEditable()) {
            return redirect()
                ->route('admin.contracts.show', $contract->id)
                ->with('error', 'KHÓA BẤT BIẾN 100%: Hợp đồng "' . $contract->contract_code . '" đã gửi ký hoặc đã có chữ ký/bản scan xác thực nên không thể chỉnh sửa lương, thời hạn hay điều khoản! Nếu cần thay đổi, vui lòng lập Phụ lục điều chỉnh mới.');
        }

        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'parent_contract_id' => ['nullable', 'exists:contracts,id'],
            'contract_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('contracts', 'contract_code')->ignore($contract->id),
            ],
            'contract_type' => ['required', 'string', 'max:100'],
            'position_title' => ['nullable', 'string', 'max:120'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'promote_to_role' => ['nullable', Rule::in(['', 'employee', 'manager', 'hr_staff'])],
            'signing_method' => ['required', Rule::in(array_keys(Contract::SIGNING_METHODS))],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'legal_version' => ['nullable', 'string', 'max:180'],
            'legal_basis_snapshot' => ['nullable', 'string', 'max:5000'],
        ], [
            'contract_code.required' => 'Vui lòng nhập số hợp đồng.',
            'contract_code.unique' => 'Số hợp đồng này đã tồn tại.',
            'end_date.after_or_equal' => 'Ngày hết hạn phải sau hoặc bằng ngày hiệu lực.',
        ]);

        $validated['contract_code'] = strtoupper(trim($validated['contract_code']));
        $validated['promote_to_role'] = $validated['promote_to_role'] ?: null;
        $validated['assign_as_dept_manager'] = $request->boolean('assign_as_dept_manager');
        if (!Schema::hasColumn('contracts', 'position_title')) {
            unset($validated['position_title'], $validated['department_id'], $validated['promote_to_role'], $validated['assign_as_dept_manager']);
        }

        if (Schema::hasColumn('contracts', 'clauses_snapshot') && $request->has('clause_titles')) {
            $titles = $request->input('clause_titles', []);
            $contents = $request->input('clause_contents', []);
            $clauses = [];
            foreach ($titles as $idx => $title) {
                $t = trim((string) $title);
                $c = trim((string) ($contents[$idx] ?? ''));
                if ($t === '' && $c === '') {
                    continue;
                }
                $clauses[] = [
                    'title' => $t !== '' ? $t : ('ĐIỀU ' . (count($clauses) + 1)),
                    'content' => $c,
                ];
            }
            if (!empty($clauses)) {
                $validated['clauses_snapshot'] = $clauses;
            }
        }

        $contract->update($validated);

        ActivityLog::record(
            'Hợp đồng',
            'Cập nhật Bản nháp Hợp đồng',
            'Đã chỉnh sửa bản nháp hợp đồng [' . $contract->contract_code . '].'
        );

        return redirect()
            ->route('admin.contracts.show', $contract->id)
            ->with('success', 'Đã cập nhật bản nháp hợp đồng "' . $contract->contract_code . '" thành công!');
    }

    /**
     * Đồng bộ lại điều khoản của Hợp đồng CHƯA KÝ theo Mẫu Luật mới nhất
     */
    public function syncTemplate(Request $request, Contract $contract)
    {
        if (!$contract->isEditable()) {
            return redirect()
                ->back()
                ->with('error', 'Hợp đồng này đã khóa bất biến, không thể nạp lại mẫu luật!');
        }

        $templateId = $request->input('document_template_id');
        $tpl = $templateId
            ? DocumentTemplate::where('type', 'contract')->find($templateId)
            : DocumentTemplate::defaultFor('contract');

        if (!$tpl) {
            return redirect()->back()->with('error', 'Không tìm thấy mẫu hợp đồng phù hợp.');
        }

        $contract->update([
            'document_template_id' => $tpl->exists ? $tpl->id : null,
            'legal_version' => $tpl->legal_version,
            'legal_basis_snapshot' => $tpl->legal_basis,
            'clauses_snapshot' => $tpl->clauses,
        ]);

        ActivityLog::record(
            'Hợp đồng',
            'Đồng bộ Mẫu Luật cho Hợp đồng',
            'Đã cập nhật bộ điều khoản hợp đồng [' . $contract->contract_code . '] theo mẫu [' . $tpl->code . '].'
        );

        return redirect()
            ->route('admin.contracts.edit', $contract->id)
            ->with('success', 'Đã nạp lại bộ điều khoản từ mẫu "' . $tpl->name . '"!');
    }

    /**
     * Chấm dứt Hợp đồng (Offboarding) — CHỈ GIÁM ĐỐC / ĐẠI DIỆN BÊN A (admin)
     */
    public function terminate(Request $request, Contract $contract)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Chỉ Giám đốc / Đại diện Bên A mới có thẩm quyền chấm dứt Hợp đồng lao động.');
        }

        if ($contract->status !== 'active') {
            return redirect()->back()->with('error', 'Chỉ có thể chấm dứt Hợp đồng đang có hiệu lực.');
        }

        $contract->update([
            'status' => 'terminated',
            'terminated_at' => now()->toDateString(),
            'termination_reason' => $request->input('termination_reason', 'Chấm dứt hợp đồng lao động theo nguyện vọng / quyết định nghỉ việc.'),
        ]);

        $unreturnedWarning = '';
        if ($contract->employee) {
            $contract->employee->update(['status' => 'resigned']);

            User::where('employee_id', $contract->employee->id)
                ->where('role', '!=', 'admin')
                ->update(['is_active' => false]);

            if (Schema::hasTable('assets')) {
                $unreturnedAssets = Asset::where('employee_id', $contract->employee->id)
                    ->where('status', 'assigned')
                    ->get();

                if ($unreturnedAssets->isNotEmpty()) {
                    $assetList = $unreturnedAssets
                        ->map(fn ($a) => '[' . $a->asset_code . '] ' . $a->name)
                        ->implode(', ');
                    $unreturnedWarning = 'LƯU Ý BÀN GIAO TÀI SẢN (OFFBOARDING): Nhân sự "' . $contract->employee->full_name . '" hiện vẫn đang giữ ' . $unreturnedAssets->count() . ' thiết bị công ty chưa thu hồi: ' . $assetList . '. Vui lòng vào mục Tài sản & Thiết bị để thu hồi về kho!';
                }
            }
        }

        ActivityLog::record(
            'Hợp đồng',
            'Chấm dứt Hợp đồng (Offboarding)',
            'Giám đốc đã chấm dứt hợp đồng [' . $contract->contract_code . '] của nhân sự ' . ($contract->employee->full_name ?? 'N/A') . ' và khóa tài khoản nội bộ.' . ($unreturnedWarning ? ' (Cảnh báo: Còn tài sản chưa thu hồi)' : '')
        );

        $redirect = redirect()
            ->back()
            ->with('success', 'Đã chấm dứt hợp đồng "' . $contract->contract_code . '", chuyển trạng thái nhân sự "' . ($contract->employee->full_name ?? '') . '" sang Đã nghỉ việc và tự động khóa tài khoản đăng nhập!');

        if ($unreturnedWarning !== '') {
            $redirect->with('warning', $unreturnedWarning);
        }

        return $redirect;
    }

    /**
     * Xóa mềm Hợp đồng — CHỈ CHO XÓA BẢN NHÁP CHƯA KÝ!
     */
    public function destroy(Contract $contract)
    {
        if (!$contract->canDelete()) {
            return redirect()
                ->back()
                ->with('error', 'Không thể xóa hợp đồng đã gửi ký hoặc đã có hiệu lực pháp lý! Chỉ được xóa các Bản nháp chưa ký.');
        }

        $code = $contract->contract_code;
        $contract->delete();

        ActivityLog::record(
            'Hợp đồng',
            'Xóa Bản nháp Hợp đồng',
            'Đã xóa bản nháp hợp đồng [' . $code . '].'
        );

        return redirect()
            ->route('admin.contracts.index')
            ->with('success', 'Đã xóa bản nháp hợp đồng "' . $code . '"!');
    }

    /**
     * Đồng bộ tự động 4 bảng (employees, departments, users, hr_proposals) khi Hợp đồng / Phụ lục có hiệu lực
     */
    private function activateAndSyncEmployee(Contract $contract): void
    {
        $isAddendum = str_contains(mb_strtolower($contract->contract_type), 'phụ lục');

        if (!$isAddendum) {
            Contract::where('employee_id', $contract->employee_id)
                ->where('id', '!=', $contract->id)
                ->where('status', 'active')
                ->where('contract_type', 'not like', '%Phụ lục%')
                ->update(['status' => 'expired']);
        }

        $employee = Employee::find($contract->employee_id);
        if ($employee) {
            $empUpdate = ['base_salary' => $contract->base_salary];
            if (!empty($contract->position_title)) {
                $empUpdate['position_title'] = $contract->position_title;
            }
            if (!empty($contract->department_id)) {
                $empUpdate['department_id'] = $contract->department_id;
            }
            if (!$isAddendum) {
                $empUpdate['contract_type'] = $contract->contract_type;
                $empUpdate['status'] = str_contains(mb_strtolower($contract->contract_type), 'thử việc') ? 'probation' : 'active';
            }
            $employee->update($empUpdate);

            $targetDeptId = $contract->department_id ?: $employee->department_id;
            if ($contract->assign_as_dept_manager && $targetDeptId) {
                Department::where('id', $targetDeptId)->update(['manager_name' => $employee->full_name]);
                ActivityLog::record(
                    'Nhân sự',
                    'Tự động Bổ nhiệm Trưởng phòng',
                    'Đã tự động cập nhật ' . $employee->full_name . ' làm Trưởng phòng ban theo văn bản [' . $contract->contract_code . '].'
                );
            }

            if (!empty($contract->promote_to_role)) {
                $updated = User::where('employee_id', $employee->id)
                    ->where('role', '!=', 'admin')
                    ->update(['role' => $contract->promote_to_role]);

                if ($updated > 0) {
                    ActivityLog::record(
                        'Hệ thống',
                        'Tự động Nâng quyền RBAC',
                        'Đã tự động nâng quyền tài khoản của ' . $employee->full_name . ' sang vai trò "' . $contract->promote_to_role . '" theo văn bản [' . $contract->contract_code . '].'
                    );
                }
            }
        }

        if ($contract->hr_proposal_id && Schema::hasTable('hr_proposals')) {
            HrProposal::where('id', $contract->hr_proposal_id)->update(['status' => 'completed']);
        }
    }

    /**
     * Gửi Email thông báo Hợp đồng thật qua Gmail SMTP (an toàn try/catch)
     */
    private function notifyEmployeeEmail(Contract $contract, string $event): string
    {
        $contract->loadMissing('employee');
        $email = $contract->employee?->email;
        if (!$email) {
            return '';
        }

        try {
            $actionUrl = route('client.portal.contract', $contract->id);
            Mail::to($email)->send(new ContractNotificationMail($contract, $event, $actionUrl));
            return ' (Đã gửi Email thông báo tới ' . $email . ')';
        } catch (\Throwable $e) {
            Log::warning('Không gửi được Email thông báo Hợp đồng: ' . $e->getMessage());
            return '';
        }
    }
}
