<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{

    public function index(Request $request)
    {
        $query = Attendance::with(['employee.department']);

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->whereHas('employee', function ($empQuery) use ($keyword) {
                $empQuery->where('full_name', 'like', "%{$keyword}%")
                         ->orWhere('employee_code', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->whereHas('employee', function ($empQuery) use ($request) {
                $empQuery->where('department_id', $request->department_id);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('work_date')) {
            $query->whereDate('work_date', $request->work_date);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $attendances = $query->orderByDesc('work_date')->latest()->paginate($perPage)->withQueryString();
        $departments = Department::orderBy('name')->get();

        return view('admin.attendances.index', compact('attendances', 'departments'));
    }

    public function create(Request $request)
    {
        $employees = Employee::with('department')->whereIn('status', ['active', 'probation'])->orderBy('full_name')->get();
        $selectedEmployeeId = $request->query('employee_id');

        return view('admin.attendances.create', compact('employees', 'selectedEmployeeId'));
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'work_date' => ['required', 'date'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'status' => ['required', Rule::in(array_keys(Attendance::STATUS_LABELS))],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'employee_id.required' => 'Vui lòng chọn nhân sự.',
            'work_date.required' => 'Vui lòng chọn ngày chấm công.',
        ]);

        $workHours = $this->calculateWorkHours($validated['check_in'] ?? null, $validated['check_out'] ?? null);

        Attendance::updateOrCreate(
            [
                'employee_id' => $validated['employee_id'],
                'work_date' => $validated['work_date'],
            ],
            [
                'check_in' => $validated['check_in'] ?? null,
                'check_out' => $validated['check_out'] ?? null,
                'work_hours' => $workHours,
                'status' => $validated['status'],
                'note' => $validated['note'] ?? null,
            ]
        );

        return redirect()
            ->route('admin.attendances.index')
            ->with('success', 'Đã ghi nhận dữ liệu chấm công ngày ' . Carbon::parse($validated['work_date'])->format('d/m/Y') . ' thành công!');
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return redirect()
            ->route('admin.attendances.index')
            ->with('success', 'Đã xóa bản ghi chấm công!');
    }

    private function calculateWorkHours(?string $checkIn, ?string $checkOut): float
    {
        if (!$checkIn || !$checkOut) {
            return 0;
        }

        $in = Carbon::createFromFormat('H:i', substr($checkIn, 0, 5));
        $out = Carbon::createFromFormat('H:i', substr($checkOut, 0, 5));

        if ($out->lessThanOrEqualTo($in)) {
            return 0;
        }

        $minutes = $in->diffInMinutes($out);
        $hours = round($minutes / 60, 1);

        // Nếu làm cả ngày trên 6 tiếng thì trừ 1 tiếng nghỉ trưa
        return $hours > 6 ? max(0, $hours - 1) : $hours;
    }
}
