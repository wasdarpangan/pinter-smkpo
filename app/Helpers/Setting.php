<?php
use App\Models\Setting;

class SettingHelper
{
    public static function get($key)
    {
        return cache()->rememberForever('setting.' . $key, function () use ($key) {
            $setting = Setting::where('key', $key)->first();
            return $setting ? $setting->value : null;
        });
    }

    public static function set($key, $value)
    {
        $setting = Setting::where('key', $key)->first();
        if (!$setting) {
            $setting = new Setting();
            $setting->key = $key;
        }
        $setting->value = $value;
        $setting->save();

        cache()->forever('setting.' . $key, $value);
    }
}
