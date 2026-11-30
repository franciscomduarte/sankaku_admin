<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $student->name }}</h2>
                <p class="mt-1"><x-belt-badge :graduation="$student->currentGraduation" /></p>
            </div>
            <a href="{{ route('students.edit', $student) }}" class="text-sm text-gray-700 hover:underline">Editar cadastro</a>
        </div>
    </x-slot>

    @php($field = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm')
    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                {{-- Graduações --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900">Histórico de graduações</h3>
                    @if ($student->graduations->isEmpty())
                        <p class="mt-3 text-sm text-amber-700">Nenhuma faixa registrada. Registre abaixo a faixa atual do aluno (com a data em que a recebeu).</p>
                    @else
                        <ol class="mt-4 space-y-3">
                            @foreach ($student->graduations as $g)
                                <li class="flex items-start justify-between gap-3 text-sm">
                                    <div>
                                        <x-belt-badge :graduation="$g" />
                                        <span class="ml-2 text-gray-700">{{ $g->graduated_at->format('d/m/Y') }}</span>
                                        @if ($loop->first)<span class="ml-1 text-xs text-gray-500">(atual)</span>@endif
                                        <p class="mt-1 text-xs text-gray-500">
                                            @if ($g->professor)por {{ $g->professor->name }}@endif
                                            @if ($g->notes) · {{ $g->notes }}@endif
                                        </p>
                                    </div>
                                    @if (auth()->user()->isAdmin())
                                        <form method="POST" action="{{ route('graduations.destroy', $g) }}" onsubmit="return confirm('Remover esta graduação?')">
                                            @csrf @method('DELETE')
                                            <button class="text-xs text-red-600 hover:underline">Remover</button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    <form method="POST" action="{{ route('graduations.store', $student) }}" class="mt-6 border-t border-gray-100 pt-5 grid gap-4 sm:grid-cols-4">
                        @csrf
                        <div>
                            <x-input-label for="belt" value="Faixa" />
                            <select id="belt" name="belt" class="{{ $field }}">
                                @foreach ($belts as $b)
                                    <option value="{{ $b->value }}" @selected(old('belt', $student->currentGraduation?->belt->value) === $b->value)>{{ $b->label() }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('belt')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="degree" value="Grau" />
                            <select id="degree" name="degree" class="{{ $field }}">
                                @for ($i = 0; $i <= 6; $i++)
                                    <option value="{{ $i }}" @selected((int) old('degree', 0) === $i)>{{ $i === 0 ? 'Sem grau' : $i.'º grau' }}</option>
                                @endfor
                            </select>
                            <x-input-error :messages="$errors->get('degree')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="graduated_at" value="Data" />
                            <input id="graduated_at" name="graduated_at" type="date" required max="{{ now()->toDateString() }}" value="{{ old('graduated_at', now()->toDateString()) }}" class="{{ $field }}">
                            <x-input-error :messages="$errors->get('graduated_at')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="notes" value="Observação" />
                            <input id="notes" name="notes" type="text" maxlength="255" value="{{ old('notes') }}" class="{{ $field }}">
                        </div>
                        <div class="sm:col-span-4">
                            <x-primary-button>Registrar graduação</x-primary-button>
                        </div>
                    </form>
                </section>

                {{-- Presenças recentes --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900">Últimas presenças</h3>
                    @if ($recent->isEmpty())
                        <p class="mt-3 text-sm text-gray-500">Sem registros de chamada ainda.</p>
                    @else
                        <ul class="mt-3 divide-y divide-gray-100 text-sm">
                            @foreach ($recent as $a)
                                <li class="py-2 flex justify-between">
                                    <a href="{{ route('sessions.show', $a->session) }}" class="hover:underline">{{ $a->session->trained_on->format('d/m/Y') }} · {{ $a->session->name }}</a>
                                    <span class="{{ $a->status->value === 'presente' ? 'text-emerald-700' : ($a->status->value === 'ausente' ? 'text-red-600' : 'text-amber-600') }}">{{ $a->status->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            <aside class="space-y-6">
                <section class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900">Assiduidade <span class="text-xs font-normal text-gray-500">(90 dias)</span></h3>
                    <p class="mt-3 text-3xl font-semibold {{ \App\Services\AttendanceReport::isLow($percent, $presentes + $ausentes) ? 'text-red-600' : 'text-gray-900' }}">{{ $percent !== null ? number_format($percent, 0).'%' : '—' }}</p>
                    <dl class="mt-3 text-sm text-gray-600 space-y-1">
                        <div class="flex justify-between"><dt>Presenças</dt><dd>{{ $presentes }}</dd></div>
                        <div class="flex justify-between"><dt>Faltas</dt><dd>{{ $ausentes }}</dd></div>
                        <div class="flex justify-between"><dt>Justificadas</dt><dd>{{ $justificadas }}</dd></div>
                        <div class="flex justify-between"><dt>Última presença</dt><dd>{{ $ultima ? \Illuminate\Support\Carbon::parse($ultima)->format('d/m/Y') : '—' }}</dd></div>
                    </dl>
                </section>

                <section class="bg-white shadow-sm sm:rounded-lg p-6 text-sm">
                    <h3 class="font-semibold text-gray-900">Dados</h3>
                    <dl class="mt-3 space-y-2 text-gray-700">
                        <div><dt class="text-xs text-gray-500">Nascimento</dt><dd>{{ $student->birth_date->format('d/m/Y') }} ({{ $student->age }} anos)</dd></div>
                        <div><dt class="text-xs text-gray-500">Início na equipe</dt><dd>{{ $student->started_at?->format('d/m/Y') ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Telefone</dt><dd>{{ $student->phone ?: '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">E-mail</dt><dd>{{ $student->email ?: '—' }}</dd></div>
                        @if ($student->isMinor() || $student->guardian_name)
                            <div><dt class="text-xs text-gray-500">Responsável</dt><dd>{{ $student->guardian_name ?: '—' }} · {{ $student->guardian_phone ?: '—' }}</dd></div>
                        @endif
                        <div><dt class="text-xs text-gray-500">Número CBJJ</dt><dd>{{ $student->cbjj_number ?: '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Situação</dt><dd>{{ $student->status->label() }}</dd></div>
                        @if ($student->notes)<div><dt class="text-xs text-gray-500">Observações</dt><dd class="whitespace-pre-line">{{ $student->notes }}</dd></div>@endif
                    </dl>
                </section>
            </aside>
        </div>
    </div>
</x-app-layout>
