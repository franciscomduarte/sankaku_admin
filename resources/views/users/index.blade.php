<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Professores e administradores</h2>
            <a href="{{ route('users.create') }}" class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">Novo usuário</a>
        </div>
    </x-slot>
    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <x-input-error :messages="$errors->get('user')" />
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr><th class="px-4 py-3">Nome</th><th class="px-4 py-3">E-mail</th><th class="px-4 py-3">Perfil</th><th class="px-4 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($users as $u)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $u->name }}@if ($u->is(auth()->user())) <span class="text-xs text-gray-500">(você)</span>@endif</td>
                                <td class="px-4 py-3 text-gray-600">{{ $u->email }}</td>
                                <td class="px-4 py-3"><span class="{{ $u->isAdmin() ? 'text-indigo-700 font-medium' : 'text-gray-600' }}">{{ $u->role->label() }}</span></td>
                                <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                                    <a href="{{ route('users.edit', $u) }}" class="text-gray-700 hover:underline">Editar</a>
                                    @unless ($u->is(auth()->user()))
                                        <form method="POST" action="{{ route('users.destroy', $u) }}" class="inline" onsubmit="return confirm('Remover {{ $u->name }}?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 hover:underline">Remover</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-gray-500">Administradores gerenciam usuários e horários e podem remover alunos, graduações e aulas. Professores cadastram alunos, registram graduações e fazem a chamada.</p>
        </div>
    </div>
</x-app-layout>
