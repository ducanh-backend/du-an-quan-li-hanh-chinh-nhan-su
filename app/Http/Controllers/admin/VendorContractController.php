<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\VendorContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class VendorContractController extends Controller
{
    /**
     * Danh sách Hợp đồng Hành chính & Nhà cung cấp (Admin / Vendor Contracts)
     */
    public function index(Request $request)
    {
        $query = VendorContract::with(['creator', 'approver']);

        if ($request->filled('keyword')) {
            $kw = trim($request->keyword);
            $query->where(function ($q) use ($kw) {
                $q->where('contract_code', 'like', "%{$kw}%")
                  ->orWhere('title', 'like', "%{$kw}%")
                  ->orWhere('vendor_name', 'like', "%{$kw}%")
                  ->orWhere('vendor_tax_code', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->boolean('expiring_soon')) {
            $query->where('status', 'active')
                ->whereNotNull('end_date')
                ->whereDate('end_date', '>=', now()->toDateString())
                ->whereDate('end_date', '<=', now()->addDays(30)->toDateString());
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $vendorContracts = $query->latest()->paginate($perPage)->withQueryString();

        $activeCount = VendorContract::where('status', 'active')->count();
        $pendingApprovalCount = VendorContract::where('status', 'pending_approval')->count();
        $expiringSoonCount = VendorContract::where('status', 'active')
            ->whereNotNull('end_date')
            ->whereDate('end_date', '>=', now()->toDateString())
            ->whereDate('end_date', '<=', now()->addDays(30)->toDateString())
            ->count();
        $totalActiveValue = (float) VendorContract::where('status', 'active')->sum('contract_value');

        return view('admin.vendor_contracts.index', compact(
            'vendorContracts',
            'activeCount',
            'pendingApprovalCount',
            'expiringSoonCount',
            'totalActiveValue'
        ));
    }

    /**
     * Form lập Hợp đồng Hành chính & Nhà cung cấp mới
     */
    public function create()
    {
        $nextNum = VendorContract::withTrashed()->count() + 1;
        $suggestedCode = 'HDHC-' . date('Y') . '-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);

        return view('admin.vendor_contracts.create', compact('suggestedCode'));
    }

    /**
     * Lưu Hợp đồng Hành chính mới (Upload bản Scan PDF / Ảnh tối đa 15MB)
     */
    public function store(Request $request)
    {
        $validated = $this->validateVendorContract($request);
        $validated['contract_code'] = strtoupper(trim($validated['contract_code']));
        $validated['auto_renew'] = $request->boolean('auto_renew');
        $validated['remind_days_before'] = $validated['remind_days_before'] ?? 30;
        $validated['status'] = 'draft';
        $validated['created_by'] = Auth::id();

        if ($request->hasFile('attachment_file')) {
            $validated['attachment_path'] = $this->storeAttachment($request->file('attachment_file'), $validated['contract_code']);
        }
        unset($validated['attachment_file']);

        $vc = VendorContract::create($validated);

        ActivityLog::record(
            'Hợp đồng Hành chính',
            'Lập Hợp đồng Nhà cung cấp',
            'Đã lập hồ sơ [' . $vc->contract_code . '] ' . $vc->title . ' — Đối tác: ' . $vc->vendor_name . ' (' . $vc->formatted_value . ').'
        );

        return redirect()
            ->route('admin.vendor-contracts.show', $vc->id)
            ->with('success', 'Đã lưu bản nháp Hợp đồng Hành chính "' . $vc->contract_code . '"! Bạn có thể kiểm tra hồ sơ và bấm "Trình Giám đốc phê duyệt".');
    }

    /**
     * Xem chi tiết Hồ sơ Hợp đồng Hành chính & Nhà cung cấp
     */
    public function show(VendorContract $vendorContract)
    {
        $vendorContract->load(['creator', 'approver']);
        $company = CompanySetting::current();

        return view('admin.vendor_contracts.show', compact('vendorContract', 'company'));
    }

    /**
     * Form chỉnh sửa Hợp đồng Hành chính (chỉ khi còn Nháp hoặc Chờ duyệt)
     */
    public function edit(VendorContract $vendorContract)
    {
        if (!$vendorContract->isEditable()) {
            return redirect()
                ->route('admin.vendor-contracts.show', $vendorContract->id)
                ->with('error', 'Hợp đồng Hành chính đã có hiệu lực hoặc đã thanh lý không thể chỉnh sửa trực tiếp.');
        }

        return view('admin.vendor_contracts.edit', compact('vendorContract'));
    }

    /**
     * Cập nhật Hợp đồng Hành chính
     */
    public function update(Request $request, VendorContract $vendorContract)
    {
        if (!$vendorContract->isEditable()) {
            return redirect()
                ->route('admin.vendor-contracts.show', $vendorContract->id)
                ->with('error', 'Hợp đồng này đã được phê duyệt hiệu lực nên không thể chỉnh sửa!');
        }

        $validated = $this->validateVendorContract($request, $vendorContract->id);
        $validated['contract_code'] = strtoupper(trim($validated['contract_code']));
        $validated['auto_renew'] = $request->boolean('auto_renew');
        $validated['remind_days_before'] = $validated['remind_days_before'] ?? 30;

        if ($request->hasFile('attachment_file')) {
            $validated['attachment_path'] = $this->storeAttachment($request->file('attachment_file'), $validated['contract_code']);
        }
        unset($validated['attachment_file']);

        $vendorContract->update($validated);

        ActivityLog::record(
            'Hợp đồng Hành chính',
            'Cập nhật Hợp đồng NCC',
            'Đã cập nhật hồ sơ [' . $vendorContract->contract_code . '] ' . $vendorContract->title . '.'
        );

        return redirect()
            ->route('admin.vendor-contracts.show', $vendorContract->id)
            ->with('success', 'Đã cập nhật Hợp đồng Hành chính "' . $vendorContract->contract_code . '" thành công!');
    }

    /**
     * Chuyên viên Hành chính trình Giám đốc phê duyệt ngân sách & hiệu lực
     */
    public function submit(VendorContract $vendorContract)
    {
        if ($vendorContract->status !== 'draft') {
            return redirect()->back()->with('error', 'Chỉ có thể trình duyệt hợp đồng đang ở trạng thái Bản nháp.');
        }

        $vendorContract->update(['status' => 'pending_approval']);

        ActivityLog::record(
            'Hợp đồng Hành chính',
            'Trình duyệt Hợp đồng NCC',
            'Đã trình Giám đốc phê duyệt hợp đồng [' . $vendorContract->contract_code . '] (' . $vendorContract->formatted_value . ').'
        );

        return redirect()
            ->route('admin.vendor-contracts.show', $vendorContract->id)
            ->with('success', 'Đã trình Hợp đồng "' . $vendorContract->contract_code . '" lên Giám đốc phê duyệt!');
    }

    /**
     * Giám đốc (admin) phê duyệt hiệu lực Hợp đồng Hành chính
     */
    public function approve(VendorContract $vendorContract)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Chỉ Giám đốc mới có thẩm quyền phê duyệt Hợp đồng Hành chính & Nhà cung cấp.');
        }

        if (!in_array($vendorContract->status, ['draft', 'pending_approval'], true)) {
            return redirect()->back()->with('error', 'Hợp đồng này đã được duyệt hoặc thanh lý trước đó.');
        }

        $vendorContract->update([
            'status' => 'active',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        ActivityLog::record(
            'Hợp đồng Hành chính',
            'Giám đốc Phê duyệt Hợp đồng NCC',
            'Giám đốc đã phê duyệt hiệu lực hợp đồng [' . $vendorContract->contract_code . '] — ' . $vendorContract->vendor_name . ' (' . $vendorContract->formatted_value . ').'
        );

        return redirect()
            ->route('admin.vendor-contracts.show', $vendorContract->id)
            ->with('success', 'Đã phê duyệt hiệu lực Hợp đồng Hành chính "' . $vendorContract->contract_code . '"!');
    }

    /**
     * Giám đốc trả lại Bản nháp yêu cầu bổ sung hồ sơ
     */
    public function reject(Request $request, VendorContract $vendorContract)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403);
        }

        $reason = trim((string) $request->input('reject_reason', 'Vui lòng rà soát lại báo giá và điều khoản thanh toán.'));
        $newNotes = trim(($vendorContract->notes ? $vendorContract->notes . "\n" : '') . '[Giám đốc yêu cầu bổ sung - ' . now()->format('d/m/Y H:i') . ']: ' . $reason);

        $vendorContract->update([
            'status' => 'draft',
            'notes' => $newNotes,
        ]);

        ActivityLog::record(
            'Hợp đồng Hành chính',
            'Trả lại Hợp đồng NCC',
            'Giám đốc trả lại hợp đồng [' . $vendorContract->contract_code . '] yêu cầu bổ sung: ' . $reason
        );

        return redirect()
            ->route('admin.vendor-contracts.show', $vendorContract->id)
            ->with('warning', 'Đã trả lại hợp đồng "' . $vendorContract->contract_code . '" về Bản nháp để Chuyên viên Hành chính bổ sung.');
    }

    /**
     * Giám đốc thanh lý / chấm dứt Hợp đồng Hành chính
     */
    public function terminate(Request $request, VendorContract $vendorContract)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Chỉ Giám đốc mới có thẩm quyền thanh lý hợp đồng nhà cung cấp.');
        }

        $vendorContract->update([
            'status' => 'terminated',
            'terminated_at' => now()->toDateString(),
            'termination_reason' => $request->input('termination_reason', 'Hai bên thống nhất thanh lý / chấm dứt hợp đồng dịch vụ.'),
        ]);

        ActivityLog::record(
            'Hợp đồng Hành chính',
            'Thanh lý Hợp đồng NCC',
            'Đã thanh lý hợp đồng [' . $vendorContract->contract_code . '] với đối tác ' . $vendorContract->vendor_name . '.'
        );

        return redirect()
            ->route('admin.vendor-contracts.show', $vendorContract->id)
            ->with('success', 'Đã chuyển hợp đồng "' . $vendorContract->contract_code . '" sang trạng thái Đã thanh lý!');
    }

    /**
     * Xóa mềm Hợp đồng Hành chính (chỉ bản nháp)
     */
    public function destroy(VendorContract $vendorContract)
    {
        if ($vendorContract->status !== 'draft') {
            return redirect()->back()->with('error', 'Chỉ có thể xóa Hợp đồng Hành chính đang ở trạng thái Bản nháp!');
        }

        $code = $vendorContract->contract_code;
        $vendorContract->delete();

        ActivityLog::record(
            'Hợp đồng Hành chính',
            'Xóa Bản nháp Hợp đồng NCC',
            'Đã xóa bản nháp [' . $code . '].'
        );

        return redirect()
            ->route('admin.vendor-contracts.index')
            ->with('success', 'Đã xóa bản nháp hợp đồng "' . $code . '"!');
    }

    private function validateVendorContract(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'contract_code' => ['required', 'string', 'max:40', Rule::unique('vendor_contracts', 'contract_code')->ignore($ignoreId)],
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:100'],
            'vendor_name' => ['required', 'string', 'max:180'],
            'vendor_tax_code' => ['nullable', 'string', 'max:40'],
            'vendor_representative' => ['nullable', 'string', 'max:120'],
            'vendor_phone' => ['nullable', 'string', 'max:40'],
            'vendor_email' => ['nullable', 'email', 'max:120'],
            'vendor_address' => ['nullable', 'string', 'max:255'],
            'contract_value' => ['required', 'numeric', 'min:0'],
            'payment_cycle' => ['required', 'string', 'max:60'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'remind_days_before' => ['nullable', 'integer', 'min:1', 'max:365'],
            'attachment_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:15360'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ], [
            'contract_code.required' => 'Vui lòng nhập số hợp đồng hành chính.',
            'contract_code.unique' => 'Số hợp đồng này đã tồn tại.',
            'title.required' => 'Vui lòng nhập tên / nội dung hợp đồng.',
            'vendor_name.required' => 'Vui lòng nhập tên đơn vị đối tác / nhà cung cấp.',
            'end_date.after_or_equal' => 'Ngày hết hạn phải sau hoặc bằng ngày hiệu lực.',
            'attachment_file.mimes' => 'File đính kèm chỉ hỗ trợ PDF, JPG, PNG hoặc WEBP.',
            'attachment_file.max' => 'Dung lượng file đính kèm tối đa 15MB.',
        ]);
    }

    private function storeAttachment($file, string $contractCode): string
    {
        $uploadDir = public_path('uploads/vendor_contracts');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }
        $fileName = strtolower($contractCode) . '_' . time() . '.' . $file->getClientOriginalExtension();
        $file->move($uploadDir, $fileName);

        return 'uploads/vendor_contracts/' . $fileName;
    }
}
