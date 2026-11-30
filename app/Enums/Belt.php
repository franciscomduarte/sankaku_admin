<?php

namespace App\Enums;

enum Belt: string
{
    case Branca = 'branca';
    case Azul = 'azul';
    case Roxa = 'roxa';
    case Marrom = 'marrom';
    case Preta = 'preta';

    public function label(): string
    {
        return 'Faixa-'.$this->value;
    }

    /** Cor do selo da faixa. */
    public function color(): string
    {
        return match ($this) {
            self::Branca => '#F5F5F5',
            self::Azul => '#1d4ed8',
            self::Roxa => '#7e22ce',
            self::Marrom => '#78350f',
            self::Preta => '#111111',
        };
    }

    public function textColor(): string
    {
        return $this === self::Branca ? '#111111' : '#ffffff';
    }

    /** Máximo de graus na faixa (a preta vai além). */
    public function maxDegrees(): int
    {
        return $this === self::Preta ? 6 : 4;
    }
}
