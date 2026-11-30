<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Presente = 'presente';
    case Ausente = 'ausente';
    case Justificada = 'justificada';

    public function label(): string
    {
        return match ($this) {
            self::Presente => 'Presente',
            self::Ausente => 'Ausente',
            self::Justificada => 'Falta justificada',
        };
    }
}
