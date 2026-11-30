<?php

namespace App\Http\Controllers;

use App\Enums\Belt;
use App\Models\Graduation;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GraduationController extends Controller
{
    public function store(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'belt' => ['required', Rule::enum(Belt::class)],
            'degree' => ['required', 'integer', 'min:0', 'max:6'],
            'graduated_at' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$student->birth_date->toDateString()],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], [
            'belt' => 'faixa', 'degree' => 'grau', 'graduated_at' => 'data da graduação', 'notes' => 'observação',
        ]);

        $belt = Belt::from($data['belt']);
        if ($data['degree'] > $belt->maxDegrees()) {
            return back()->withInput()->withErrors(['degree' => 'A '.$belt->label().' vai até o '.$belt->maxDegrees().'º grau.']);
        }

        $student->graduations()->create($data + ['professor_id' => $request->user()->id]);

        return redirect()->route('students.show', $student)->with('status', 'Graduação registrada.');
    }

    public function destroy(Graduation $graduation): RedirectResponse
    {
        $student = $graduation->student;
        $graduation->delete();

        return redirect()->route('students.show', $student)->with('status', 'Graduação removida.');
    }
}
