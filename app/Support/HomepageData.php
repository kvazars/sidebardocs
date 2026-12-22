<?php

namespace App\Support;

use App\Models\About;
use App\Models\Content;
use Illuminate\Support\Facades\Cache;

class HomepageData
{
    private const TTL_SECONDS = 60;
    private const ABOUT_CACHE_KEY = 'homepage_about_v1';
    private const CONTENT_CACHE_KEY = 'homepage_content_v1';

    public static function about()
    {
        try {
            return Cache::store('file')->remember(
                self::ABOUT_CACHE_KEY,
                self::TTL_SECONDS,
                fn() => About::first()
            );
        } catch (\Throwable $e) {
            return About::first();
        }
    }

    public static function content()
    {
        try {
            return Cache::store('file')->remember(
                self::CONTENT_CACHE_KEY,
                self::TTL_SECONDS,
                fn() => Content::first()
            );
        } catch (\Throwable $e) {
            return Content::first();
        }
    }

    public static function forget(): void
    {
        try {
            $store = Cache::store('file');
            $store->forget(self::ABOUT_CACHE_KEY);
            $store->forget(self::CONTENT_CACHE_KEY);
        } catch (\Throwable $e) {
            // Кэш недоступен — данные будут прочитаны из БД.
        }
    }
}
