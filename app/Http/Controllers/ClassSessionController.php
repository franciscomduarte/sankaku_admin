<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassSessionController extends Controller
{
    public function index(): View
    {
        $sessions = ClassSession::query()
            ->withCount([
                'attendances as presentes_count' => fn ($q) => $q->where('status', 'presente'),
                'attendances as registros_count',
            ])
            ->orderByDesc('trained_on')->orderByDesc('starts_at')
            ->paginate(20);

        return view('sessions.index', ['sessions' => $sessions]);
    }

    public function create(Request $request): View
    {
        return view('sessions.create', [
            'schedules' => ClassSchedule::where('active', true)->orderBy('weekday')->orderBy('starts_at')->get(),
            'date' => $request->input('data', now()->toDateString()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'class_schedule_id' => ['nullable', 'exists:class_schedules,id'],
            'name' => ['required_without:class_schedule_id', 'nullable', 'string', 'max:120'],
            'trained_on' => ['required', 'date', 'before_or_equal:today'],
            'starts_at' => ['required_without:class_schedule_id', 'nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], [
            'class_schedule_id' => 'horário', 'name' => 'nome da aula', 'trained_on' => 'data',
            'starts_at' => 'hora de início', 'notes' => 'observação',
        ]);

        if (! empty($data['class_schedule_id'])) {
            $schedule = ClassSchedule::findOrFail($data['class_schedule_id']);
            $data['name'] = $data['name'] ?: $schedule->name;
            $data['starts_at'] = $data['starts_at'] ?: substr($schedule->starts_at, 0, 5);
        }

        $data['starts_at'] = substr($data['starts_at'], 0, 5).':00'; // sempre H:i:s, igual ao que o banco devolve

        $exists = ClassSession::whereDate('trained_on', $data['trained_on'])
            ->where('starts_at', $data['starts_at'])->first();
        if ($exists) {
            return redirect()->route('sessions.show', $exists)
                ->with('status', 'Já existe uma aula nesse dia e horário. Abri a chamada dela.');
        }

        $session = ClassSession::create($data + ['professor_id' => $request->user()->id]);

        return redirect()->route('sessions.show', $session);
    }

    /** Lista de chamada. */
    public function show(ClassSession $classSession): View
    {
        $existing = $classSession->attendances()->pluck('status', 'student_id');

        // alunos ativos + quem já tem registro nesta aula (mesmo que depois tenha sido inativado)
        $students = Student::withTrashed()
            ->with('currentGraduation')
            ->where(fn ($q) => $q->where('status', 'ativo')->whereNull('deleted_at')
                ->orWhereIn('id', $existing->keys()))
            ->orderBy('name')
            ->get();

        return view('sessions.show', [
            'session' => $classSession,
            'students' => $students,
            'existing' => $existing->map(fn ($s) => $s instanceof AttendanceStatus ? $s->value : $s),
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    public function saveAttendance(Request $request, ClassSession $classSession): RedirectResponse
    {
        $request->validate([
            'attendance' => ['required', 'array'],
            'attendance.*' => ['required', Rule::enum(AttendanceStatus::class)],
        ]);

        $validIds = Student::whereIn('id', array_keys($request->input('attendance')))->pluck('id')->all();

        DB::transaction(function () use ($request, $classSession, $validIds) {
            foreach ($request->input('attendance') as $studentId => $status) {
                if (! in_array((int) $studentId, $validIds, true)) {
                    continue;
                }
                Attendance::updateOrCreate(
                    ['class_session_id' => $classSession->id, 'student_id' => $studentId],
                    ['status' => $status],
                );
            }
        });

        return redirect()->route('sessions.show', $classSession)->with('status', 'Chamada salva.');
    }

    public function destroy(ClassSession $classSession): RedirectResponse
    {
        $classSession->delete();

        return redirect()->route('sessions.index')->with('status', 'Aula removida.');
    }
}
