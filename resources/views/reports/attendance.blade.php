<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Assiduidade</h2>
    </x-slot>
    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div>
                    <label for="de" class="block text-xs text-gray-500">De</label>
                    <input id="de" name="de" type="date" value="{{ $from->toDateString() }}" class="mt-1 rounded-md border-gray-300 text-sm">
                </div>
                <div>
                    <label for="ate" class="block text-xs text-gray-500">Até</label>
                    <input id="ate" name="ate" type="date" value="{{ $to->toDateString() }}" class="mt-1 rounded-md border-gray-300 text-sm">
                </div>
                <div>
                    <label for="ordem" class="block text-xs text-gray-500">Ordenar por</label>
                    <select id="ordem" name="ordem" class="mt-1 rounded-md border-gray-300 text-sm">
                        <option value="percent" @selected($ordem === 'percent')>Menor assiduidade</option>
                        <option value="faltas" @selected($ordem === 'faltas')>Mais faltas</option>
                        <option value="nome" @selected($ordem === 'nome')>Nome</option>
                    </select>
                </div>
                <x-secondary-button type="submit">Aplicar</x-secondary-button>
                <div class="ms-auto text-sm text-gray-600">
                    {{ $sessions }} aulas no período · média {{ $media !== null ? number_format($media, 0).'%' : '—' }}
                </div>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Aluno</th>
                            <th class="px-4 py-3">Faixa</th>
                            <th class="px-4 py-3 text-right">Presenças</th>
                            <th class="px-4 py-3 text-right">Faltas</th>
                            <th class="px-4 py-3 text-right">Justif.</th>
                            <th class="px-4 py-3 w-48">Assiduidade</th>
                            <th class="px-4 py-3">Última presença</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($rows as $r)
                            @php($low = \App\Services\AttendanceReport::isLow($r['percent'], $r['registradas']))
                            <tr class="{{ $low ? 'bg-red-50' : '' }}">
                                <td class="px-4 py-3"><a href="{{ route('students.show', $r['student']) }}" class="font-medium text-gray-900 hover:underline">{{ $r['student']->name }}</a></td>
                                <td class="px-4 py-3"><x-belt-badge :graduation="$r['student']->currentGraduation" /></td>
                                <td class="px-4 py-3 text-right">{{ $r['presentes'] }}</td>
                                <td class="px-4 py-3 text-right">{{ $r['ausentes'] }}</td>
                                <td class="px-4 py-3 text-right text-gray-500">{{ $r['justificadas'] }}</td>
                                <td class="px-4 py-3">
                                    @if ($r['percent'] === null)
                                        <span class="text-gray-400">sem registros</span>
                                    @else
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 flex-1 rounded-full bg-gray-200" role="img" aria-label="{{ $r['percent'] }}%">
                                                <div class="h-2 rounded-full {{ $low ? 'bg-red-500' : 'bg-emerald-500' }}" style="width: {{ $r['percent'] }}%"></div>
                                            </div>
                                            <span class="w-10 text-right font-medium {{ $low ? 'text-red-600' : '' }}">{{ number_format($r['percent'], 0) }}%</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $r['ultima_presenca'] ? \Illuminate\Support\Carbon::parse($r['ultima_presenca'])->format('d/m/Y') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Nenhum aluno ativo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-gray-500">Assiduidade = presenças ÷ (presenças + faltas). Faltas justificadas não entram na conta. Em vermelho: abaixo de {{ \App\Services\AttendanceReport::LOW_THRESHOLD }}% com pelo menos {{ \App\Services\AttendanceReport::MIN_CLASSES_FOR_ALERT }} aulas registradas.</p>
        </div>
    </div>
</x-app-layout>
