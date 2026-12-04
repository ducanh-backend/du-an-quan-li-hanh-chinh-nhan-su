<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\MeetingRoom;
use App\Models\RoomBooking;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MeetingRoomController extends Controller
{
    /**
     * Danh mục Phòng họp & Theo dõi Lịch đặt phòng toàn Công ty
     */
    public function index(Request $request)
    {
        $rooms = MeetingRoom::withCount(['bookings as upcoming_bookings_count' => function ($q) {
            $q->where('status', 'approved')->whereDate('booking_date', '>=', now()->toDateString());
        }])->orderBy('code')->get();

        $bookingQuery = RoomBooking::with(['room', 'user', 'employee']);

        if ($request->filled('room_id')) {
            $bookingQuery->where('meeting_room_id', $request->room_id);
        }

        if ($request->filled('booking_date')) {
            $bookingQuery->whereDate('booking_date', $request->booking_date);
        }

        if ($request->filled('status')) {
            $bookingQuery->where('status', $request->status);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $bookings = $bookingQuery
            ->orderByDesc('booking_date')
            ->orderBy('start_time')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.meeting_rooms.index', compact('rooms', 'bookings'));
    }

    /**
     * Form thêm Phòng họp mới
     */
    public function create()
    {
        $nextNum = MeetingRoom::withTrashed()->count() + 1;
        $suggestedCode = 'PH-' . str_pad((string) $nextNum, 2, '0', STR_PAD_LEFT);

        return view('admin.meeting_rooms.create', compact('suggestedCode'));
    }

    /**
     * Lưu Phòng họp mới
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:meeting_rooms,code'],
            'name' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:2', 'max:500'],
            'location' => ['nullable', 'string', 'max:150'],
            'equipments' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.required' => 'Vui lòng nhập mã phòng họp.',
            'code.unique' => 'Mã phòng họp này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên phòng họp.',
            'capacity.required' => 'Vui lòng nhập sức chứa phòng họp.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active', true);

        $room = MeetingRoom::create($validated);

        ActivityLog::record(
            'Phòng họp',
            'Thêm Phòng họp',
            'Đã thêm phòng họp [' . $room->code . '] ' . $room->name . ' (Sức chứa ' . $room->capacity . ' người).'
        );

        return redirect()
            ->route('admin.meeting-rooms.index')
            ->with('success', 'Đã thêm phòng họp "' . $room->name . '" thành công!');
    }

    /**
     * Form chỉnh sửa Phòng họp
     */
    public function edit(MeetingRoom $meetingRoom)
    {
        return view('admin.meeting_rooms.edit', compact('meetingRoom'));
    }

    /**
     * Cập nhật Phòng họp
     */
    public function update(Request $request, MeetingRoom $meetingRoom)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('meeting_rooms', 'code')->ignore($meetingRoom->id)],
            'name' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:2', 'max:500'],
            'location' => ['nullable', 'string', 'max:150'],
            'equipments' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.required' => 'Vui lòng nhập mã phòng họp.',
            'code.unique' => 'Mã phòng họp này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên phòng họp.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active');

        $meetingRoom->update($validated);

        ActivityLog::record(
            'Phòng họp',
            'Cập nhật Phòng họp',
            'Đã cập nhật phòng họp [' . $meetingRoom->code . '] ' . $meetingRoom->name . '.'
        );

        return redirect()
            ->route('admin.meeting-rooms.index')
            ->with('success', 'Đã cập nhật phòng họp "' . $meetingRoom->name . '" thành công!');
    }

    /**
     * Xóa mềm Phòng họp
     */
    public function destroy(MeetingRoom $meetingRoom)
    {
        $name = $meetingRoom->name;
        $code = $meetingRoom->code;
        $meetingRoom->delete();

        ActivityLog::record(
            'Phòng họp',
            'Xóa mềm Phòng họp',
            'Đã xóa phòng họp [' . $code . '] ' . $name . '.'
        );

        return redirect()
            ->route('admin.meeting-rooms.index')
            ->with('success', 'Đã xóa phòng họp "' . $name . '" khỏi danh sách!');
    }

    /**
     * Hành chính hủy một lịch đặt phòng
     */
    public function cancelBooking(RoomBooking $booking)
    {
        $booking->update(['status' => 'cancelled']);

        ActivityLog::record(
            'Phòng họp',
            'Hủy lịch Phòng họp',
            'Hành chính đã hủy lịch họp "' . $booking->title . '" tại ' . ($booking->room->name ?? 'Phòng họp') . ' ngày ' . optional($booking->booking_date)->format('d/m/Y') . '.'
        );

        return redirect()
            ->back()
            ->with('success', 'Đã hủy lịch đặt phòng "' . $booking->title . '"!');
    }
}
