<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cerobong extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'stack_id',
        'status',
        'send_to_klhk',
        'maintenance_from',
        'maintenance_to',
        'description',
    ];

    protected $casts = [
        'send_to_klhk' => 'boolean',
        'maintenance_from' => 'datetime',
        'maintenance_to' => 'datetime',
    ];

    protected $appends = [
        'is_under_maintenance',
    ];

    public function parameters(): HasMany
    {
        return $this->hasMany(Parameter::class);
    }

    public function sensorData(): HasMany
    {
        return $this->hasMany(SensorData::class, 'stack_id', 'stack_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeMaintenance(Builder $query): Builder
    {
        return $query->where('status', 'maintenance');
    }

    public function scopeSendingToKLHK(Builder $query): Builder
    {
        return $query->where('send_to_klhk', true);
    }

    public function getIsUnderMaintenanceAttribute(): bool
    {
        if ($this->status !== 'maintenance') {
            return false;
        }

        if (! $this->maintenance_from || ! $this->maintenance_to) {
            return false;
        }

        return now()->between($this->maintenance_from, $this->maintenance_to);
    }
}
