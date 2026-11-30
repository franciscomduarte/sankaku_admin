<?php

namespace App\Http\Controllers;

use App\Services\AttendanceReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceReportController extends Controller
{
    public function index(Request $request, AttendanceReport $report): View
    {
        $data = $request->validate([
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
            'ordem' => ['nullable', 'in:nome,percent,faltas'],
        ]);

        $from = Carbon::parse($data['de'] ?? now()->subDays(90)->toDateString())->startOfDay();
        $to = Carbon::parse($data['ate'] ?? now()->toDateString())->endOfDay();
        $ordem = $data['ordem'] ?? 'percent';

        $rows = $report->ranking($from, $to);
        $rows = match ($ordem) {
            'nome' => $rows->sortBy(fn ($r) => $r['student']->name),
            'faltas' => $rows->sortByDesc('ausentes'),
            // quem não tem registro vai para o fim
            default => $rows->sortBy(fn ($r) => $r['percent'] ?? 999),
        };

        $withData = $rows->filter(fn ($r) => $r['percent'] !== null);

        return view('reports.attendance', [
            'rows' => $rows->values(),
            'from' => $from,
            'to' => $to,
            'ordem' => $ordem,
            'media' => $withData->isEmpty() ? null : round($withData->avg('percent'), 1),
            'sessions' => \App\Models\ClassSession::whereBetween('trained_on', [$from->toDateString(), $to->toDateString()])->count(),
        ]);
    }
}
