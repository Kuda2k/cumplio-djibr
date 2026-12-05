<?php

namespace App\Providers;

use App\Djibr\Core\ContextoSesion;
use App\Http\Middleware\CoreContextEntry;
use App\Http\Middleware\DevFakeContext;
use App\Http\Middleware\EnsureCoreSession;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Http\Kernel as KernelContract;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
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
        // Fechas inmutables en todo Eloquent y en now() (PLAN: CarbonImmutable).
        Date::use(CarbonImmutable::class);

        // GET /reportes: 30 por minuto y por usuario (PLAN §10).
        RateLimiter::for('reportes', fn (Request $request) => Limit::perMinute(30)->by(
            ContextoSesion::contexto()?->usuarioId ?? $request->ip(),
        ));

        // POST /data/cargas: 10 por minuto y por usuario (PLAN §10).
        RateLimiter::for('cargas', fn (Request $request) => Limit::perMinute(10)->by(
            ContextoSesion::contexto()?->usuarioId ?? $request->ip(),
        ));

        $kernel = $this->app->make(KernelContract::class);

        if (! $kernel instanceof Kernel) {
            return;
        }

        // Solo en local y con DJIBR_DEV_CTX=demo; en cualquier otro entorno ni se registra (PLAN §8.2).
        // Va antes de EnsureCoreSession para que esta ya encuentre el ctx. Se hace aquí y no en
        // bootstrap/app.php porque allí el .env todavía no está cargado.
        if (DevFakeContext::habilitado($this->app->environment(), config('djibr.dev_ctx'))) {
            $kernel->appendMiddlewareToGroup('web', DevFakeContext::class);
        }

        // Al final del grupo web (después de StartSession y CSRF) y antes de exigir sesión (PLAN §8.2).
        $kernel->appendMiddlewareToGroup('web', CoreContextEntry::class);
        $kernel->appendMiddlewareToGroup('web', EnsureCoreSession::class);
    }
}
