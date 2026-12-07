<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Notices\Models\Notice;
use App\Domain\School\Models\SchoolClass;
use App\Domain\Student\Models\Enrollment;
use App\Http\Requests\StoreNoticeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoticeController extends Controller
{
    /**
     * Display a listing of notices.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Notice::with(['author', 'targetClass'])->latest();

        // Parents see only what the portal would show them, never staff or other classes' notices.
        if ($user->isParent()) {
            $query->visibleToParent($this->parentClassIds((string) $user->mobile));
        }

        return view('notices.index', [
            'notices' => $query->paginate(15),
            'classes' => SchoolClass::orderBy('order')->get(),
        ]);
    }

    /**
     * Store a newly created notice in storage.
     */
    public function store(StoreNoticeRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Notice::create([
            'school_id' => $request->user()->school_id,
            'title' => $validated['title'],
            'title_bn' => $validated['title_bn'] ?? null,
            'body' => $validated['body'],
            'body_bn' => $validated['body_bn'] ?? null,
            'audience' => $validated['audience'],
            'target_class_id' => $validated['target_class_id'] ?? null,
            'channel' => $validated['channel'],
            'sent_at' => now(),
            'created_by' => $request->user()->id,
        ]);

        activity()
            ->causedBy($request->user())
            ->withProperties(['audience' => $validated['audience'], 'channel' => $validated['channel']])
            ->log('notice_published');

        return back()->with('success', __('notices.flash.published'));
    }

    /**
     * Current classes of the children linked to a parent through the guardian mobile number.
     *
     * @return list<int>
     */
    private function parentClassIds(string $mobile): array
    {
        if ($mobile === '') {
            return [];
        }

        return Enrollment::query()
            ->where('status', 'active')
            ->whereHas('student.guardians', fn ($q) => $q->where('mobile', $mobile))
            ->pluck('class_id')->unique()->map(fn ($id): int => (int) $id)->values()->all();
    }
}
