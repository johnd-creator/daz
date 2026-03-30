<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parameter extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'parameter_code', // Kode legacy untuk kompatibilitas
        'legacy_normalization_enabled',
        'legacy_normalize_formula',
        'legacy_maintenance_enabled',
        'name',
        'threshold',
        'warning_threshold',
        'critical_threshold',
        'maintenance_threshold',
        'unit',
        'formula',
        'normalize',      // Formula normalisasi
        'correction',     // Boolean flag untuk koreksi
        'adjust',         // Formula adjustment
        'constant',       // Konstanta koreksi
        'color',          // Warna untuk UI
        'modbus_address', // Alamat Modbus register
        'modbus_datatype', // Tipe data Modbus
        'modbus_register_type', // Tipe register
        'modbus_word_order',
        'modbus_byte_order',
        'modbus_address_base',
        'modbus_zero_based',
        'status',
        'cerobong_id',
    ];

    protected $casts = [
        'threshold' => 'decimal:10',
        'warning_threshold' => 'decimal:10',
        'critical_threshold' => 'decimal:10',
        'maintenance_threshold' => 'decimal:10',
        'constant' => 'decimal:10',
        'legacy_normalization_enabled' => 'boolean',
        'legacy_maintenance_enabled' => 'boolean',
        'correction' => 'boolean',
        'modbus_address_base' => 'integer',
        'modbus_zero_based' => 'boolean',
    ];

    public function getThresholdLevelsAttribute(): array
    {
        return [
            'warning' => $this->warning_threshold !== null ? (float) $this->warning_threshold : null,
            'critical' => $this->critical_threshold !== null
                ? (float) $this->critical_threshold
                : ($this->threshold !== null ? (float) $this->threshold : null),
            'maintenance' => $this->maintenance_threshold !== null ? (float) $this->maintenance_threshold : null,
        ];
    }

    public function cerobong(): BelongsTo
    {
        return $this->belongsTo(Cerobong::class);
    }

    public function sensorData(): HasMany
    {
        return $this->hasMany(SensorData::class, 'parameter_code', 'code');
    }

    public function formulaHistory(): HasMany
    {
        return $this->hasMany(ParameterFormulaHistory::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeByCode(Builder $query, string $code): Builder
    {
        return $query->where('code', $code);
    }

    public function scopeByCerobong(Builder $query, int $cerobongId): Builder
    {
        return $query->where('cerobong_id', $cerobongId);
    }
}
