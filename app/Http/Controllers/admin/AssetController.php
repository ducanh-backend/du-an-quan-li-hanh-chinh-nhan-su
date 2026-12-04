<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    /**
     * Danh sách Tài sản & Thiết bị Văn phòng
     */
    public function index(Request $request)
    {
        $query = Asset::with(['employee.department']);

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('asset_code', 'like', "%{$keyword}%")
                  ->orWhere('name', 'like', "%{$keyword}%")
                  ->orWhere('serial_number', 'like', "%{$keyword}%")
                  ->orWhereHas('employee', function ($empQ) use ($keyword) {
                      $empQ->where('full_name', 'like', "%{$keyword}%")
                           ->orWhere('employee_code', 'like', "%{$keyword}%");
                  });
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $assets = $query->latest()->paginate($perPage)->withQueryString();

        $availableCount = Asset::where('status', 'available')->count();
        $assignedCount = Asset::where('status', 'assigned')->count();
        $activeEmployees = Employee::with('department')
            ->whereIn('status', ['active', 'probation'])
            ->orderBy('full_name')
            ->get();

        return view('admin.assets.index', compact(
            'assets',
            'availableCount',
            'assignedCount',
            'activeEmployees'
        ));
    }

    /**
     * Form nhập Tài sản / Thiết bị mới vào kho
     */
    public function create()
    {
        $employees = Employee::with('department')
            ->whereIn('status', ['active', 'probation'])
            ->orderBy('full_name')
            ->get();

        $nextNum = Asset::withTrashed()->count() + 1;
        $suggestedCode = 'TS-' . date('Y') . '-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);

        return view('admin.assets.create', compact('employees', 'suggestedCode'));
    }

    /**
     * Lưu Tài sản mới
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'asset_code' => ['required', 'string', 'max:30', 'unique:assets,asset_code'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(array_keys(Asset::STATUS_LABELS))],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'asset_code.required' => 'Vui lòng nhập mã tài sản.',
            'asset_code.unique' => 'Mã tài sản này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên thiết bị / tài sản.',
        ]);

        $validated['asset_code'] = strtoupper(trim($validated['asset_code']));
        $validated['purchase_price'] = $validated['purchase_price'] ?? 0;

        if (!empty($validated['employee_id'])) {
            $validated['status'] = 'assigned';
            $validated['assigned_at'] = now()->toDateString();
        } else {
            if ($validated['status'] === 'assigned') {
                $validated['status'] = 'available';
            }
            $validated['employee_id'] = null;
            $validated['assigned_at'] = null;
        }

        $asset = Asset::create($validated);

        ActivityLog::record(
            'Tài sản',
            'Nhập kho Tài sản',
            'Đã thêm thiết bị [' . $asset->asset_code . '] ' . $asset->name . ' (' . $asset->status_label . ').'
        );

        return redirect()
            ->route('admin.assets.index')
            ->with('success', 'Đã thêm tài sản "' . $asset->asset_code . ' — ' . $asset->name . '" thành công!');
    }

    /**
     * Form cập nhật thông tin Tài sản
     */
    public function edit(Asset $asset)
    {
        $employees = Employee::with('department')
            ->orderBy('full_name')
            ->get();

        return view('admin.assets.edit', compact('asset', 'employees'));
    }

    /**
     * Cập nhật Tài sản
     */
    public function update(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'asset_code' => ['required', 'string', 'max:30', Rule::unique('assets', 'asset_code')->ignore($asset->id)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(array_keys(Asset::STATUS_LABELS))],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'asset_code.required' => 'Vui lòng nhập mã tài sản.',
            'asset_code.unique' => 'Mã tài sản này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên thiết bị / tài sản.',
        ]);

        $validated['asset_code'] = strtoupper(trim($validated['asset_code']));
        $validated['purchase_price'] = $validated['purchase_price'] ?? 0;

        if (!empty($validated['employee_id']) && $validated['status'] === 'assigned') {
            $validated['assigned_at'] = $asset->employee_id == $validated['employee_id']
                ? ($asset->assigned_at ?? now()->toDateString())
                : now()->toDateString();
        } else {
            if ($validated['status'] === 'assigned' && empty($validated['employee_id'])) {
                $validated['status'] = 'available';
            }
            if ($validated['status'] !== 'assigned') {
                $validated['employee_id'] = null;
                $validated['assigned_at'] = null;
            }
        }

        $asset->update($validated);

        ActivityLog::record(
            'Tài sản',
            'Cập nhật Tài sản',
            'Đã cập nhật thông tin thiết bị [' . $asset->asset_code . '] ' . $asset->name . '.'
        );

        return redirect()
            ->route('admin.assets.index')
            ->with('success', 'Đã cập nhật tài sản "' . $asset->asset_code . '" thành công!');
    }

    /**
     * Cấp phát nhanh Tài sản cho Nhân sự (1-click Assign)
     */
    public function assign(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
        ], [
            'employee_id.required' => 'Vui lòng chọn nhân sự nhận thiết bị.',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);

        $asset->update([
            'employee_id' => $employee->id,
            'status' => 'assigned',
            'assigned_at' => now()->toDateString(),
        ]);

        ActivityLog::record(
            'Tài sản',
            'Cấp phát Tài sản',
            'Đã cấp phát thiết bị [' . $asset->asset_code . '] ' . $asset->name . ' cho nhân sự [' . $employee->employee_code . '] ' . $employee->full_name . '.'
        );

        return redirect()
            ->back()
            ->with('success', 'Đã cấp phát "' . $asset->name . '" cho nhân sự ' . $employee->full_name . '!');
    }

    /**
     * Thu hồi Tài sản về kho (1-click Return)
     */
    public function returnAsset(Asset $asset)
    {
        $oldHolder = $asset->employee ? ('[' . $asset->employee->employee_code . '] ' . $asset->employee->full_name) : 'nhân sự';

        $asset->update([
            'employee_id' => null,
            'status' => 'available',
            'assigned_at' => null,
        ]);

        ActivityLog::record(
            'Tài sản',
            'Thu hồi Tài sản',
            'Đã thu hồi thiết bị [' . $asset->asset_code . '] ' . $asset->name . ' từ ' . $oldHolder . ' về kho sẵn sàng.'
        );

        return redirect()
            ->back()
            ->with('success', 'Đã thu hồi thiết bị "' . $asset->asset_code . ' — ' . $asset->name . '" về kho sẵn sàng!');
    }

    /**
     * Xóa mềm Tài sản
     */
    public function destroy(Asset $asset)
    {
        if ($asset->status === 'assigned' && $asset->employee_id) {
            return redirect()
                ->back()
                ->with('error', 'Không thể xóa tài sản đang cấp phát cho nhân sự! Vui lòng bấm "Thu hồi về kho" trước.');
        }

        $code = $asset->asset_code;
        $name = $asset->name;
        $asset->delete();

        ActivityLog::record(
            'Tài sản',
            'Xóa mềm Tài sản',
            'Đã xóa thiết bị [' . $code . '] ' . $name . ' khỏi danh sách kho.'
        );

        return redirect()
            ->route('admin.assets.index')
            ->with('success', 'Đã xóa tài sản "' . $code . '" khỏi danh sách hiển thị!');
    }
}
