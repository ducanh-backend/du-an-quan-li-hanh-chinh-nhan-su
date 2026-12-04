<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use ZipArchive;

class AttendanceController extends Controller
{
    /**
     * Bảng theo dõi Chấm công hàng ngày (Xem dữ liệu nhân viên tự chấm công & hỗ trợ điều chỉnh công)
     */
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

    /**
     * Xuất trực tiếp ra file chuẩn Microsoft Excel (.xlsx) theo Tháng và Năm đã chọn
     */
    public function exportExcel(Request $request)
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        if ($month < 1 || $month > 12) {
            $month = now()->month;
        }
        if ($year < 2000 || $year > 2100) {
            $year = now()->year;
        }

        $monthDate = Carbon::createFromDate($year, $month, 1);
        $startOfMonth = $monthDate->copy()->startOfMonth()->toDateString();
        $endOfMonth = $monthDate->copy()->endOfMonth()->toDateString();

        $employees = Employee::with(['department'])
            ->orderBy('department_id')
            ->orderBy('employee_code')
            ->get();

        $company = CompanySetting::current();
        $rows = [];
        // Dòng 1: Tiêu đề bảng tổng hợp
        $rows[] = [
            'BẢNG TỔNG HỢP CHẤM CÔNG NHÂN SỰ THÁNG ' . sprintf('%02d/%d', $month, $year) . ' — ' . mb_strtoupper($company->company_name),
        ];
        // Dòng 2: Thông tin ngày xuất
        $rows[] = [
            'Ngày xuất báo cáo: ' . now()->format('d/m/Y H:i') . ' — Đơn vị lập: ' . $company->hr_department_name,
        ];
        // Dòng 3: Dòng trống
        $rows[] = [];
        // Dòng 4: Header các cột
        $rows[] = [
            'STT',
            'Mã NV',
            'Họ và tên Nhân sự',
            'Phòng ban',
            'Chức vụ',
            'Loại Hợp đồng',
            'Mức lương Hợp đồng (VNĐ)',
            'Trạng thái',
            'Số ngày đi làm',
            'Tổng giờ làm',
            'Tổng giờ OT đã ký duyệt',
            'Số lần đi muộn',
            'Nghỉ phép hưởng lương',
            'Nghỉ không lương / Vắng',
            'Tổng công hưởng lương',
        ];

        $stt = 1;
        foreach ($employees as $emp) {
            $empAttendances = Attendance::where('employee_id', $emp->id)
                ->whereYear('work_date', $year)
                ->whereMonth('work_date', $month)
                ->get();

            $workedDays = $empAttendances->whereIn('status', ['present', 'late'])->count();
            $totalHours = (float) $empAttendances->sum('work_hours');
            $lateCount = $empAttendances->where('status', 'late')->count();
            $absentAttDays = $empAttendances->where('status', 'absent')->count();

            // Tổng số giờ OT đã được cả Trưởng bộ phận VÀ Phòng Hành chính ký duyệt trong tháng
            $approvedOtHours = (float) OvertimeRequest::where('employee_id', $emp->id)
                ->whereYear('ot_date', $year)
                ->whereMonth('ot_date', $month)
                ->where('manager_status', 'approved')
                ->where('hr_status', 'approved')
                ->sum('total_hours');

            $approvedLeaves = LeaveRequest::where('employee_id', $emp->id)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $endOfMonth)
                ->whereDate('end_date', '>=', $startOfMonth)
                ->get();

            $paidLeaveDays = 0;
            $unpaidLeaveDays = 0;

            foreach ($approvedLeaves as $leave) {
                if (in_array($leave->leave_session ?? 'full_day', ['morning', 'afternoon'], true) || (float) $leave->total_days === 0.5) {
                    $daysInMonth = 0.5;
                } else {
                    $s = Carbon::parse($leave->start_date)->max(Carbon::parse($startOfMonth));
                    $e = Carbon::parse($leave->end_date)->min(Carbon::parse($endOfMonth));
                    $daysInMonth = $s->diffInDays($e) + 1;
                }

                if ($leave->leave_type === 'Nghỉ việc riêng') {
                    $unpaidLeaveDays += $daysInMonth;
                } else {
                    $paidLeaveDays += $daysInMonth;
                }
            }

            $totalUnpaidOrAbsent = $unpaidLeaveDays + $absentAttDays;
            $totalPaidStandardDays = $workedDays + $paidLeaveDays;

