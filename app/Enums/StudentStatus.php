<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Ativo = 'ativo';
    case Inativo = 'inativo';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
