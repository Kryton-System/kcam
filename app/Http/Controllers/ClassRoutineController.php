<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Routine\Models\ClassRoutine;
use App\Domain\School\Models\Section;
use App\Domain\Staff\Models\Staff;
use App\Http\Requests\SaveClassRoutineRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Weekly class routine per section for the current academic year.
 */
class ClassRoutineController extends Controller
{
    public const DEFAULT_PERIODS = 6;

    public function index(Request $request): View
    {
        $sections = Section::with('schoolClass')->get()
            ->sortBy(fn (Section $section) => sprintf('%05d-%s', $section->schoolClass?->order ?? 0, $section->name))
            ->values();
        $section = $sections->firstWhere('id', $request->integer('section_id')) ?? $sections->first();
        $canManage = $request->user()->can('manage-classes');

        return view('routines.index', [
            'sections' => $sections,
            'section' => $section,
            'editing' => $canManage && $request->boolean('edit'),
            'canManage' => $canManage,
            'subjects' => $section?->schoolClass?->subjects()->orderBy('id')->get() ?? collect(),
            'teachers' => $canManage ? Staff::orderBy('name')->get(['id', 'name']) : collect(),
        ] + $this->grid($request, $section));
    }

    public function update(SaveClassRoutineRequest $request): RedirectResponse
    {
        $section = Section::findOrFail((int) $request->validated('section_id'));
        $yearId = (int) $request->user()->school?->currentAcademicYear()?->id;
        abort_if($yearId === 0, 422);

        $rows = $request->rows($section->class_id, $section->id, $yearId);

        DB::transaction(function () use ($section, $yearId, $rows): void {
            ClassRoutine::where('academic_year_id', $yearId)->where('section_id', $section->id)->delete();

            foreach ($rows as $row) {
                ClassRoutine::create($row);
            }
        });

        return redirect()->route('routines.index', ['section_id' => $section->id])->with('success', __('routines.class.saved'));
    }

    public function print(Request $request, Section $section): View
    {
        return view('routines.print', [
            'section' => $section->load('schoolClass'),
            'school' => $request->user()->school,
            'autoPrint' => $request->boolean('print'),
        ] + $this->grid($request, $section));
    }

    /**
     * The routine cells keyed by day then period, and the period times.
     *
     * @return array{cells: Collection<int, Collection<int, ClassRoutine>>, periods: array<int, array{starts_at: ?string, ends_at: ?string}>, year: mixed}
     */
    private function grid(Request $request, ?Section $section): array
    {
        $year = $request->user()->school?->currentAcademicYear();
        $entries = $section && $year
            ? ClassRoutine::with(['subject', 'teacher'])->where('academic_year_id', $year->id)->where('section_id', $section->id)->get()
            : collect();

        $count = max(self::DEFAULT_PERIODS, (int) $entries->max('period'));
        $periods = [];
        for ($period = 1; $period <= $count; $period++) {
            $first = $entries->firstWhere('period', $period);
            $periods[$period] = [
                'starts_at' => $first ? substr((string) $first->starts_at, 0, 5) : null,
                'ends_at' => $first ? substr((string) $first->ends_at, 0, 5) : null,
            ];
        }

        return [
            'cells' => $entries->groupBy('day')->map(fn (Collection $day) => $day->keyBy('period')),
            'periods' => $periods,
            'year' => $year,
        ];
    }
}
