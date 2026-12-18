<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'prevent-back' => PreventBackHistory::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tautan kuitansi tidak valid atau sudah kedaluwarsa.'], 403);
            }

            return response()->view('errors.403', [
                'exception' => new HttpException(
                    403,
                    'Tautan kuitansi tidak valid, sudah diubah, atau masa berlakunya telah berakhir.'
                ),
            ], 403);
        });

        // Tangani error SQLSTATE 45000 dari stored procedure agar tampil sebagai pesan UI yang ramah.
        $exceptions->render(function (QueryException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            $sqlState = $e->errorInfo[0] ?? null;
            $driverCode = $e->errorInfo[1] ?? null;
            $rawMessage = $e->errorInfo[2] ?? $e->getMessage();

            if ($sqlState === '45000' || $driverCode === 1644) {
                return back()
                    ->withInput()
                    ->with('toast_error', $rawMessage);
            }

            if ($driverCode === 1451) {
                return back()
                    ->with('toast_error', 'Data tidak dapat dihapus karena masih digunakan oleh transaksi atau riwayat lain.');
            }

            if ($driverCode === 1062) {
                return back()
                    ->withInput()
                    ->with('toast_error', 'Data duplikat terdeteksi. Pastikan kode, NIS, atau periode belum terdaftar.');
            }

            return null;
        });
    })->create();
