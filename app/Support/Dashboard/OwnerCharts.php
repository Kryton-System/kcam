<?php

declare(strict_types=1);

namespace App\Support\Dashboard;

use App\Domain\Accounts\Models\Expense;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Payments\Models\Payment;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\SchoolClass;
use App\Domain\Student\Models\Enrollment;
use App\Support\Enums\AttendanceStatus;
use App\Support\Enums\PaymentStatus;
use Carbon\CarbonImmutable;

/**
 * Chart series for the owner dashboard. Every query runs under the school scope.
 */
final class OwnerCharts
{
    /**
     * @return array{finance: list<array{month: string, collected: int, expenses: int}>, attendance: list<array{date: string, rate: float, present: int, total: int}>, methods: list<array{method: string, amount: int}>, classes: list<array{name: string, students: int}>}
     */
    public function build(?AcademicYear $academicYear): array
    {
        return [
            'finance' => $this->finance(),
            'attendance' => $this->attendance(),
            'methods' => $this->methods(),
            'classes' => $this->classes($academicYear),
        ];
    }

    /**
     * Fee income against expenses for the last six months, oldest first.
     *
     * @return list<array{month: string, collected: int, expenses: int}>
     */
    private function finance(): array
    {
        $rows = [];
        $start = CarbonImmutable::now()->startOfMonth();

        for ($i = 5; $i >= 0; $i--) {
            $from = $start->subMonths($i);
            $to = $from->endOfMonth();
            $rows[] = [
                'month' => $from->format('Y-m'),
                'collected' => (int) Payment::where('status', PaymentStatus::Completed)->whereBetween('paid_at', [$from, $to])->sum('amount'),
                'expenses' => (int) Expense::active()->whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])->sum('amount'),
            ];
        }

        return $rows;
    }

    /**
     * Share of students present (present or late) on the last 14 days that have attendance.
     *
     * @return list<array{date: string, rate: float, present: int, total: int}>
     */
    private function attendance(): array
    {
        $present = [AttendanceStatus::Present->value, AttendanceStatus::Late->value];

        return AttendanceRecord::query()
            ->selectRaw('date, count(*) as total, sum(case when status in (?, ?) then 1 else 0 end) as present', $present)
            ->groupBy('date')
            ->orderByDesc('date')
            ->limit(14)
            ->get()
            ->reverse()
            ->map(fn ($row): array => [
                'date' => CarbonImmutable::parse($row->date)->toDateString(),
                'present' => (int) $row->present,
                'total' => (int) $row->total,
                'rate' => $row->total > 0 ? round($row->present * 100 / $row->total, 1) : 0.0,
            ])
            ->values()
            ->all();
    }

    /**
     * Completed payments this month by method, largest first.
     *
     * @return list<array{method: string, amount: int}>
     */
    private function methods(): array
    {
        return Payment::where('status', PaymentStatus::Completed)
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw('method, sum(amount) as total')
            ->groupBy('method')
            ->orderByDesc('total')
            ->get()
            ->map(fn (Payment $row): array => ['method' => $row->method->label(), 'amount' => (int) $row->getAttribute('total')])
            ->all();
    }

    /**
     * Active enrollments per class in the current academic year, in class order.
     *
     * @return list<array{name: string, students: int}>
     */
    private function classes(?AcademicYear $academicYear): array
    {
        if ($academicYear === null) {
            return [];
        }

        $counts = Enrollment::where('academic_year_id', $academicYear->id)->where('status', 'active')
            ->selectRaw('class_id, count(*) as total')->groupBy('class_id')->pluck('total', 'class_id');

        return SchoolClass::orderBy('order')->get()
            ->map(fn (SchoolClass $class): array => [
                'name' => app()->isLocale('bn') ? ($class->name_bn ?: $class->name) : $class->name,
                'students' => (int) ($counts[$class->id] ?? 0),
            ])
            ->all();
    }
}
