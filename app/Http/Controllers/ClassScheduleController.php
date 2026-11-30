<?php

namespace App\Http\Controllers;

use App\Models\ClassSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassScheduleController extends Controller
{
    public function index(): View
    {
        return view('schedules.index', [
            'schedules' => ClassSchedule::orderBy('weekday')->orderBy('starts_at')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'weekday' => ['required', 'integer', 'between:0,6'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ], [], ['name' => 'nome', 'weekday' => 'dia da semana', 'starts_at' => 'início', 'ends_at' => 'fim']);

        ClassSchedule::create($data);

        return back()->with('status', 'Horário cadastrado.');
    }

    public function update(Request $request, ClassSchedule $schedule): RedirectResponse
    {
        $schedule->update(['active' => ! $schedule->active]);

        return back()->with('status', $schedule->active ? 'Horário ativado.' : 'Horário desativado.');
    }

    public function destroy(ClassSchedule $schedule): RedirectResponse
    {
        $schedule->delete(); // as aulas já registradas ficam, só perdem o vínculo com o horário

        return back()->with('status', 'Horário removido.');
    }
}
