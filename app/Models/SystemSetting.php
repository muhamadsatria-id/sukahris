<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Penyimpanan pengaturan key-value (termasuk API key terenkripsi).
 * Pemakaian: SystemSetting::get('company_name'), SystemSetting::put('key', 'nilai', 'grup', secret: true)
 */
class SystemSetting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_secret' => 'boolean'];
    }

    private static function all_(): array
    {
        return Cache::rememberForever('system_settings', fn () => static::query()->get()
            ->mapWithKeys(fn (self $s) => [$s->key => ['v' => $s->value, 's' => (bool) $s->is_secret]])
            ->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all_();

        if (! array_key_exists($key, $all) || $all[$key]['v'] === null || $all[$key]['v'] === '') {
            return $default;
        }

        if ($all[$key]['s']) {
            try {
                return Crypt::decryptString($all[$key]['v']);
            } catch (\Throwable) {
                return $default;
            }
        }

        return $all[$key]['v'];
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $v = static::get($key);

        return $v === null ? $default : in_array($v, ['1', 1, true, 'true'], true);
    }

    public static function put(string $key, mixed $value, string $group = 'general', bool $secret = false): void
    {
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        } elseif (is_array($value)) {
            $value = json_encode($value);
        } elseif ($value !== null) {
            $value = (string) $value;
        }

        if ($secret && filled($value)) {
            $value = Crypt::encryptString($value);
        }

        static::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group, 'is_secret' => $secret]);
        Cache::forget('system_settings');
    }
}
