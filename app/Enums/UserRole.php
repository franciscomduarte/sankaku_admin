<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Professor = 'professor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Professor => 'Professor',
        };
    }
}
