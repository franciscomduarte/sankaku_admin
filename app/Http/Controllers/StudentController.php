<?php

namespace App\Http\Controllers;

use App\Enums\Belt;
use App\Enums\StudentStatus;
use App\Http\Requests\StudentRequest;
use App\Models\Student;
use App\Services\AttendanceReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = Student::query()
            ->with('currentGraduation')
            ->when($request->filled('q'), fn ($q) => $q->whereRaw('lower(name) like ?', ['%'.mb_strtolower($request->string('q')).'%']))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('belt'), fn ($q) => $q->whereHas('currentGraduation', fn ($g) => $g->where('belt', $request->string('belt'))))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('students.index', [
            'students' => $students,
            'belts' => Belt::cases(),
            'statuses' => StudentStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('students.create', ['student' => new Student(['status' => 'ativo']), 'belts' => Belt::cases()]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        $student = Student::create($request->validated());

        return redirect()->route('students.show', $student)
            ->with('status', 'Aluno cadastrado. Registre agora a faixa atual.');
    }

    public function show(Student $student, AttendanceReport $report): View
    {
        $student->load(['graduations.professor', 'currentGraduation']);

        $from = now()->subDays(90)->startOfDay();
        $to = now()->endOfDay();
        $t = $report->totals($from, $to, $student->id)->get($student->id);
        $presentes = (int) ($t->presentes ?? 0);
        $ausentes = (int) ($t->ausentes ?? 0);

        return view('students.show', [
            'student' => $student,
            'belts' => Belt::cases(),
            'presentes' => $presentes,
            'ausentes' => $ausentes,
            'justificadas' => (int) ($t->justificadas ?? 0),
            'percent' => AttendanceReport::percent($presentes, $ausentes),
            'ultima' => $t->ultima_presenca ?? null,
            'recent' => $student->attendances()->with('session')->latest('id')->limit(15)->get(),
        ]);
    }

    public function edit(Student $student): View
    {
        return view('students.edit', ['student' => $student]);
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->validated());

        return redirect()->route('students.show', $student)->with('status', 'Cadastro atualizado.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete(); // exclusão lógica: o histórico de presença é preservado

        return redirect()->route('students.index')->with('status', 'Aluno removido.');
    }
}
