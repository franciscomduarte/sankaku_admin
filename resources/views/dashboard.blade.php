<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Início</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">Alunos ativos</p>
                    <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $activeCount }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">Aulas (30 dias)</p>
                    <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $sessionsCount }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm text-gray-500">Assiduidade média (30 dias)</p>
                    <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $avg !== null ? number_format($avg, 0, ',', '.').'%' : '—' }}</p>
                </div>
                <a href="{{ route('sessions.create') }}" class="bg-gray-900 text-white shadow-sm sm:rounded-lg p-5 flex flex-col justify-between hover:bg-gray-800">
                    <p class="text-sm text-gray-300">Hoje no tatame</p>
                    <p class="mt-1 text-lg font-semibold">Fazer chamada →</p>
                </a>
            </div>

            <div class="grid lg:grid-cols-2 gap-6">
                <section class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900">Alunos por faixa</h3>
                    <ul class="mt-4 space-y-2">
                        @forelse (\App\Enums\Belt::cases() as $belt)
                            <li class="flex items-center justify-between text-sm">
                                <span class="inline-flex items-center gap-2">
                                    <span class="h-3 w-3 rounded-full border border-gray-300" style="background: {{ $belt->color() }}"></span>{{ $belt->label() }}
                                </span>
                                <span class="font-medium">{{ $byBelt[$belt->value] ?? 0 }}</span>
                            </li>
                        @endforeach
                        @if (($byBelt['sem'] ?? 0) > 0)
                            <li class="flex items-center justify-between text-sm text-amber-700">
                                <span>Sem faixa registrada</span><span class="font-medium">{{ $byBelt['sem'] }}</span>
                            </li>
                        @endif
                    </ul>
                </section>

                <section class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900">Atenção à assiduidade <span class="text-xs font-normal text-gray-500">(abaixo de {{ \App\Services\AttendanceReport::LOW_THRESHOLD }}% nos últimos 30 dias)</span></h3>
                    @if ($lowRows->isEmpty())
                        <p class="mt-4 text-sm text-gray-500">Ninguém em alerta. Os alunos precisam de pelo menos {{ \App\Services\AttendanceReport::MIN_CLASSES_FOR_ALERT }} aulas registradas no período para entrar aqui.</p>
                    @else
                        <ul class="mt-4 divide-y divide-gray-100">
                            @foreach ($lowRows as $r)
                                <li class="py-2 flex items-center justify-between text-sm">
                                    <a href="{{ route('students.show', $r['student']) }}" class="text-gray-900 hover:underline">{{ $r['student']->name }}</a>
                                    <span class="text-red-600 font-medium">{{ number_format($r['percent'], 0) }}% · {{ $r['presentes'] }}/{{ $r['presentes'] + $r['ausentes'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            <section class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">Últimas aulas</h3>
                    <a href="{{ route('sessions.index') }}" class="text-sm text-gray-600 hover:underline">Ver todas</a>
                </div>
                @if ($recentSessions->isEmpty())
                    <p class="mt-4 text-sm text-gray-500">Nenhuma aula registrada ainda.</p>
                @else
                    <ul class="mt-4 divide-y divide-gray-100">
                        @foreach ($recentSessions as $s)
                            <li class="py-2 flex items-center justify-between text-sm">
                                <a href="{{ route('sessions.show', $s) }}" class="hover:underline">{{ $s->trained_on->format('d/m/Y') }} · {{ $s->timeLabel() }} · {{ $s->name }}</a>
                                <span class="text-gray-600">{{ $s->presentes_count }} presentes</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
