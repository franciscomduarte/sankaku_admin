<?php

use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\ClassScheduleController;
use App\Http\Controllers\ClassSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GraduationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Alunos e graduações
    Route::resource('alunos', StudentController::class)->parameters(['alunos' => 'student'])->names('students')->except('destroy');
    Route::post('alunos/{student}/graduacoes', [GraduationController::class, 'store'])->name('graduations.store');

    // Aulas e chamada
    Route::resource('aulas', ClassSessionController::class)
        ->parameters(['aulas' => 'classSession'])->names('sessions')
        ->only(['index', 'create', 'store', 'show']);
    Route::put('aulas/{classSession}/chamada', [ClassSessionController::class, 'saveAttendance'])->name('sessions.attendance');

    // Somente administradores: remoções, horários das turmas e usuários
    Route::middleware('admin')->group(function () {
        Route::delete('alunos/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::delete('graduacoes/{graduation}', [GraduationController::class, 'destroy'])->name('graduations.destroy');
        Route::delete('aulas/{classSession}', [ClassSessionController::class, 'destroy'])->name('sessions.destroy');

        Route::resource('horarios', ClassScheduleController::class)
            ->parameters(['horarios' => 'schedule'])->names('schedules')
            ->only(['index', 'store', 'update', 'destroy']);

        Route::resource('usuarios', UserController::class)
            ->parameters(['usuarios' => 'user'])->names('users')
            ->except('show');
    });

    // Assiduidade
    Route::get('assiduidade', [AttendanceReportController::class, 'index'])->name('reports.attendance');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
