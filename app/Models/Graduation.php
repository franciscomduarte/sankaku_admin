<?php

namespace App\Models;

use App\Enums\Belt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Graduation extends Model
{
    protected $fillable = ['student_id', 'belt', 'degree', 'graduated_at', 'professor_id', 'notes'];

    protected function casts(): array
    {
        return [
            'belt' => Belt::class,
            'degree' => 'integer',
            'graduated_at' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function professor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'professor_id');
    }

    public function label(): string
    {
        return $this->belt->label().($this->degree > 0 ? ' · '.$this->degree.'º grau' : '');
    }
}
