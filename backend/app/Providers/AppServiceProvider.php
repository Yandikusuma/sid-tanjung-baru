<?php

namespace App\Providers;

use App\Services\DashboardService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('api-auth', function (Request $request) {
            $identifier = Str::lower(trim((string) ($request->input('identifier') ?? $request->input('email') ?? $request->input('login') ?? $request->input('nik') ?? '')));

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        RateLimiter::for('api-general', function (Request $request) {
            return Limit::perMinute(60)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api-verify', function (Request $request) {
            return Limit::perMinute(30)->by((string) $request->ip());
        });

        View::composer('layouts.admin', function ($view): void {
            if (auth()->check()) {
                $view->with('sidebarCounts', app(DashboardService::class)->getSidebarCounts());
            } else {
                $view->with('sidebarCounts', [
                    'surat_menunggu_verifikasi' => 0,
                    'surat_menunggu_persetujuan' => 0,
                    'pengaduan_aktif' => 0,
                ]);
            }
        });
    }
}
