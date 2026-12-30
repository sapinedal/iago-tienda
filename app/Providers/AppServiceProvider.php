<?php

namespace App\Providers;

use App\Models\Categoria;
use App\Models\Coleccion;
use App\Models\Componente;
use App\Models\Cupon;
use App\Models\Foto;
use App\Models\Producto;
use App\Models\Variante;
use App\Models\Video;
use App\Policies\CatalogoPolicy;
use App\Support\Ajustes;
use Filament\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Ajustes::class);
    }

    public function boot(): void
    {
        foreach ([Categoria::class, Coleccion::class, Producto::class, Foto::class, Video::class, Variante::class, Cupon::class, Componente::class] as $modelo) {
            Gate::policy($modelo, CatalogoPolicy::class);
        }
        if ($proxies = config('app.proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : explode(',', $proxies));
        }
        Password::defaults(fn () => Password::min(10));
        Table::configureUsing(fn (Table $tabla) => $tabla->stackedOnMobile()
            ->filtersTriggerAction(fn (Action $action) => $action->extraAttributes(fn () => ['class' => $tabla->isFiltered() ? '' : 'sin-filtros'])));
        Model::preventLazyLoading(! $this->app->isProduction());
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
