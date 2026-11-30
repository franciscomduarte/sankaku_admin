@php
    $field = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900';
    $date = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '';
@endphp
<div class="grid gap-6 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-input-label for="name" value="Nome completo" />
        <input id="name" name="name" type="text" required value="{{ old('name', $student->name) }}" class="{{ $field }}">
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="birth_date" value="Data de nascimento" />
        <input id="birth_date" name="birth_date" type="date" required value="{{ old('birth_date', $date($student->birth_date)) }}" class="{{ $field }}">
        <x-input-error :messages="$errors->get('birth_date')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="started_at" value="Início na equipe" />
        <input id="started_at" name="started_at" type="date" value="{{ old('started_at', $date($student->started_at)) }}" class="{{ $field }}">
        <x-input-error :messages="$errors->get('started_at')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="phone" value="Telefone / WhatsApp" />
        <input id="phone" name="phone" type="tel" inputmode="tel" placeholder="(61) 99999-9999" value="{{ old('phone', $student->phone) }}" class="{{ $field }}">
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="email" value="E-mail" />
        <input id="email" name="email" type="email" value="{{ old('email', $student->email) }}" class="{{ $field }}">
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <fieldset class="sm:col-span-2 rounded-md border border-gray-200 p-4">
        <legend class="px-2 text-sm font-medium text-gray-700">Responsável <span class="font-normal text-gray-500">(obrigatório para menores de 18 anos)</span></legend>
        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <x-input-label for="guardian_name" value="Nome do responsável" />
                <input id="guardian_name" name="guardian_name" type="text" value="{{ old('guardian_name', $student->guardian_name) }}" class="{{ $field }}">
                <x-input-error :messages="$errors->get('guardian_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="guardian_phone" value="Telefone do responsável" />
                <input id="guardian_phone" name="guardian_phone" type="tel" inputmode="tel" value="{{ old('guardian_phone', $student->guardian_phone) }}" class="{{ $field }}">
                <x-input-error :messages="$errors->get('guardian_phone')" class="mt-2" />
            </div>
        </div>
    </fieldset>

    <div>
        <x-input-label for="cbjj_number" value="Número CBJJ (opcional)" />
        <input id="cbjj_number" name="cbjj_number" type="text" value="{{ old('cbjj_number', $student->cbjj_number) }}" class="{{ $field }}">
        <x-input-error :messages="$errors->get('cbjj_number')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="status" value="Situação" />
        <select id="status" name="status" class="{{ $field }}">
            @foreach (\App\Enums\StudentStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected(old('status', $student->status?->value ?? 'ativo') === $s->value)>{{ $s->label() }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>
    <div class="sm:col-span-2">
        <x-input-label for="notes" value="Observações" />
        <textarea id="notes" name="notes" rows="3" class="{{ $field }}">{{ old('notes', $student->notes) }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>
</div>
