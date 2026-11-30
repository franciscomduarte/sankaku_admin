<?php

namespace App\Services;

use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Assiduidade = presenças / (presenças + faltas) no período.
 * Faltas justificadas não entram no cálculo (não penalizam o aluno).
 */
class AttendanceReport
{
    /** Número mínimo de aulas registradas para sinalizar baixa assiduidade. */
    public const MIN_CLASSES_FOR_ALERT = 4;

    public const LOW_THRESHOLD = 50;

    /**
     * @return Collection<int, object> indexado por student_id
     */
    public function totals(CarbonInterface $from, CarbonInterface $to, ?int $studentId = null): Collection
    {
        return DB::table('attendances')
            ->join('class_sessions', 'class_sessions.id', '=', 'attendances.class_session_id')
            ->whereBetween('class_sessions.trained_on', [$from->toDateString(), $to->toDateString()])
            ->when($studentId, fn ($q) => $q->where('attendances.student_id', $studentId))
            ->selectRaw("attendances.student_id,
                sum(case when attendances.status = 'presente' then 1 else 0 end) as presentes,
                sum(case when attendances.status = 'ausente' then 1 else 0 end) as ausentes,
                sum(case when attendances.status = 'justificada' then 1 else 0 end) as justificadas,
                max(case when attendances.status = 'presente' then class_sessions.trained_on end) as ultima_presenca")
            ->groupBy('attendances.student_id')
            ->get()
            ->keyBy('student_id');
    }

    /**
     * Linhas do relatório para os alunos ativos.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ranking(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $totals = $this->totals($from, $to);

        return Student::active()
            ->with('currentGraduation')
            ->orderBy('name')
            ->get()
            ->map(function (Student $student) use ($totals) {
                $t = $totals->get($student->id);
                $presentes = (int) ($t->presentes ?? 0);
                $ausentes = (int) ($t->ausentes ?? 0);
                $justificadas = (int) ($t->justificadas ?? 0);

                return [
                    'student' => $student,
                    'presentes' => $presentes,
                    'ausentes' => $ausentes,
                    'justificadas' => $justificadas,
                    'registradas' => $presentes + $ausentes + $justificadas,
                    'percent' => self::percent($presentes, $ausentes),
                    'ultima_presenca' => $t->ultima_presenca ?? null,
                ];
            });
    }

    public static function percent(int $presentes, int $ausentes): ?float
    {
        $base = $presentes + $ausentes;

        return $base > 0 ? round($presentes / $base * 100, 1) : null;
    }

    public static function isLow(?float $percent, int $registered): bool
    {
        return $percent !== null
            && $registered >= self::MIN_CLASSES_FOR_ALERT
            && $percent < self::LOW_THRESHOLD;
    }
}
