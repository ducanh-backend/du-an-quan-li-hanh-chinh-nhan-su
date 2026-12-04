<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    /**
     * Danh sách Hoạt động & Thông báo Công ty (Admin đăng để hiện lên Cổng Nhân viên Client)
     */
    public function index(Request $request)
    {
        $query = Announcement::with('author')->withCount('comments');

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('summary', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $perPage = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $announcements = $query->latest()->paginate($perPage)->withQueryString();

        return view('admin.announcements.index', compact('announcements'));
    }

    public function create()
    {
        return view('admin.announcements.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(array_keys(Announcement::CATEGORIES))],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:10240'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề hoạt động / thông báo.',
            'category.required' => 'Vui lòng chọn chuyên mục.',
            'content.required' => 'Vui lòng nhập nội dung chi tiết.',
            'thumbnail.image' => 'Tệp tải lên phải là hình ảnh.',
            'thumbnail.max' => 'Kích thước ảnh bìa tối đa 10MB.',
        ]);

        $validated['slug'] = $this->generateUniqueSlug($validated['title']);
        $validated['author_id'] = Auth::id();
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
            $uploadPath = public_path('uploads/announcements');
            if (!File::exists($uploadPath)) {
                File::makeDirectory($uploadPath, 0755, true);
            }
            $file->move($uploadPath, $filename);
            $validated['thumbnail'] = 'uploads/announcements/' . $filename;
        }

        Announcement::create($validated);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Đã đăng bài hoạt động / thông báo "' . $validated['title'] . '" lên Cổng Nhân viên!');
    }

    public function edit(Announcement $announcement)
    {
        return view('admin.announcements.edit', compact('announcement'));
    }

    public function update(Request $request, Announcement $announcement)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(array_keys(Announcement::CATEGORIES))],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:10240'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề hoạt động / thông báo.',
            'content.required' => 'Vui lòng nhập nội dung chi tiết.',
        ]);

        if ($announcement->title !== $validated['title']) {
            $validated['slug'] = $this->generateUniqueSlug($validated['title'], $announcement->id);
        }
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $file->getClientOriginalExtension();
            $uploadPath = public_path('uploads/announcements');
            if (!File::exists($uploadPath)) {
                File::makeDirectory($uploadPath, 0755, true);
            }
            $file->move($uploadPath, $filename);
            $validated['thumbnail'] = 'uploads/announcements/' . $filename;
        }

        $announcement->update($validated);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Đã cập nhật bài hoạt động / thông báo thành công!');
    }

    public function destroy(Announcement $announcement)
    {
        $title = $announcement->title;
        $announcement->delete();

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Đã xóa bài "' . $title . '" khỏi danh sách hiển thị!');
    }

    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title) ?: 'hoat-dong';
        $slug = $baseSlug;
        $counter = 1;

        while (
            Announcement::withTrashed()->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return $slug;
    }
}
