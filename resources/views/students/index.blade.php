<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Alunos</h2>
            <a href="{{ route('students.create') }}" class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">Novo aluno</a>
        </div>
    </x-slot>
    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div>
                    <label for="q" class="block text-xs text-gray-500">Buscar por nome</label>
                    <input id="q" name="q" value="{{ request('q') }}" class="mt-1 rounded-md border-gray-300 text-sm">
                </div>
                <div>
                    <label for="belt" class="block text-xs text-gray-500">Faixa</label>
                    <select id="belt" name="belt" class="mt-1 rounded-md border-gray-300 text-sm">
                        <option value="">Todas</option>
                        @foreach ($belts as $b)
                            <option value="{{ $b->value }}" @selected(request('belt') === $b->value)>{{ $b->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="block text-xs text-gray-500">Situação</label>
                    <select id="status" name="status" class="mt-1 rounded-md border-gray-300 text-sm">
                        <option value="">Todas</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <x-secondary-button type="submit">Filtrar</x-secondary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Nome</th>
                            <th class="px-4 py-3">Faixa atual</th>
                            <th class="px-4 py-3">Última graduação</th>
                            <th class="px-4 py-3">Idade</th>
                            <th class="px-4 py-3">Situação</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($students as $s)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3"><a href="{{ route('students.show', $s) }}" class="font-medium text-gray-900 hover:underline">{{ $s->name }}</a></td>
                                <td class="px-4 py-3"><x-belt-badge :graduation="$s->currentGraduation" /></td>
                                <td class="px-4 py-3 text-gray-600">{{ $s->currentGraduation?->graduated_at->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $s->age }}</td>
                                <td class="px-4 py-3">
                                    <span class="{{ $s->status->value === 'ativo' ? 'text-emerald-700' : 'text-gray-500' }}">{{ $s->status->label() }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Nenhum aluno encontrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $students->links() }}
        </div>
    </div>
</x-app-layout>
