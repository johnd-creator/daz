<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Config extends Model
{
    protected $fillable = [
        'key',
        'value',
        'description',
        'type',
        'group',
        'is_encrypted',
    ];

    protected $casts = [
        'is_encrypted' => 'boolean',
    ];

    protected $hidden = [
        'is_encrypted',
    ];

    public function scopeByGroup(Builder $query, string $group): Builder
    {
        return $query->where('group', $group);
    }

    public function scopeByKey(Builder $query, string $key): Builder
    {
        return $query->where('key', $key);
    }

    public function getValueAttribute(string $value): mixed
    {
        if ($this->is_encrypted) {
            try {
                $value = decrypt($value);
            } catch (\Exception $e) {
                return null;
            }
        }

        return $this->castValue($value);
    }

    public function setValueAttribute(mixed $value): void
    {
        if ($this->is_encrypted) {
            $this->attributes['value'] = encrypt($value);
        } else {
            $this->attributes['value'] = $value;
        }
    }

    private function castValue(string $value): mixed
    {
        return match ($this->type) {
            'integer', 'int' => (int) $value,
            'boolean', 'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'float', 'double', 'decimal' => (float) $value,
            'json', 'array' => json_decode($value, true),
            default => $value,
        };
    }

    public static function getValueByKey(string $key, mixed $default = null): mixed
    {
        $config = self::byKey($key)->first();

        return $config?->value ?? $default;
    }
}
