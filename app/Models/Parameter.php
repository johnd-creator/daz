<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parameter extends Model
{
    protected $fillable = [
        'code',
        'parameter_code', // Kode legacy untuk kompatibilitas
        'name',
        'threshold',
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
        'status',
        'cerobong_id',
    ];

    protected $casts = [
        'threshold' => 'decimal:10',
        'constant' => 'decimal:10',
        'correction' => 'boolean',
    ];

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
