<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SensorData extends Model
{
    use HasFactory;

    protected $fillable = [
        'parameter_code',
        'stack_id',
        'avg_value',
        'min_value',
        'max_value',
        'count',
        'waktu',
        'sent_to_cems',
        'sent_to_klhk',
    ];

    protected $casts = [
        'avg_value' => 'decimal:10',
        'min_value' => 'decimal:10',
        'max_value' => 'decimal:10',
        'waktu' => 'datetime',
        'sent_to_cems' => 'boolean',
    ];

    public function cerobong(): BelongsTo
    {
        return $this->belongsTo(Cerobong::class, 'stack_id', 'stack_id');
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(Parameter::class, 'parameter_code', 'code');
    }

    public function scopeByStack(Builder $query, string $stackId): Builder
    {
        return $query->where('stack_id', $stackId);
    }

    public function scopeByParameter(Builder $query, string $parameterCode): Builder
    {
        return $query->where('parameter_code', $parameterCode);
    }

    public function scopeByParameters(Builder $query, array $parameterCodes): Builder
    {
        return $query->whereIn('parameter_code', $parameterCodes);
    }

    public function scopeByDateRange(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('waktu', [$from, $to]);
    }

    public function scopeNotSentToCEMS(Builder $query): Builder
    {
        return $query->where('sent_to_cems', false);
    }

    public function scopePendingKLHK(Builder $query): Builder
    {
        return $query->whereNull('sent_to_klhk')
            ->orWhere('sent_to_klhk', 'pending');
    }
}
