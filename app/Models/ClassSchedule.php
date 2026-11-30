<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassSchedule extends Model
{
    public const WEEKDAYS = [
        0 => 'Domingo', 1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta',
        4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado',
    ];

    protected $fillable = ['name', 'weekday', 'starts_at', 'ends_at', 'active'];

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'active' => 'boolean'];
    }

    public function weekdayLabel(): string
    {
        return self::WEEKDAYS[$this->weekday];
    }

    public function timeLabel(): string
    {
        return substr($this->starts_at, 0, 5).'–'.substr($this->ends_at, 0, 5);
    }
}
