@props(['type'])
<div class="space-y-3">
    <div>
        <label class="label" for="scheduleType">Когда загружать</label>
        <select class="field" id="scheduleType" wire:model.live="scheduleType">
            <option value="daily">Каждый день в указанное время</option>
            <option value="interval">Через равные промежутки</option>
            <option value="manual">Только вручную</option>
        </select>
    </div>
    @if ($type === 'daily')
        <div>
            <label class="label" for="dailyAt">Время</label>
            <input class="field" id="dailyAt" wire:model="dailyAt" placeholder="02:00, 14:00">
            <p class="hint mt-1">Можно несколько через запятую.</p>
            @error('dailyAt') <p class="error" role="alert">{{ $message }}</p> @enderror
        </div>
    @elseif ($type === 'interval')
        <div>
            <label class="label" for="intervalMinutes">Интервал, минут</label>
            <input class="field" id="intervalMinutes" type="number" min="5" max="10080" wire:model="intervalMinutes">
            @error('intervalMinutes') <p class="error" role="alert">{{ $message }}</p> @enderror
        </div>
    @endif
</div>
