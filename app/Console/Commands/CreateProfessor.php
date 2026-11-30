<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateProfessor extends Command
{
    protected $signature = 'sankaku:professor {name? : Nome} {email? : E-mail de acesso} {--admin : Cria como administrador}';

    protected $description = 'Cria (ou redefine a senha de) um professor ou administrador com acesso ao painel';

    public function handle(): int
    {
        $name = $this->argument('name') ?: text('Nome do professor', required: true);
        $email = $this->argument('email') ?: text('E-mail', required: true);
        $pass = password('Senha (mínimo 8 caracteres)', required: true);

        $v = Validator::make(compact('name', 'email', 'pass'), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'pass' => 'required|string|min:8',
        ]);
        if ($v->fails()) {
            $this->error($v->errors()->first());

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => Hash::make($pass)]);
        if ($this->option('admin')) {
            $user->role = UserRole::Admin;
            $user->save();
        }
        $perfil = $user->fresh()->role->label();
        $this->info($user->wasRecentlyCreated ? "{$perfil} {$name} criado." : "Dados de {$name} atualizados ({$perfil}).");

        return self::SUCCESS;
    }
}
