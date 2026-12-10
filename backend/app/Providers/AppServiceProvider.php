<?php

namespace App\Providers;

use App\Services\DashboardService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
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
