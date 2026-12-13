<?php

namespace App\Modules\Settings\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
    ];

    /**
     * Get setting value with type casting
     */
    public function getValueAttribute($value)
    {
        if ($value === null) {
            return null;
        }
        
        $type = $this->attributes['type'] ?? 'string';
        
        return match($type) {
            'integer' => (int) $value,
            'boolean' => (bool) $value,
            'json' => json_decode($value, true),
            default => $value,
        };
    }

    /**
     * Set setting value with type conversion
     */
    public function setValueAttribute($value)
    {
        $type = $this->attributes['type'] ?? 'string';
        
        $this->attributes['value'] = match($type) {
            'json' => json_encode($value),
            'boolean' => $value ? '1' : '0',
            'integer' => (string) $value,
            default => (string) $value,
        };
    }

    /**
     * Get setting by key
     */
    public static function get(string $key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        if (!$setting) {
            return $default;
        }
        
        $type = $setting->attributes['type'] ?? 'string';
        $rawValue = $setting->attributes['value'] ?? null;
        
        if ($rawValue === null) {
            return $default;
        }
        
        return match($type) {
            'integer' => (int) $rawValue,
            'boolean' => (bool) $rawValue,
            'json' => json_decode($rawValue, true),
            default => $rawValue,
        };
    }
}
