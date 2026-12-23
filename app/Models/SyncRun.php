<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncRun extends Model
{
    protected $guarded = [];

    protected $casts = [
        'cursor' => 'array',
        'stop_requested' => 'boolean',
        'heartbeat_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function object(): BelongsTo
    {
        return $this->belongsTo(SyncObject::class, 'sync_object_id');
    }

    public function statusLabel(): string
    {
        return ['queued' => 'В очереди', 'running' => 'Идёт', 'success' => 'Успешно', 'failed' => 'Ошибка', 'stopped' => 'Остановлено'][$this->status] ?? $this->status;
    }

    public function modeLabel(): string
    {
        return ['full' => 'Полная', 'history' => 'История', 'reload' => 'Перезагрузка по месяцам', 'quick' => 'Свежие данные', 'recent' => 'Проверка последних дней', 'snapshot' => 'Снимок', 'sample' => 'Проба 100'][$this->mode] ?? $this->mode;
    }
}
