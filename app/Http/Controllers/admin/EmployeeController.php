<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Department;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
   
    public function index(Request $request)
    {
        $query = Employee::with('department');

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('employee_code', 'like', "%{$keyword}%")
                  ->orWhere('full_name', 'like', "%{$keyword}%")
                  ->orWhere('email', 'like', "%{$keyword}%")
                  ->orWhere('phone', 'like', "%{$keyword}%")
                  ->orWhere('position_title', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('hire_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('hire_date', '<=', $request->to_date);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $employees = $query->latest()->paginate($perPage)->withQueryString();
        $departments = Department::orderBy('name')->get();

        return view('admin.employees.index', compact('employees', 'departments'));
    }

    public function create()
    {
        $departments = Department::where('is_active', true)->orderBy('name')->get();

        $nextNumber = Employee::withTrashed()->count() + 1;
        $suggestedCode = 'NV' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        return view('admin.employees.create', compact('departments', 'suggestedCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:20', 'unique:employees,employee_code'],
            'full_name' => ['required', 'string', 'max:120'],
            'department_id' => ['required', 'exists:departments,id'],
            'position_title' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['Nam', 'Nữ', 'Khác'])],
            'date_of_birth' => ['nullable', 'date'],
            'identity_number' => ['nullable', 'string', 'max:25'],
            'email' => ['required', 'email', 'max:150', 'unique:employees,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:255'],
            'contract_type' => ['required', 'string', 'max:100'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'hire_date' => ['required', 'date'],
            'status' => ['required', Rule::in(array_keys(Employee::STATUS_LABELS))],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'employee_code.required' => 'Vui lòng nhập mã nhân viên.',
            'employee_code.unique' => 'Mã nhân viên này đã tồn tại.',
            'full_name.required' => 'Vui lòng nhập họ và tên nhân viên.',
            'department_id.required' => 'Vui lòng chọn phòng ban trực thuộc.',
            'department_id.exists' => 'Phòng ban đã chọn không hợp lệ.',
            'position_title.required' => 'Vui lòng nhập chức vụ.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng cho nhân sự khác.',
            'base_salary.required' => 'Vui lòng nhập mức lương cơ bản.',
            'base_salary.numeric' => 'Mức lương cơ bản phải là số.',
            'hire_date.required' => 'Vui lòng chọn ngày vào làm.',
            'avatar.image' => 'Tệp tải lên phải là hình ảnh.',
            'avatar.max' => 'Kích thước ảnh tối đa là 10MB.',
        ]);

        $validated['employee_code'] = strtoupper(trim($validated['employee_code']));
        $validated['slug'] = $this->generateUniqueSlug($validated['full_name'] . '-' . $validated['employee_code']);
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
            $uploadPath = public_path('uploads/employees');

            if (!File::exists($uploadPath)) {
                File::makeDirectory($uploadPath, 0755, true);
            }

            $file->move($uploadPath, $filename);
            $validated['avatar'] = 'uploads/employees/' . $filename;
        }

        $employee = Employee::create($validated);

        // Tự động khởi tạo Hợp đồng Lao động đầu tiên ngay khi tiếp nhận nhân sự mới
        $this->createInitialContractForEmployee($employee);

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Đã tiếp nhận hồ sơ nhân sự "' . $validated['full_name'] . '" (' . $validated['employee_code'] . ') và tự động lập hợp đồng lao động đầu tiên!');
    }

    public function show(Employee $employee)
    {
        // Nếu nhân sự cũ chưa có bản ghi hợp đồng nào thì tự động đồng bộ tạo hợp đồng ban đầu
        if ($employee->contracts()->count() === 0) {
            $this->createInitialContractForEmployee($employee);
        }

        $employee->load([
            'department',
            'contracts' => fn ($q) => $q->latest(),
            'leaveRequests' => fn ($q) => $q->latest(),
        ]);

        return view('admin.employees.show', compact('employee'));
    }

    public function edit(Employee $employee)
    {
        $departments = Department::orderBy('name')->get();

        return view('admin.employees.edit', compact('employee', 'departments'));
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'employee_code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('employees', 'employee_code')->ignore($employee->id),
            ],
            'full_name' => ['required', 'string', 'max:120'],
            'department_id' => ['required', 'exists:departments,id'],
            'position_title' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['Nam', 'Nữ', 'Khác'])],
            'date_of_birth' => ['nullable', 'date'],
            'identity_number' => ['nullable', 'string', 'max:25'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('employees', 'email')->ignore($employee->id),
            ],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:255'],
            'contract_type' => ['required', 'string', 'max:100'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'hire_date' => ['required', 'date'],
            'status' => ['required', Rule::in(array_keys(Employee::STATUS_LABELS))],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'employee_code.required' => 'Vui lòng nhập mã nhân viên.',
            'employee_code.unique' => 'Mã nhân viên này đã tồn tại.',
            'full_name.required' => 'Vui lòng nhập họ và tên nhân viên.',
            'department_id.required' => 'Vui lòng chọn phòng ban trực thuộc.',
            'position_title.required' => 'Vui lòng nhập chức vụ.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng cho nhân sự khác.',
            'base_salary.required' => 'Vui lòng nhập mức lương cơ bản.',
            'hire_date.required' => 'Vui lòng chọn ngày vào làm.',
            'avatar.image' => 'Tệp tải lên phải là hình ảnh.',
            'avatar.max' => 'Kích thước ảnh tối đa là 10MB.',
        ]);

        $validated['employee_code'] = strtoupper(trim($validated['employee_code']));
        $validated['slug'] = $this->generateUniqueSlug($validated['full_name'] . '-' . $validated['employee_code'], $employee->id);
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('avatar')) {
            if ($employee->avatar && File::exists(public_path($employee->avatar))) {
                File::delete(public_path($employee->avatar));
            }

            $file = $request->file('avatar');
            $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
            $uploadPath = public_path('uploads/employees');

            if (!File::exists($uploadPath)) {
                File::makeDirectory($uploadPath, 0755, true);
            }

            $file->move($uploadPath, $filename);
            $validated['avatar'] = 'uploads/employees/' . $filename;
        }

        $employee->update($validated);

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Đã cập nhật hồ sơ nhân sự "' . $employee->full_name . '" thành công!');
    }

    public function destroy(Employee $employee)
    {
        // Xóa mềm (SoftDelete): Chỉ ẩn khỏi giao diện và giữ nguyên hồ sơ + ảnh thẻ trong Database
        $fullName = $employee->full_name;
        $code = $employee->employee_code;
        $employee->delete();

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Đã xóa hồ sơ nhân sự "' . $fullName . '" (' . $code . ') khỏi danh sách hiển thị!');
    }

    private function generateUniqueSlug(string $text, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($text) ?: 'nhan-su';
        $slug = $baseSlug;
        $counter = 1;

        while (
            Employee::withTrashed()->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return $slug;
    }

    /**
     * Tự động khởi tạo bản ghi Hợp đồng đầu tiên từ thông tin Tiếp nhận Nhân sự
     */
    private function createInitialContractForEmployee(Employee $employee): Contract
    {
        $startDate = $employee->hire_date ? Carbon::parse($employee->hire_date) : now();
        $endDate = match ($employee->contract_type) {
            'Thử việc 2 tháng' => $startDate->copy()->addMonths(2),
            'Hợp đồng 1 năm' => $startDate->copy()->addYear(),
            'Hợp đồng 3 năm' => $startDate->copy()->addYears(3),
            default => null, // Không xác định thời hạn
        };

        $nextNumber = Contract::withTrashed()->count() + 1;
        $contractCode = 'HD-' . $startDate->format('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        while (Contract::withTrashed()->where('contract_code', $contractCode)->exists()) {
            $nextNumber++;
            $contractCode = 'HD-' . $startDate->format('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        }

        $contractStatus = $employee->status === 'resigned' ? 'terminated' : 'draft';

        return Contract::create([
            'employee_id' => $employee->id,
            'contract_code' => $contractCode,
            'contract_type' => $employee->contract_type ?: 'Hợp đồng 1 năm',
            'base_salary' => $employee->base_salary ?? 0,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate ? $endDate->toDateString() : null,
            'status' => $contractStatus,
            'signing_method' => 'paper',
            'terminated_at' => $contractStatus === 'terminated' ? now()->toDateString() : null,
            'notes' => 'Bản nháp hợp đồng khởi tạo tự động khi tiếp nhận hồ sơ nhân sự. Vui lòng in bản giấy ký tươi hoặc gửi ký điện tử.',
        ]);
    }
}
