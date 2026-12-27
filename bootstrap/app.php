<?php

use App\Console\Commands\PerencanaanEtlCommand;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web.php',
            __DIR__.'/../routes/penduduk/web.php',
            __DIR__.'/../routes/Kesehatan/web.php',
            __DIR__.'/../routes/Ekonomi-Pangan/web.php',
            __DIR__.'/../routes/Sda-Lingkungan/web.php',
            __DIR__.'/../routes/Perencanaan/web.php',
            __DIR__.'/../routes/Ketenagakerjaan/web.php',
            __DIR__.'/../routes/Ketangguhan-Bencana/web.php',
            __DIR__.'/../routes/Infrastruktur/web.php',
            __DIR__.'/../routes/Dinsos/web.php',


            // ðŸ“Œ NANTI TAMBAHKAN MODUL LAIN DI SINI (WEB)
            // __DIR__.'/../routes/sosial/web.php',
            // __DIR__.'/../routes/kesehatan/web.php',
            // __DIR__.'/../routes/pendidikan/web.php'
        ],
        api: [
            __DIR__.'/../routes/api.php',
            __DIR__.'/../routes/penduduk/api.php',
            __DIR__.'/../routes/dispenda/api.php',

            // ðŸ“Œ NANTI TAMBAHKAN MODUL LAIN DI SINI (API)
            // __DIR__.'/../routes/sosial/api.php',
            // __DIR__.'/../routes/kesehatan/api.php',
            // __DIR__.'/../routes/pendidikan/api.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Wajib dipanggil: closure ini yang memasang middleware group 'web' & 'api'.
    // Menghapus pemanggilannya membuat route gagal dengan "Target class [web] does not exist".
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withCommands([
        PerencanaanEtlCommand::class,
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
