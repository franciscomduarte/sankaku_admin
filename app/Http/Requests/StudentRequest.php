<?php

namespace App\Http\Requests;

use App\Enums\StudentStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'cbjj_number' => ['nullable', 'string', 'max:30'],
            'started_at' => ['nullable', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::enum(StudentStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'birth_date' => 'data de nascimento',
            'phone' => 'telefone',
            'email' => 'e-mail',
            'guardian_name' => 'nome do responsável',
            'guardian_phone' => 'telefone do responsável',
            'cbjj_number' => 'número CBJJ',
            'started_at' => 'início na equipe',
            'notes' => 'observações',
        ];
    }

    /** Menores de 18 anos precisam de responsável com telefone. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $birth = $this->date('birth_date');
                if (! $birth || $birth->age >= 18) {
                    return;
                }
                if (! filled($this->input('guardian_name'))) {
                    $validator->errors()->add('guardian_name', 'Informe o responsável: o aluno é menor de 18 anos.');
                }
                if (! filled($this->input('guardian_phone'))) {
                    $validator->errors()->add('guardian_phone', 'Informe o telefone do responsável: o aluno é menor de 18 anos.');
                }
            },
        ];
    }
}
