<?php

namespace Ades4827\Sprintflow\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Datetime column split in date and time, for a date picker and a time picker bound to the same attribute.
 *
 * Reading returns ['carbon' => Carbon, 'date' => 'Y-m-d', 'time' => 'H:i:s'] (null when empty).
 * Writing accepts that array (time as H:i or H:i:s), a Carbon instance or a parsable string.
 *
 * protected $casts = ['publish_at' => DateAndTimeCast::class];
 *
 * <flux:date-picker wire:model="state.publish_at.date" />
 * <flux:time-picker wire:model="state.publish_at.time" />
 */
class DateAndTimeCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     * @return array{carbon: Carbon, date: string, time: string}|null
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if (! $value) {
            return null;
        }

        $datetime = Carbon::parse($value);

        return [
            'carbon' => $datetime,
            'date' => $datetime->format('Y-m-d'),
            'time' => $datetime->format('H:i:s'),
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            $dateString = $value['date'] ?? null;
            $timeString = $value['time'] ?? null;

            if (! $dateString) {
                return null;
            }

            if (! $timeString) {
                return Carbon::createFromFormat('Y-m-d', $dateString)->startOfDay();
            }

            $timeString = strlen($timeString) === 5 ? "$timeString:00" : $timeString;

            return Carbon::createFromFormat('Y-m-d H:i:s', "$dateString $timeString");
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }

        return Carbon::parse($value);
    }
}
