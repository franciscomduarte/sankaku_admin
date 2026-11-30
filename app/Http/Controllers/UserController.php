<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Gestão de professores e administradores (somente admin). */
class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User(['role' => UserRole::Professor])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->role = UserRole::from($data['role']);
        $user->save();

        return redirect()->route('users.index')->with('status', 'Usuário criado.');
    }

    public function edit(User $user): View
    {
        return view('users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if ($this->wouldRemoveLastAdmin($user, UserRole::from($data['role']))) {
            return back()->withInput()->withErrors(['role' => 'Precisa existir pelo menos um administrador.']);
        }

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->role = UserRole::from($data['role']);
        $user->save();

        return redirect()->route('users.index')->with('status', 'Usuário atualizado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Você não pode remover a si mesmo.']);
        }
        if ($this->wouldRemoveLastAdmin($user, null)) {
            return back()->withErrors(['user' => 'Precisa existir pelo menos um administrador.']);
        }

        $user->delete();

        return redirect()->route('users.index')->with('status', 'Usuário removido.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
        ], [], ['name' => 'nome', 'email' => 'e-mail', 'role' => 'perfil', 'password' => 'senha']);
    }

    /** Verdadeiro se a mudança deixaria o sistema sem nenhum admin. */
    private function wouldRemoveLastAdmin(User $user, ?UserRole $newRole): bool
    {
        if (! $user->isAdmin() || $newRole === UserRole::Admin) {
            return false;
        }

        return User::where('role', UserRole::Admin->value)->where('id', '!=', $user->id)->doesntExist();
    }
}
