<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Nova chamada</h2>
    </x-slot>
    @php($field = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm')
    <div class="py-8">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('sessions.store') }}" x-data="{ schedule: '{{ old('class_schedule_id') }}' }" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                @csrf
                <div>
                    <x-input-label for="trained_on" value="Data do treino" />
                    <input id="trained_on" name="trained_on" type="date" required max="{{ now()->toDateString() }}" value="{{ old('trained_on', $date) }}" class="{{ $field }}">
                    <x-input-error :messages="$errors->get('trained_on')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="class_schedule_id" value="Horário da turma" />
                    <select id="class_schedule_id" name="class_schedule_id" x-model="schedule" class="{{ $field }}">
                        <option value="">Outro horário (informar abaixo)</option>
                        @foreach ($schedules as $sc)
                            <option value="{{ $sc->id }}">{{ $sc->weekdayLabel() }} · {{ $sc->timeLabel() }} · {{ $sc->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('class_schedule_id')" class="mt-2" />
                </div>
                <div x-show="schedule === ''" class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <x-input-label for="name" value="Nome da aula" />
                        <input id="name" name="name" type="text" value="{{ old('name') }}" class="{{ $field }}">
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="starts_at" value="Hora de início" />
                        <input id="starts_at" name="starts_at" type="time" value="{{ old('starts_at') }}" class="{{ $field }}">
                        <x-input-error :messages="$errors->get('starts_at')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-input-label for="notes" value="Observação (opcional)" />
                    <input id="notes" name="notes" type="text" maxlength="255" value="{{ old('notes') }}" class="{{ $field }}">
                </div>
                <div class="flex items-center gap-3">
                    <x-primary-button>Abrir chamada</x-primary-button>
                    <a href="{{ route('sessions.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
