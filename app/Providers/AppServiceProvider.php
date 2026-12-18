<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // Batasi akses tautan kuitansi publik maksimal 20 kali per menit per kuitansi.
        RateLimiter::for('kuitansi-publik', function (Request $request): Limit {
            $transaksi = $request->route('transaksi');
            $id = is_object($transaksi) ? $transaksi->getKey() : (string) $transaksi;

            return Limit::perMinute(20)->by('kuitansi-publik:'.$id);
        });
    }
}
