<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Parameter Formula History Model
 *
 * KONSEP: Audit trail untuk tracking perubahan formula parameter.
 * Use case:
 * - Compliance dan audit reporting
 * - Rollback ke versi sebelumnya
 * - Analisis trending perubahan formula
 * - Troubleshooting masalah data quality
 */
class ParameterFormulaHistory extends Model
{
    protected $table = 'parameter_formula_history';

    protected $fillable = [
        'parameter_id',
        'user_id',
        'normalize',
        'adjust',
        'constant',
        'correction',
        'formula',
        'change_reason',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'constant' => 'decimal:10',
        'correction' => 'boolean',
    ];

    /**
     * Parameter yang terkait dengan history ini.
     */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(Parameter::class);
    }

    /**
     * User yang melakukan perubahan.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope untuk mendapatkan history terbaru.
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Scope untuk filter oleh parameter tertentu.
     */
    public function scopeForParameter($query, int $parameterId)
    {
        return $query->where('parameter_id', $parameterId);
    }

    /**
     * Scope untuk filter oleh user tertentu.
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Get formula snapshot sebagai array.
     */
    public function getSnapshotAttribute(): array
    {
        return [
            'normalize' => $this->normalize,
            'adjust' => $this->adjust,
            'constant' => $this->constant,
            'correction' => $this->correction,
            'formula' => $this->formula,
        ];
    }

    /**
     * Restore formula snapshot ke parameter.
     * Method ini untuk rollback functionality.
     */
    public function restoreToParameter(): bool
    {
        $parameter = $this->parameter;

        if (!$parameter) {
            return false;
        }

        return $parameter->update([
            'normalize' => $this->normalize,
            'adjust' => $this->adjust,
            'constant' => $this->constant,
            'correction' => $this->correction,
            'formula' => $this->formula,
        ]);
    }
}
