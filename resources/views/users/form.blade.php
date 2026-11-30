<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $user->exists ? 'Editar · '.$user->name : 'Novo usuário' }}</h2>
    </x-slot>
    @php($field = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm')
    <div class="py-8">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                @csrf
                @if ($user->exists) @method('PUT') @endif
                <div>
                    <x-input-label for="name" value="Nome" />
                    <input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}" class="{{ $field }}">
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="email" value="E-mail (login)" />
                    <input id="email" name="email" type="email" required value="{{ old('email', $user->email) }}" class="{{ $field }}">
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="role" value="Perfil" />
                    <select id="role" name="role" class="{{ $field }}">
                        @foreach (\App\Enums\UserRole::cases() as $r)
                            <option value="{{ $r->value }}" @selected(old('role', $user->role?->value) === $r->value)>{{ $r->label() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('role')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="password" :value="$user->exists ? 'Nova senha (deixe em branco para manter)' : 'Senha (mínimo 8 caracteres)'" />
                    <input id="password" name="password" type="password" autocomplete="new-password" @required(! $user->exists) class="{{ $field }}">
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>
                <div class="flex items-center gap-3">
                    <x-primary-button>Salvar</x-primary-button>
                    <a href="{{ route('users.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
