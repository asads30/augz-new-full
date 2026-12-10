<?php

namespace App\Providers;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // API routes should never redirect to a login page
        AuthenticationException::redirectUsing(fn() => null);

        // Реестр: у каждого лимита свой счётчик (обычный throttle:N,1 делит один счётчик на IP
        // между всеми маршрутами — просмотр списков съедал бы лимит проверки)
        RateLimiter::for('registry-check', fn (Request $r) => Limit::perMinute(30)->by('registry-check|'.$r->ip()));
        RateLimiter::for('registry-list', fn (Request $r) => Limit::perMinute(120)->by('registry-list|'.$r->ip()));
        RateLimiter::for('registry-open', fn (Request $r) => Limit::perMinute(60)->by('registry-open|'.($r->header('X-Api-Key') ? sha1($r->header('X-Api-Key')) : $r->ip())));
        RateLimiter::for('registry-report', fn (Request $r) => Limit::perMinute(5)->by('registry-report|'.$r->ip()));
    }
}
