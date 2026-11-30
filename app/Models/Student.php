<?php

namespace App\Models;

use App\Enums\Belt;
use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'birth_date', 'phone', 'email', 'guardian_name', 'guardian_phone',
        'cbjj_number', 'started_at', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'started_at' => 'date',
            'status' => StudentStatus::class,
        ];
    }

    public function graduations(): HasMany
    {
        return $this->hasMany(Graduation::class)->orderByDesc('graduated_at')->orderByDesc('id');
    }

    /** Graduação mais recente = faixa e grau atuais. */
    public function currentGraduation(): HasOne
    {
        return $this->hasOne(Graduation::class)->ofMany(['graduated_at' => 'max', 'id' => 'max']);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', StudentStatus::Ativo->value);
    }

    public function getAgeAttribute(): int
    {
        return $this->birth_date->age;
    }

    public function isMinor(): bool
    {
        return $this->birth_date->age < 18;
    }

    public function getBeltAttribute(): ?Belt
    {
        return $this->currentGraduation?->belt;
    }
}
