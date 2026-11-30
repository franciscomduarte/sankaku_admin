<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Aulas e chamada</h2>
            <a href="{{ route('sessions.create') }}" class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">Nova chamada</a>
        </div>
    </x-slot>
    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Data</th>
                            <th class="px-4 py-3">Aula</th>
                            <th class="px-4 py-3">Presentes</th>
                            <th class="px-4 py-3">Chamada</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($sessions as $s)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3"><a href="{{ route('sessions.show', $s) }}" class="font-medium text-gray-900 hover:underline">{{ $s->trained_on->format('d/m/Y') }} · {{ $s->timeLabel() }}</a></td>
                                <td class="px-4 py-3 text-gray-700">{{ $s->name }}</td>
                                <td class="px-4 py-3">{{ $s->presentes_count }} / {{ $s->registros_count }}</td>
                                <td class="px-4 py-3">
                                    @if ($s->registros_count === 0)<span class="text-amber-700">pendente</span>@else<span class="text-emerald-700">feita</span>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">Nenhuma aula registrada. Comece por “Nova chamada”.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $sessions->links() }}
        </div>
    </div>
</x-app-layout>
