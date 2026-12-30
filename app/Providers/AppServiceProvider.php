<?php

namespace App\Providers;

use App\Support\Permisos;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Marcas de tiempo en español: creado_en / actualizado_en
        Blueprint::macro('marcasDeTiempo', function () {
            /** @var Blueprint $this */
            $this->timestamp('creado_en')->useCurrent();
            $this->timestamp('actualizado_en')->nullable()->useCurrentOnUpdate();
        });
        Blueprint::macro('creadoEn', function () {
            /** @var Blueprint $this */
            $this->timestamp('creado_en')->useCurrent();
        });
        // Usuario que hizo algo: FK opcional a usuarios
        Blueprint::macro('usuario', function (string $columna, bool $nulo = true) {
            /** @var Blueprint $this */
            $c = $this->foreignId($columna);
            return $nulo ? $c->nullable()->constrained('usuarios')->nullOnDelete() : $c->constrained('usuarios');
        });

        // Permisos: @can('camas.asignar') y Gate::allows() usan la matriz del sistema
        Gate::before(fn ($usuario, string $permiso) => Permisos::tiene($usuario, $permiso) ?: null);
        Blade::if('puede', fn (string ...$permisos) => Permisos::alguno(auth()->user(), $permisos));

        Paginator::defaultView('partes.paginacion');
    }
}
