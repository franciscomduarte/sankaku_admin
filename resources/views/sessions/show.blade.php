<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Chamada · {{ $session->trained_on->format('d/m/Y') }} · {{ $session->timeLabel() }}</h2>
                <p class="text-sm text-gray-500">{{ $session->name }}@if ($session->notes) · {{ $session->notes }}@endif</p>
            </div>
            @if (auth()->user()->isAdmin())
                <form method="POST" action="{{ route('sessions.destroy', $session) }}" onsubmit="return confirm('Remover esta aula e a chamada dela?')">
                    @csrf @method('DELETE')
                    <button class="text-sm text-red-600 hover:underline">Remover aula</button>
                </form>
            @endif
        </div>
    </x-slot>

    @php($colors = ['presente' => 'peer-checked:bg-emerald-600 peer-checked:text-white', 'ausente' => 'peer-checked:bg-red-600 peer-checked:text-white', 'justificada' => 'peer-checked:bg-amber-500 peer-checked:text-white'])
    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8"
             x-data="{ setAll(v) { $root.querySelectorAll('input[type=radio][value=' + v + ']').forEach(r => r.checked = true) } }">
            @if ($students->isEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm text-gray-600">
                    Não há alunos ativos. <a href="{{ route('students.create') }}" class="underline">Cadastre os alunos</a> para fazer a chamada.
                </div>
            @else
                <form method="POST" action="{{ route('sessions.attendance', $session) }}" class="bg-white shadow-sm sm:rounded-lg">
                    @csrf @method('PUT')
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 p-4">
                        <p class="text-sm text-gray-600">{{ $students->count() }} alunos · toque para marcar</p>
                        <div class="flex gap-2">
                            <button type="button" @click="setAll('presente')" class="rounded-md border border-gray-300 px-3 py-1.5 text-xs hover:bg-gray-50">Todos presentes</button>
                            <button type="button" @click="setAll('ausente')" class="rounded-md border border-gray-300 px-3 py-1.5 text-xs hover:bg-gray-50">Todos ausentes</button>
                        </div>
                    </div>
                    <ul class="divide-y divide-gray-100">
                        @foreach ($students as $st)
                            @php($current = old('attendance.'.$st->id, $existing[$st->id] ?? 'ausente'))
                            <li class="p-4 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $st->name }}</p>
                                    <p class="mt-0.5"><x-belt-badge :graduation="$st->currentGraduation" /></p>
                                </div>
                                <div class="flex overflow-hidden rounded-md border border-gray-300 text-sm" role="radiogroup" aria-label="Presença de {{ $st->name }}">
                                    @foreach ($statuses as $status)
                                        <label class="cursor-pointer">
                                            <input type="radio" class="peer sr-only" name="attendance[{{ $st->id }}]" value="{{ $status->value }}" @checked($current === $status->value)>
                                            <span class="block px-3 py-2 min-w-[4.5rem] text-center text-gray-700 hover:bg-gray-50 peer-focus-visible:ring-2 peer-focus-visible:ring-gray-900 {{ $colors[$status->value] }}">{{ $status->value === 'justificada' ? 'Justif.' : $status->label() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <div class="border-t border-gray-100 p-4 flex items-center gap-3">
                        <x-primary-button>Salvar chamada</x-primary-button>
                        <a href="{{ route('sessions.index') }}" class="text-sm text-gray-600 hover:underline">Voltar</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
