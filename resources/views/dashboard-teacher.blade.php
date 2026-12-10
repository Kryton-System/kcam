<x-app-layout>
    <x-slot:title>
        {{ __('dashboard.title') }} | {{ (app()->isLocale('bn') ? ($school?->name_bn ?: $school?->name) : $school?->name) ?: __('dashboard.fallback_school_name') }}
    </x-slot:title>

    <x-slot:header>
        @include('partials.dashboard-header', ['school' => $school, 'academicYear' => $academicYear])
    </x-slot:header>

    @php
        $notMarked = max(0, $activeStudents - $attendance['marked']);
    @endphp

    @include('partials.dashboard-quick-actions', ['actions' => [
        ['route' => 'attendance.index', 'label' => __('dashboard.teacher.take_attendance'), 'icon' => true, 'dot' => 'bg-emerald-600', 'show' => config('kcam.modules.attendance') && auth()->user()->can('take-attendance')],
        ['route' => 'exams.index', 'label' => __('dashboard.teacher.enter_marks'), 'icon' => true, 'dot' => 'bg-blue-600', 'show' => config('kcam.modules.exams') && auth()->user()->can('enter-marks')],
        ['route' => 'students.index', 'label' => __('dashboard.teacher.student_list'), 'icon' => true, 'dot' => 'bg-violet-600', 'show' => config('kcam.modules.students') && auth()->user()->can('view-students')],
        ['route' => 'notices.index', 'label' => __('dashboard.quick.notices'), 'icon' => true, 'dot' => 'bg-amber-500', 'show' => config('kcam.modules.notices') && auth()->user()->can('view-notices')],
    ]])

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mb-6">
        <x-dashboard-figure
            :label="__('dashboard.teacher.active_students')"
            :value="\App\Support\Helpers\LocaleFormat::number($activeStudents)"
            :href="config('kcam.modules.students') && auth()->user()->can('view-students') ? route('students.index') : null"
        />

        <x-dashboard-figure
            :label="__('dashboard.teacher.present_today')"
            :value="\App\Support\Helpers\LocaleFormat::number($attendance['present'])"
            :note="$attendance['marked'] > 0 ? __('dashboard.teacher.present_rate', ['rate' => \App\Support\Helpers\LocaleFormat::number($attendance['rate'], 1)]) : null"
            :progress="$attendance['marked'] > 0 ? $attendance['rate'] : 0"
            tone="success"
        />

        <x-dashboard-figure
            :label="__('dashboard.teacher.absent_today')"
            :value="\App\Support\Helpers\LocaleFormat::number($attendance['absent'])"
            :tone="$attendance['absent'] > 0 ? 'warning' : 'neutral'"
        />

        <x-dashboard-figure
            :label="__('dashboard.teacher.pending_attendance')"
            :value="\App\Support\Helpers\LocaleFormat::number($notMarked)"
            :note="$notMarked > 0 ? __('dashboard.teacher.pending_note') : __('dashboard.teacher.all_marked')"
            :tone="$notMarked > 0 ? 'warning' : 'success'"
            :href="config('kcam.modules.attendance') && auth()->user()->can('take-attendance') ? route('attendance.index') : null"
        />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <x-card :title="__('dashboard.teacher.assigned_classes')">
                @if (empty($classRows))
                    <x-empty-state :title="__('dashboard.teacher.no_classes')" />
                @else
                    <x-table :headers="[__('dashboard.teacher.class'), __('dashboard.teacher.students'), __('dashboard.teacher.present'), __('dashboard.teacher.absent'), __('dashboard.teacher.progress'), __('dashboard.teacher.status')]">
                        @foreach ($classRows as $row)
                            @php
                                $rowPct = $row['students'] > 0 ? min(100, round(($row['marked'] / $row['students']) * 100)) : 0;
                                $isDone = $row['students'] > 0 && $row['marked'] >= $row['students'];
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $row['name'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ \App\Support\Helpers\LocaleFormat::number($row['students']) }}</td>
                                <td class="px-4 py-3 tabular-nums text-emerald-700 font-medium">{{ \App\Support\Helpers\LocaleFormat::number($row['present']) }}</td>
                                <td class="px-4 py-3 tabular-nums text-rose-700">{{ \App\Support\Helpers\LocaleFormat::number($row['absent']) }}</td>
                                <td class="px-4 py-3 min-w-[110px]">
                                    <span class="sr-only">{{ \App\Support\Helpers\LocaleFormat::number($rowPct) }}%</span>
                                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden" aria-hidden="true">
                                        <div class="h-full rounded-full {{ $isDone ? 'bg-emerald-600' : 'bg-amber-500' }}" style="width: {{ $rowPct }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($isDone)
                                        <x-badge variant="success">{{ __('dashboard.teacher.status_done') }}</x-badge>
                                    @elseif (config('kcam.modules.attendance') && auth()->user()->can('take-attendance'))
                                        <a href="{{ route('attendance.index', ['class_id' => $row['class_id']]) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 hover:text-emerald-700 hover:underline">
                                            <x-badge variant="warning">{{ __('dashboard.teacher.status_pending') }}</x-badge>
                                            <span>{{ __('dashboard.teacher.mark_now') }}</span>
                                        </a>
                                    @else
                                        <x-badge variant="warning">{{ __('dashboard.teacher.status_pending') }}</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card :title="__('dashboard.teacher.upcoming_exams')">
                @if (config('kcam.modules.exams') && auth()->user()->can('view-exams'))
                    <x-slot:action>
                        <a href="{{ route('exams.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                            {{ __('dashboard.owner.view_exams') }}
                        </a>
                    </x-slot:action>
                @endif

                @if ($upcomingExams->isEmpty())
                    <x-empty-state :title="__('dashboard.teacher.no_exams')" />
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($upcomingExams as $exam)
                            <li class="py-2.5 flex items-center justify-between gap-3">
                                <span class="text-sm font-medium text-slate-900">{{ app()->isLocale('bn') ? ($exam->name_bn ?: $exam->name) : $exam->name }}</span>
                                <span class="text-xs text-slate-500 whitespace-nowrap">{{ \App\Support\Helpers\LocaleFormat::date($exam->starts_on) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card :title="__('dashboard.notices.title')">
                @if (config('kcam.modules.notices') && auth()->user()->can('view-notices'))
                    <x-slot:action>
                        <a href="{{ route('notices.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                            {{ __('dashboard.owner.view_notices') }}
                        </a>
                    </x-slot:action>
                @endif

                @if ($recentNotices->isEmpty())
                    <x-empty-state :title="__('dashboard.notices.empty_title')" :description="__('dashboard.notices.empty_description')" />
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentNotices as $notice)
                            <li class="py-2.5">
                                <p class="text-sm font-medium text-slate-900">{{ app()->isLocale('bn') ? ($notice->title_bn ?: $notice->title) : $notice->title }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $notice->sent_at ? \App\Support\Helpers\LocaleFormat::date($notice->sent_at) : __('dashboard.new') }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        <div class="lg:col-span-3">
            <x-card :title="__('dashboard.teacher.recent_students')">
                @if (config('kcam.modules.students') && auth()->user()->can('view-students'))
                    <x-slot:action>
                        <a href="{{ route('students.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">
                            {{ __('dashboard.owner.view_all') }}
                        </a>
                    </x-slot:action>
                @endif

                @if ($recentStudents->isEmpty())
                    <x-empty-state :title="__('dashboard.teacher.no_students')" />
                @else
                    <x-table :headers="[__('dashboard.teacher.student'), __('dashboard.teacher.class'), __('dashboard.teacher.roll')]">
                        @foreach ($recentStudents as $student)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    @if (config('kcam.modules.students') && auth()->user()->can('view-students'))
                                        <a href="{{ route('students.show', $student) }}" class="hover:text-emerald-700 hover:underline">
                                            {{ $student->name }}
                                        </a>
                                    @else
                                        {{ $student->name }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">@php($studentClass = $student->currentEnrollment?->schoolClass){{ (app()->isLocale('bn') ? ($studentClass?->name_bn ?: $studentClass?->name) : $studentClass?->name) ?: __('dashboard.na') }}</td>
                                <td class="px-4 py-3 tabular-nums text-slate-600">@php($rollNo = $student->currentEnrollment?->roll_no){{ $rollNo !== null ? \App\Support\Helpers\LocaleFormat::digits($rollNo) : __('dashboard.na') }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        </div>
    </div>
</x-app-layout>
