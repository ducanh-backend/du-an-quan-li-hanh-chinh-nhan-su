<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DocumentTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocumentTemplateController extends Controller
{
    /**
     * Danh sách Mẫu Văn bản Pháp lý & Phiên bản Luật Lao động theo từng năm
     */
    public function index(Request $request)
    {
        $query = DocumentTemplate::withCount('contracts');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('keyword')) {
            $kw = trim($request->keyword);
            $query->where(function ($q) use ($kw) {
                $q->where('code', 'like', "%{$kw}%")
                  ->orWhere('name', 'like', "%{$kw}%")
                  ->orWhere('legal_version', 'like', "%{$kw}%");
            });
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $templates = $query->orderBy('type')->orderByDesc('is_default')->latest()->paginate($perPage)->withQueryString();

        return view('admin.document_templates.index', compact('templates'));
    }

    /**
     * Form tạo Mẫu Văn bản / Bộ Luật mới (VD: Mẫu HĐLĐ năm 2026)
     */
    public function create(Request $request)
    {
        $type = $request->query('type', 'contract');
        if (!array_key_exists($type, DocumentTemplate::TYPES)) {
            $type = 'contract';
        }

        $defaultData = $type === 'overtime'
            ? DocumentTemplate::defaultOvertimeTemplateData()
            : DocumentTemplate::defaultContractTemplateData();

        $nextNum = DocumentTemplate::withTrashed()->count() + 1;
        $suggestedCode = ($type === 'overtime' ? 'OT-VN-' : 'HDLD-VN-') . date('Y') . '-' . str_pad((string) $nextNum, 2, '0', STR_PAD_LEFT);

        return view('admin.document_templates.create', compact('type', 'defaultData', 'suggestedCode'));
    }

    /**
     * Lưu Mẫu Văn bản mới
     */
    public function store(Request $request)
    {
        $validated = $this->validateTemplate($request);
        $clauses = $this->extractClauses($request);

        if (empty($clauses)) {
            return back()->withInput()->with('error', 'Mẫu văn bản cần có ít nhất 1 điều khoản.');
        }

        $isDefault = $request->boolean('is_default');
        if ($isDefault) {
            DocumentTemplate::where('type', $validated['type'])->update(['is_default' => false]);
        }

        $template = DocumentTemplate::create([
            'code' => strtoupper(trim($validated['code'])),
            'type' => $validated['type'],
            'name' => $validated['name'],
            'legal_version' => $validated['legal_version'],
            'subtitle' => $validated['subtitle'],
            'legal_basis' => $validated['legal_basis'],
            'clauses' => $clauses,
            'is_default' => $isDefault,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::record(
            'Hệ thống',
            'Tạo Mẫu Văn bản Pháp lý',
            'Đã khởi tạo mẫu [' . $template->code . '] ' . $template->name . ' (' . $template->legal_version . ').'
        );

        return redirect()
            ->route('admin.document-templates.index')
            ->with('success', 'Đã tạo mẫu văn bản "' . $template->name . '" (' . count($clauses) . ' điều khoản) thành công!');
    }

    /**
     * Form chỉnh sửa Mẫu Văn bản & Điều khoản Luật
     */
    public function edit(DocumentTemplate $documentTemplate)
    {
        return view('admin.document_templates.edit', compact('documentTemplate'));
    }

    /**
     * Cập nhật Mẫu Văn bản (Không làm thay đổi Hợp đồng đã ký trước đó nhờ cơ chế Snapshot)
     */
    public function update(Request $request, DocumentTemplate $documentTemplate)
    {
        $validated = $this->validateTemplate($request, $documentTemplate->id);
        $clauses = $this->extractClauses($request);

        if (empty($clauses)) {
            return back()->withInput()->with('error', 'Mẫu văn bản cần có ít nhất 1 điều khoản.');
        }

        $isDefault = $request->boolean('is_default');
        if ($isDefault) {
            DocumentTemplate::where('type', $validated['type'])
                ->where('id', '!=', $documentTemplate->id)
                ->update(['is_default' => false]);
        }

        $documentTemplate->update([
            'code' => strtoupper(trim($validated['code'])),
            'type' => $validated['type'],
            'name' => $validated['name'],
            'legal_version' => $validated['legal_version'],
            'subtitle' => $validated['subtitle'],
            'legal_basis' => $validated['legal_basis'],
            'clauses' => $clauses,
            'is_default' => $isDefault,
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record(
            'Hệ thống',
            'Cập nhật Mẫu Luật Lao động',
            'Đã cập nhật mẫu [' . $documentTemplate->code . '] ' . $documentTemplate->name . ' (' . count($clauses) . ' điều khoản).'
        );

        return redirect()
            ->route('admin.document-templates.index')
            ->with('success', 'Đã cập nhật mẫu "' . $documentTemplate->name . '"! Các hợp đồng tạo mới sẽ áp dụng bộ điều khoản này, còn hợp đồng đã ký vẫn giữ nguyên bản gốc.');
    }

    /**
     * Nhân bản mẫu hiện có để tạo nhanh phiên bản Luật cho năm mới
     */
    public function duplicate(DocumentTemplate $documentTemplate)
    {
        $nextNum = DocumentTemplate::withTrashed()->count() + 1;
        $newCode = strtoupper(preg_replace('/-\d+$/', '', $documentTemplate->code)) . '-' . date('Y') . 'V' . $nextNum;

        $copy = DocumentTemplate::create([
            'code' => substr($newCode, 0, 40),
            'type' => $documentTemplate->type,
            'name' => $documentTemplate->name . ' (Bản sao ' . date('Y') . ')',
            'legal_version' => $documentTemplate->legal_version,
            'subtitle' => $documentTemplate->subtitle,
            'legal_basis' => $documentTemplate->legal_basis,
            'clauses' => $documentTemplate->clauses,
            'is_default' => false,
            'is_active' => true,
        ]);

        ActivityLog::record(
            'Hệ thống',
            'Nhân bản Mẫu Luật',
            'Đã nhân bản mẫu [' . $documentTemplate->code . '] thành phiên bản mới [' . $copy->code . '].'
        );

        return redirect()
            ->route('admin.document-templates.edit', $copy->id)
            ->with('success', 'Đã nhân bản thành công! Bạn có thể chỉnh sửa các điều khoản theo Luật mới và bật "Đặt làm mẫu mặc định".');
    }

    /**
     * Đặt làm Mẫu Mặc định áp dụng cho các hợp đồng/tờ trình tạo mới
     */
    public function setDefault(DocumentTemplate $documentTemplate)
    {
        DocumentTemplate::where('type', $documentTemplate->type)->update(['is_default' => false]);
        $documentTemplate->update(['is_default' => true, 'is_active' => true]);

        ActivityLog::record(
            'Hệ thống',
            'Đổi Mẫu Văn bản Mặc định',
            'Đã đặt mẫu [' . $documentTemplate->code . '] ' . $documentTemplate->name . ' làm mẫu mặc định.'
        );

        return redirect()
            ->back()
            ->with('success', 'Đã đặt "' . $documentTemplate->name . '" làm mẫu mặc định cho các văn bản tạo mới!');
    }

    /**
     * Xóa mềm Mẫu Văn bản
     */
    public function destroy(DocumentTemplate $documentTemplate)
    {
        if ($documentTemplate->is_default) {
            return redirect()
                ->back()
                ->with('error', 'Không thể xóa mẫu đang đặt làm Mặc định! Vui lòng đặt một mẫu khác làm mặc định trước.');
        }

        $code = $documentTemplate->code;
        $documentTemplate->delete();

        ActivityLog::record(
            'Hệ thống',
            'Xóa mềm Mẫu Văn bản',
            'Đã xóa mẫu văn bản [' . $code . '].'
        );

        return redirect()
            ->route('admin.document-templates.index')
            ->with('success', 'Đã xóa mẫu văn bản "' . $code . '"!');
    }

    private function validateTemplate(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('document_templates', 'code')->ignore($ignoreId),
            ],
            'type' => ['required', Rule::in(array_keys(DocumentTemplate::TYPES))],
            'name' => ['required', 'string', 'max:180'],
            'legal_version' => ['nullable', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'legal_basis' => ['nullable', 'string', 'max:5000'],
        ], [
            'code.required' => 'Vui lòng nhập mã mẫu văn bản.',
            'code.unique' => 'Mã mẫu văn bản này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên mẫu văn bản.',
        ]);
    }

    private function extractClauses(Request $request): array
    {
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

        return $clauses;
    }
}
