<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
          if (DB::connection() instanceof \Illuminate\Database\SQLiteConnection) {
            $pdo = DB::connection()->getPdo();
            
            // Создаем пользовательскую функцию UPPER для кириллицы
            $pdo->sqliteCreateFunction('upper', function ($string) {
                if ($string === null) {
                    return null;
                }
                return mb_convert_case($string, MB_CASE_UPPER, 'UTF-8');
            }, 1);
            
            // Создаем пользовательскую функцию LOWER для кириллицы
            $pdo->sqliteCreateFunction('lower', function ($string) {
                if ($string === null) {
                    return null;
                }
                return mb_convert_case($string, MB_CASE_LOWER, 'UTF-8');
            }, 1);
        }

        Sanctum::authenticateAccessTokensUsing(function ($token, bool $isValid) {
            if (!$token instanceof PersonalAccessToken) {
                return $isValid;
            }

            if ($token->expires_at && $token->expires_at->isPast()) {
                $token->delete();
                return false;
            }

            if ($isValid) {
                $ttlDays = (int) config('sanctum.token_ttl_days', 7);
                $newExpiry = now()->addDays($ttlDays);

                if (!$token->expires_at || $token->expires_at->lt($newExpiry->copy()->subHour())) {
                    $token->forceFill(['expires_at' => $newExpiry])->save();
                }

                $this->pruneExpiredTokens();
            }

            return $isValid;
        });
    }

    private function pruneExpiredTokens(): void
    {
        try {
            if (!Cache::store('file')->add('sanctum_expired_tokens_prune', now()->timestamp, 600)) {
                return;
            }

            PersonalAccessToken::query()
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', now())
                ->delete();
        } catch (\Throwable $e) {
            // Ошибка очистки не должна блокировать авторизацию.
        }
    }
}
