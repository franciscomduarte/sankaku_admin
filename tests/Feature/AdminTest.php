<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Student;
use App\Models\User;
use App\Services\AttendanceReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function student(array $attrs = []): Student
    {
        return Student::create($attrs + [
            'name' => 'Aluno '.uniqid(),
            'birth_date' => '1990-05-10',
            'status' => 'ativo',
        ]);
    }

    private function makeSession(string $date, string $time = '20:00'): ClassSession
    {
        return ClassSession::create(['name' => 'Jiu-Jitsu', 'trained_on' => $date, 'starts_at' => $time]);
    }

    public function test_visitante_e_enviado_ao_login(): void
    {
        $this->get('/alunos')->assertRedirect('/login');
        $this->get('/assiduidade')->assertRedirect('/login');
    }

    public function test_nao_existe_cadastro_publico(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_cadastra_aluno_adulto(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/alunos', ['name' => 'Kelver', 'birth_date' => '1991-10-03', 'status' => 'ativo'])
            ->assertRedirect();

        $this->assertDatabaseHas('students', ['name' => 'Kelver']);
    }

    public function test_menor_de_18_exige_responsavel(): void
    {
        $user = User::factory()->create();
        $birth = now()->subYears(14)->toDateString();

        $this->actingAs($user)
            ->post('/alunos', ['name' => 'Jovem', 'birth_date' => $birth, 'status' => 'ativo'])
            ->assertSessionHasErrors(['guardian_name', 'guardian_phone']);

        $this->actingAs($user)
            ->post('/alunos', [
                'name' => 'Jovem', 'birth_date' => $birth, 'status' => 'ativo',
                'guardian_name' => 'Mãe', 'guardian_phone' => '(61) 99999-0000',
            ])->assertSessionHasNoErrors();
    }

    public function test_faixa_atual_e_a_graduacao_mais_recente(): void
    {
        $user = User::factory()->create();
        $s = $this->student();

        $this->actingAs($user)->post("/alunos/{$s->id}/graduacoes", ['belt' => 'branca', 'degree' => 2, 'graduated_at' => '2024-01-10'])->assertSessionHasNoErrors();
        $this->actingAs($user)->post("/alunos/{$s->id}/graduacoes", ['belt' => 'azul', 'degree' => 0, 'graduated_at' => '2026-11-28'])->assertSessionHasNoErrors();
        // lançamento atrasado de uma graduação antiga não muda a faixa atual
        $this->actingAs($user)->post("/alunos/{$s->id}/graduacoes", ['belt' => 'branca', 'degree' => 1, 'graduated_at' => '2023-06-01'])->assertSessionHasNoErrors();

        $current = $s->fresh()->currentGraduation;
        $this->assertSame('azul', $current->belt->value);
        $this->assertSame('2026-11-28', $current->graduated_at->toDateString());
        $this->assertSame(3, $s->graduations()->count());
    }

    public function test_grau_acima_do_maximo_da_faixa_e_recusado(): void
    {
        $s = $this->student();

        $this->actingAs(User::factory()->create())
            ->post("/alunos/{$s->id}/graduacoes", ['belt' => 'azul', 'degree' => 5, 'graduated_at' => '2026-01-01'])
            ->assertSessionHasErrors('degree');
    }

    public function test_graduacao_nao_pode_ser_no_futuro_nem_antes_do_nascimento(): void
    {
        $s = $this->student(['birth_date' => '2000-01-01']);
        $user = User::factory()->create();

        $this->actingAs($user)->post("/alunos/{$s->id}/graduacoes", ['belt' => 'azul', 'degree' => 0, 'graduated_at' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('graduated_at');
        $this->actingAs($user)->post("/alunos/{$s->id}/graduacoes", ['belt' => 'azul', 'degree' => 0, 'graduated_at' => '1999-12-31'])
            ->assertSessionHasErrors('graduated_at');
    }

    public function test_chamada_grava_presencas_e_reaproveita_aula_duplicada(): void
    {
        $user = User::factory()->create();
        $a = $this->student(['name' => 'Ana']);
        $b = $this->student(['name' => 'Beto']);

        $resp = $this->actingAs($user)->post('/aulas', ['trained_on' => now()->toDateString(), 'name' => 'Treino', 'starts_at' => '20:00']);
        $session = ClassSession::firstOrFail();
        $resp->assertRedirect("/aulas/{$session->id}");

        $this->actingAs($user)->put("/aulas/{$session->id}/chamada", ['attendance' => [$a->id => 'presente', $b->id => 'ausente']])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', ['student_id' => $a->id, 'status' => 'presente']);
        $this->assertDatabaseHas('attendances', ['student_id' => $b->id, 'status' => 'ausente']);

        // salvar de novo atualiza, não duplica
        $this->actingAs($user)->put("/aulas/{$session->id}/chamada", ['attendance' => [$b->id => 'justificada']]);
        $this->assertSame(2, Attendance::count());
        $this->assertDatabaseHas('attendances', ['student_id' => $b->id, 'status' => 'justificada']);

        // mesma data e hora: abre a chamada existente
        $this->actingAs($user)->post('/aulas', ['trained_on' => now()->toDateString(), 'name' => 'Outro', 'starts_at' => '20:00'])
            ->assertRedirect("/aulas/{$session->id}");
        $this->assertSame(1, ClassSession::count());
    }

    public function test_assiduidade_ignora_justificadas_e_respeita_o_periodo(): void
    {
        $s = $this->student();
        $dias = ['2026-11-02' => 'presente', '2026-11-04' => 'presente', '2026-11-09' => 'ausente', '2026-11-11' => 'justificada', '2026-09-01' => 'ausente'];
        foreach ($dias as $d => $status) {
            Attendance::create(['class_session_id' => $this->makeSession($d)->id, 'student_id' => $s->id, 'status' => $status]);
        }

        $rows = app(AttendanceReport::class)->ranking(now()->parse('2026-11-01'), now()->parse('2026-11-30'));
        $row = $rows->firstWhere(fn ($r) => $r['student']->id === $s->id);

        $this->assertSame(2, $row['presentes']);
        $this->assertSame(1, $row['ausentes']);
        $this->assertSame(1, $row['justificadas']);
        $this->assertEquals(66.7, $row['percent']); // 2 / (2 + 1); a justificada e a falta de setembro ficam de fora
        $this->assertSame('2026-11-04', substr($row['ultima_presenca'], 0, 10));
    }

    public function test_alerta_de_baixa_assiduidade_exige_minimo_de_aulas(): void
    {
        $this->assertFalse(AttendanceReport::isLow(0.0, 2));   // poucas aulas: não alerta
        $this->assertTrue(AttendanceReport::isLow(25.0, 4));
        $this->assertFalse(AttendanceReport::isLow(80.0, 10));
        $this->assertFalse(AttendanceReport::isLow(null, 0));
    }

    public function test_telas_principais_abrem(): void
    {
        $user = User::factory()->create();
        $s = $this->student();
        $session = $this->makeSession(now()->toDateString());

        foreach (['/dashboard', '/alunos', '/alunos/create', "/alunos/{$s->id}", "/alunos/{$s->id}/edit", '/aulas', '/aulas/create', "/aulas/{$session->id}", '/assiduidade'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_aluno_removido_mantem_historico_de_presenca(): void
    {
        $user = User::factory()->create();
        $s = $this->student();
        Attendance::create(['class_session_id' => $this->makeSession('2026-11-02')->id, 'student_id' => $s->id, 'status' => 'presente']);

        $this->actingAs($user)->delete("/alunos/{$s->id}")->assertForbidden(); // professor não remove
        $this->actingAs(User::factory()->admin()->create())->delete("/alunos/{$s->id}")->assertRedirect('/alunos');

        $this->assertSoftDeleted('students', ['id' => $s->id]);
        $this->assertSame(1, Attendance::count());
    }

    public function test_professor_nao_acessa_areas_de_admin(): void
    {
        $prof = User::factory()->create();
        $s = $this->student();

        foreach (['/usuarios', '/usuarios/create', '/horarios'] as $url) {
            $this->actingAs($prof)->get($url)->assertForbidden();
        }
        $this->actingAs($prof)->post('/usuarios', ['name' => 'X', 'email' => 'x@x.com', 'role' => 'admin', 'password' => 'senha-forte-123'])->assertForbidden();
        $this->actingAs($prof)->post('/horarios', ['name' => 'X', 'weekday' => 1, 'starts_at' => '10:00', 'ends_at' => '11:00'])->assertForbidden();
        $this->actingAs($prof)->delete('/aulas/'.$this->makeSession('2026-11-02')->id)->assertForbidden();
        $this->assertDatabaseCount('users', 1);
        $this->assertNull($s->deleted_at);
    }

    public function test_admin_gerencia_usuarios(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['/usuarios', '/usuarios/create', '/horarios'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($admin)->post('/usuarios', ['name' => 'Prof Novo', 'email' => 'novo@sankaku.test', 'role' => 'professor', 'password' => 'senha-forte-123'])
            ->assertRedirect('/usuarios');
        $novo = User::where('email', 'novo@sankaku.test')->firstOrFail();
        $this->assertFalse($novo->isAdmin());

        $this->actingAs($admin)->put("/usuarios/{$novo->id}", ['name' => 'Prof Novo', 'email' => 'novo@sankaku.test', 'role' => 'admin'])->assertRedirect('/usuarios');
        $this->assertTrue($novo->fresh()->isAdmin());
    }

    public function test_nao_remove_nem_rebaixa_o_ultimo_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete("/usuarios/{$admin->id}")->assertSessionHasErrors('user');
        $this->actingAs($admin)->put("/usuarios/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'professor'])->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_perfil_nao_e_atribuivel_em_massa(): void
    {
        $u = User::create(['name' => 'A', 'email' => 'a@a.com', 'password' => 'x12345678', 'role' => 'admin']);

        $this->assertFalse($u->fresh()->isAdmin());
    }
}
