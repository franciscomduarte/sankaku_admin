<?php

namespace Database\Seeders;

use App\Models\ClassSchedule;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Horários reais divulgados no site: seg e qua 8h–9h30 e 20h–21h30; sáb 10h30–12h.
     * Os professores são criados com: php artisan sankaku:professor
     */
    public function run(): void
    {
        $slots = [
            [1, '08:00', '09:30'], [1, '20:00', '21:30'],
            [3, '08:00', '09:30'], [3, '20:00', '21:30'],
            [6, '10:30', '12:00'],
        ];

        foreach ($slots as [$weekday, $start, $end]) {
            $day = ClassSchedule::WEEKDAYS[$weekday];
            ClassSchedule::firstOrCreate(
                ['weekday' => $weekday, 'starts_at' => $start],
                ['name' => "Jiu-Jitsu · {$day} {$start}", 'ends_at' => $end, 'active' => true],
            );
        }
    }
}
