<?php

namespace App\Livewire;

use App\Models\SyncObject;
use Illuminate\Support\Collection;

trait EditsSchedule
{
    public string $scheduleType = 'daily';

    public $intervalMinutes = 120;

    public string $dailyAt = '02:00';

    protected function scheduleData(): array
    {
        $this->validate([
            'scheduleType' => 'required|in:daily,interval,manual',
            'intervalMinutes' => 'required_if:scheduleType,interval|integer|min:5|max:10080',
            'dailyAt' => ['required_if:scheduleType,daily', 'string', 'max:100', function ($attribute, $value, $fail) {
                if ($this->scheduleType === 'daily' && ! SyncObject::parseTimes((string) $value)) {
                    $fail('Время в формате 02:00 или 02:00, 14:30.');
                }
            }],
        ], [
            'intervalMinutes.*' => 'От 5 до 10080 минут.',
            'dailyAt.required_if' => 'Укажите время.',
        ]);

        return ['schedule_type' => $this->scheduleType]
            + ($this->scheduleType === 'interval' ? ['interval_minutes' => (int) $this->intervalMinutes] : [])
            + ($this->scheduleType === 'daily' ? ['daily_at' => implode(', ', SyncObject::parseTimes($this->dailyAt))] : []);
    }

    /** Save the same changes on many objects and recalculate their next start. */
    protected function applyTo(Collection $objects, array $changes): void
    {
        foreach ($objects as $object) {
            $object->fill($changes);
            $object->next_run_at = $object->computeNextRun();
            $object->save();
        }
    }
}