            $rows[] = [
                $stt++,
                $emp->employee_code,
                $emp->full_name,
                $emp->department->name ?? 'Chưa phân phòng',
                $emp->position_title,
                $emp->contract_type,
                (float) $emp->base_salary,
                $emp->status_label,
                $workedDays,
                $totalHours,
                $approvedOtHours,
                $lateCount,
                $paidLeaveDays,
                $totalUnpaidOrAbsent,
                $totalPaidStandardDays,
            ];
        }

        $fileName = sprintf('Bang_Cham_Cong_Thang_%02d_%d.xlsx', $month, $year);
        $tempFile = $this->generateXlsxFile($rows, sprintf('Thang_%02d_%d', $month, $year));

        ActivityLog::record(
            'Chấm công',
            'Xuất Excel Bảng công',
            'Đã xuất file Microsoft Excel chốt công tháng ' . sprintf('%02d/%d', $month, $year) . ' (' . $employees->count() . ' nhân sự).'
        );

        return response()->download($tempFile, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Đóng gói dữ liệu mảng 2 chiều thành file chuẩn Microsoft Excel OpenXML (.xlsx)
     */
    private function generateXlsxFile(array $rows, string $sheetName = 'BangChamCong'): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'hrm_xlsx_') . '.xlsx';
        $zip = new ZipArchive();
        $zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        // 1. [Content_Types].xml
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>');

        // 2. _rels/.rels
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        // 3. xl/_rels/workbook.xml.rels
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

        // 4. xl/workbook.xml
        $safeSheetName = htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="' . $safeSheetName . '" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>');

        // 5. xl/styles.xml (Định dạng Tiêu đề lớn, Header nền xanh #0062B1 chữ trắng, và ô dữ liệu kẻ khung)
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="3">
        <font><sz val="11"/><name val="Arial"/></font>
        <font><b/><sz val="13"/><color rgb="FF0062B1"/><name val="Arial"/></font>
        <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>
    </fonts>
    <fills count="3">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF0062B1"/><bgColor indexed="64"/></patternFill></fill>
    </fills>
    <borders count="2">
        <border><left/><right/><top/><bottom/><diagonal/></border>
        <border>
            <left style="thin"><color rgb="FFD1D5DB"/></left>
            <right style="thin"><color rgb="FFD1D5DB"/></right>
            <top style="thin"><color rgb="FFD1D5DB"/></top>
            <bottom style="thin"><color rgb="FFD1D5DB"/></bottom>
            <diagonal/>
        </border>
    </borders>
    <cellStyleXfs count="1">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    </cellStyleXfs>
    <cellXfs count="4">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>
    </cellXfs>
</styleSheet>');

        // 6. xl/worksheets/sheet1.xml
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
        $sheetXml .= '<cols>
            <col min="1" max="1" width="8" customWidth="1"/>
            <col min="2" max="2" width="12" customWidth="1"/>
            <col min="3" max="3" width="26" customWidth="1"/>
            <col min="4" max="5" width="22" customWidth="1"/>
            <col min="6" max="8" width="20" customWidth="1"/>
            <col min="9" max="14" width="22" customWidth="1"/>
        </cols>' . "\n";
        $sheetXml .= '<sheetData>' . "\n";

        foreach ($rows as $rowIndex => $rowValues) {
            $rNum = $rowIndex + 1;
            $sheetXml .= '<row r="' . $rNum . '">' . "\n";

            // Chọn style: Dòng 1 tiêu đề lớn (s=1), Dòng 4 Header bảng nền xanh chữ trắng (s=2), Các dòng dữ liệu từ dòng 5 (s=3)
            $styleIndex = 0;
            if ($rNum === 1) {
                $styleIndex = 1;
            } elseif ($rNum === 4) {
                $styleIndex = 2;
            } elseif ($rNum >= 5) {
                $styleIndex = 3;
            }

            foreach (array_values($rowValues) as $colIndex => $cellValue) {
                $colLetter = $this->columnIndexToLetter($colIndex);
                $cellRef = $colLetter . $rNum;

                if (is_int($cellValue) || is_float($cellValue)) {
                    $sheetXml .= '<c r="' . $cellRef . '" s="' . $styleIndex . '" t="n"><v>' . $cellValue . '</v></c>' . "\n";
                } else {
                    $escaped = htmlspecialchars((string) $cellValue, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $sheetXml .= '<c r="' . $cellRef . '" s="' . $styleIndex . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>' . "\n";
                }
            }

            $sheetXml .= '</row>' . "\n";
        }

        $sheetXml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return $tempPath;
    }

    private function columnIndexToLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr($index % 26 + 65) . $letter;
            $index = intdiv($index, 26) - 1;
        }
        return $letter;
    }

    /**
     * Form ghi nhận / bổ sung công (khi nhân viên quên bấm chấm công)
     */
    public function create(Request $request)
    {
        $employees = Employee::with('department')->whereIn('status', ['active', 'probation'])->orderBy('full_name')->get();
        $selectedEmployeeId = $request->query('employee_id');

        return view('admin.attendances.create', compact('employees', 'selectedEmployeeId'));
    }

    /**
     * Lưu hoặc cập nhật bản ghi chấm công trong ngày
     */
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

        $existing = Attendance::withTrashed()
            ->where('employee_id', $validated['employee_id'])
            ->whereDate('work_date', $validated['work_date'])
            ->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update([
                'check_in' => $validated['check_in'] ?? null,
                'check_out' => $validated['check_out'] ?? null,
                'work_hours' => $workHours,
                'status' => $validated['status'],
                'note' => $validated['note'] ?? null,
            ]);
        } else {
            Attendance::create([
                'employee_id' => $validated['employee_id'],
                'work_date' => $validated['work_date'],
                'check_in' => $validated['check_in'] ?? null,
                'check_out' => $validated['check_out'] ?? null,
                'work_hours' => $workHours,
                'status' => $validated['status'],
                'note' => $validated['note'] ?? null,
            ]);
        }

        return redirect()
            ->route('admin.attendances.index')
            ->with('success', 'Đã ghi nhận dữ liệu chấm công ngày ' . Carbon::parse($validated['work_date'])->format('d/m/Y') . ' thành công!');
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return redirect()
            ->route('admin.attendances.index')
            ->with('success', 'Đã xóa bản ghi chấm công khỏi danh sách hiển thị!');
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
