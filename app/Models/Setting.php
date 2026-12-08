<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * A site-wide value edited in the admin (Settings → Help & support).
 * Setting::get('support_phone') — cached; saving clears the cache.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('settings'));
        static::deleted(fn () => Cache::forget('settings'));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = rescue(fn () => Cache::rememberForever('settings', fn () => static::query()->pluck('value', 'key')->all()), [], false);

        return $all[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** "Find a mentor" in the web app and the phone app: switched on in the admin (Settings → Help & support). Off by default. */
    public static function mentorsEnabled(): bool
    {
        return (bool) static::get('mentors_enabled', false);
    }

    /** The "Ask Rihla" chat. Off by default: the chat button then opens plain search instead. */
    public static function chatEnabled(): bool
    {
        return (bool) static::get('chat_enabled', false);
    }

    /** Parts of the apps the team can switch on and off. */
    public static function features(): array
    {
        return ['mentors' => static::mentorsEnabled(), 'chat' => static::chatEnabled()];
    }

    /** Help & support contacts, as the apps show them. Telegram without "@"; phone as typed. */
    public static function support(): array
    {
        $telegram = ltrim(trim((string) static::get('support_telegram', config('cms.support_telegram'))), '@');
        $phone = trim((string) static::get('support_phone', ''));

        return [
            'telegram' => $telegram ?: null,
            'telegram_url' => $telegram ? 'https://t.me/'.$telegram : null,
            'phone' => $phone ?: null,
            'phone_url' => $phone ? 'tel:'.preg_replace('/[^0-9+]/', '', $phone) : null,
        ];
    }
}
