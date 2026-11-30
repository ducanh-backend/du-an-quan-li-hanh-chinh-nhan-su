<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    
    public function index(Request $request)
    {
        $query = Department::withCount('employees');

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('code', 'like', "%{$keyword}%")
                  ->orWhere('name', 'like', "%{$keyword}%")
                  ->orWhere('manager_name', 'like', "%{$keyword}%")
                  ->orWhere('phone', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', (bool) $request->is_active);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $departments = $query->orderBy('code')->paginate($perPage)->withQueryString();

        return view('admin.departments.index', compact('departments'));
    }

    public function create()
    {
        return view('admin.departments.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:150'],
            'manager_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.required' => 'Vui lòng nhập mã phòng ban.',
            'code.max' => 'Mã phòng ban không được vượt quá 20 ký tự.',
            'code.unique' => 'Mã phòng ban này đã tồn tại trong hệ thống.',
            'name.required' => 'Vui lòng nhập tên phòng ban.',
            'name.max' => 'Tên phòng ban không được vượt quá 150 ký tự.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['slug'] = $this->generateUniqueSlug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);

        Department::create($validated);

        return redirect()
            ->route('admin.departments.index')
            ->with('success', 'Đã thêm phòng ban "' . $validated['name'] . '" thành công!');
    }

    public function edit(Department $department)
    {
        return view('admin.departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('departments', 'code')->ignore($department->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'manager_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.required' => 'Vui lòng nhập mã phòng ban.',
            'code.max' => 'Mã phòng ban không được vượt quá 20 ký tự.',
            'code.unique' => 'Mã phòng ban này đã được sử dụng bởi phòng ban khác.',
            'name.required' => 'Vui lòng nhập tên phòng ban.',
            'name.max' => 'Tên phòng ban không được vượt quá 150 ký tự.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        if ($department->name !== $validated['name']) {
            $validated['slug'] = $this->generateUniqueSlug($validated['name'], $department->id);
        }
        $validated['is_active'] = $request->boolean('is_active');

        $department->update($validated);

        return redirect()
            ->route('admin.departments.index')
            ->with('success', 'Đã cập nhật phòng ban "' . $department->name . '" thành công!');
    }

    public function destroy(Department $department)
    {
        $employeeCount = $department->employees()->count();

        if ($employeeCount > 0) {
            return redirect()
                ->route('admin.departments.index')
                ->with('error', 'Không thể xóa phòng ban "' . $department->name . '" vì đang có ' . $employeeCount . ' nhân sự trực thuộc. Vui lòng điều chuyển hoặc xóa nhân sự trước!');
        }

        $name = $department->name;
        $department->delete();

        return redirect()
            ->route('admin.departments.index')
            ->with('success', 'Đã xóa phòng ban "' . $name . '" khỏi hệ thống!');
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'phong-ban';
        $slug = $baseSlug;
        $counter = 1;

        while (
            Department::withTrashed()->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return $slug;
    }
}
