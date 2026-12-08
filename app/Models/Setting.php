<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    /**
     * Retrieve a setting value or return a default.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $record = self::query()->where('key', $key)->first();

        return $record !== null && $record->value !== null && $record->value !== ''
            ? $record->value
            : $default;
    }

    /**
     * Retrieve all settings as an associative key => value map.
     *
     * @return array<string, string|null>
     */
    public static function allMap(): array
    {
        return self::query()->pluck('value', 'key')->all();
    }

    public static function setValue(string $key, ?string $value, string $group = 'general'): self
    {
        return self::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );
    }
}
