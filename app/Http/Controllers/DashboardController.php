<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\Student;
use App\Services\AttendanceReport;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(AttendanceReport $report): View
    {
        $students = Student::active()->with('currentGraduation')->get();
        $rows = $report->ranking(now()->subDays(30)->startOfDay(), now()->endOfDay());
        $withData = $rows->filter(fn ($r) => $r['percent'] !== null);

        return view('dashboard', [
            'activeCount' => $students->count(),
            'byBelt' => $students->groupBy(fn ($s) => $s->currentGraduation?->belt->value ?? 'sem')->map->count(),
            'sessionsCount' => ClassSession::where('trained_on', '>=', now()->subDays(30)->toDateString())->count(),
            'avg' => $withData->isEmpty() ? null : round($withData->avg('percent'), 1),
            'lowRows' => $rows->filter(fn ($r) => AttendanceReport::isLow($r['percent'], $r['registradas']))->sortBy('percent')->take(8),
            'recentSessions' => ClassSession::withCount([
                'attendances as presentes_count' => fn ($q) => $q->where('status', 'presente'),
            ])->orderByDesc('trained_on')->orderByDesc('starts_at')->limit(5)->get(),
        ]);
    }
}
