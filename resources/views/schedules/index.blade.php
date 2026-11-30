<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Horários das turmas</h2>
    </x-slot>
    @php($field = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm')
    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr><th class="px-4 py-3">Dia</th><th class="px-4 py-3">Horário</th><th class="px-4 py-3">Nome</th><th class="px-4 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($schedules as $sc)
                            <tr class="{{ $sc->active ? '' : 'text-gray-400' }}">
                                <td class="px-4 py-3">{{ $sc->weekdayLabel() }}</td>
                                <td class="px-4 py-3">{{ $sc->timeLabel() }}</td>
                                <td class="px-4 py-3">{{ $sc->name }}</td>
                                <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                                    <form method="POST" action="{{ route('schedules.update', $sc) }}" class="inline">@csrf @method('PUT')<button class="text-gray-700 hover:underline">{{ $sc->active ? 'Desativar' : 'Ativar' }}</button></form>
                                    <form method="POST" action="{{ route('schedules.destroy', $sc) }}" class="inline" onsubmit="return confirm('Remover este horário? As aulas já registradas continuam.')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Remover</button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">Nenhum horário cadastrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('schedules.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 grid gap-4 sm:grid-cols-4">
                @csrf
                <h3 class="sm:col-span-4 font-semibold text-gray-900">Novo horário</h3>
                <div class="sm:col-span-2">
                    <x-input-label for="name" value="Nome" />
                    <input id="name" name="name" type="text" required value="{{ old('name') }}" class="{{ $field }}" placeholder="Jiu-Jitsu · Sexta 19h">
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <x-input-label for="weekday" value="Dia da semana" />
                    <select id="weekday" name="weekday" class="{{ $field }}">
                        @foreach (\App\Models\ClassSchedule::WEEKDAYS as $n => $label)
                            <option value="{{ $n }}" @selected((int) old('weekday', 1) === $n)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="starts_at" value="Início" />
                    <input id="starts_at" name="starts_at" type="time" required value="{{ old('starts_at') }}" class="{{ $field }}">
                    <x-input-error :messages="$errors->get('starts_at')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="ends_at" value="Fim" />
                    <input id="ends_at" name="ends_at" type="time" required value="{{ old('ends_at') }}" class="{{ $field }}">
                    <x-input-error :messages="$errors->get('ends_at')" class="mt-1" />
                </div>
                <div class="sm:col-span-4"><x-primary-button>Adicionar horário</x-primary-button></div>
            </form>
        </div>
    </div>
</x-app-layout>
