<?php

use App\Http\Controllers\AccesoController;
use App\Http\Controllers\Administrativo;
use App\Http\Controllers\Api\CatalogosController;
use App\Http\Controllers\Camas\MapaCamas;
use App\Http\Controllers\Configuracion;
use App\Http\Controllers\Pacientes\Busqueda;
use App\Http\Controllers\PaginaPhpController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\PerfilController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AccesoController::class, 'formulario'])->name('login');
    Route::post('/login', [AccesoController::class, 'entrar'])->name('login.entrar');
});

// Logos y encabezados guardados en img_sistema (también los usa la pantalla de entrada)
Route::get('/sistema/imagen/{clave}', [InicioController::class, 'imagenSistema'])->name('sistema.imagen');
Route::match(['get', 'post'], '/salir', [AccesoController::class, 'salir'])->name('salir');

/*
 * Módulos que ya trabajan sobre la base anterior (SIMA + campos nuevos).
 * Los demás muestran "en adaptación" hasta su entrega.
 */
const MODULOS_LISTOS = ['configuracion', 'medico', 'enfermeria', 'administrativo', 'camas', 'estudios'];

Route::middleware(['auth', 'clave.temporal'])->group(function () {
    $listo = fn (string $m) => in_array($m, MODULOS_LISTOS, true);
    $pendiente = function (string $m) {
        $r = Route::get("/$m", [InicioController::class, 'pendiente'])->defaults('modulo', $m);
        if (!str_contains($m, '/')) $r->name("modulo.$m");
        Route::get("/$m/{resto}", [InicioController::class, 'pendiente'])->where('resto', '.*')->defaults('modulo', $m);
    };
    Route::redirect('/', '/inicio');
    Route::get('/inicio', [InicioController::class, 'inicio'])->name('inicio');

    // Mi perfil
    Route::get('/perfil', [PerfilController::class, 'ver'])->name('perfil');
    Route::post('/perfil/clave', [PerfilController::class, 'clave'])->name('perfil.clave');
    Route::post('/perfil/datos', [PerfilController::class, 'datos'])->name('perfil.datos');
    Route::get('/perfil/preferencias', [PerfilController::class, 'preferencias'])->name('perfil.preferencias');
    Route::post('/perfil/preferencias', [PerfilController::class, 'guardarPreferencias'])->name('perfil.preferencias.guardar');
    Route::get('/usuarios/{usuario}/foto', [PerfilController::class, 'foto'])->name('usuarios.foto');

    Route::post('/auditoria/impresion', [InicioController::class, 'impresion'])->name('auditoria.impresion');

    Route::get('/usuarios/{usuario}/firma', [PerfilController::class, 'firma'])->name('usuarios.firma');

    // Búsqueda general de pacientes (buscador de la barra superior)
    if ($listo('administrativo')) Route::get('/pacientes', Busqueda::class)->name('pacientes');
    else Route::get('/pacientes', [InicioController::class, 'pendiente'])->defaults('modulo', 'administrativo')->name('pacientes');

    // Respuestas JSON para los formularios
    Route::get('/api/municipios', [CatalogosController::class, 'municipios']);
    Route::get('/api/codigo-postal', [CatalogosController::class, 'codigoPostal']);
    Route::get('/catalogos/buscar', [CatalogosController::class, 'buscar']);

    // ---------------------------------------------------------------- Administrativo
    if ($listo('administrativo')) {
    Route::get('/administrativo', function () {
        $s = admin_secciones();
        if (!$s) requiere_permiso('pacientes');
        return redirect(url(reset($s)[2]));
    })->name('modulo.administrativo');
    Route::prefix('administrativo')->group(function () {
        Route::match(['get', 'post'], '/pacientes', Administrativo\PacientesLista::class);
        Route::match(['get', 'post'], '/pacientes/nuevo', Administrativo\PacienteNuevo::class);
        Route::match(['get', 'post'], '/pacientes/ficha', Administrativo\PacienteFicha::class);
        Route::match(['get', 'post'], '/cuentas', Administrativo\CuentasLista::class);
        Route::match(['get', 'post'], '/cuentas/cuenta', Administrativo\Cuenta::class);
        Route::match(['get', 'post'], '/cuentas/corte', Administrativo\CorteCaja::class);
        Route::match(['get', 'post'], '/censo', Administrativo\Censo::class);
        Route::match(['get', 'post'], '/servicios', Administrativo\Servicios::class);
        // Pago de servicios externos: una atención de dat_ingreso con área EXTERNO (sus estudios llegan a Laboratorio e Imagen)
        Route::match(['get', 'post'], '/externos', Administrativo\ExternosLista::class);
        Route::match(['get', 'post'], '/externos/pago', Administrativo\ExternoPago::class);
        Route::get('/documentos/hoja_frontal', Administrativo\HojaFrontal::class);
    });
    } else $pendiente('administrativo');

    // ---------------------------------------------------------------- Mapa de camas
    if ($listo('camas')) Route::match(['get', 'post'], '/camas', MapaCamas::class)->name('modulo.camas');
    else $pendiente('camas');

    // ---------------------------------------------------------------- Configuración
    Route::match(['get', 'post'], '/configuracion', Configuracion\Catalogos::class)->name('modulo.configuracion');
    Route::prefix('configuracion')->group(function () {
        Route::match(['get', 'post'], '/roles', Configuracion\Roles::class);
        Route::match(['get', 'post'], '/permisos_persona', Configuracion\PermisosPersona::class);
        Route::get('/auditoria', Configuracion\Auditoria::class);
        Route::get('/catalogos_nom', Configuracion\CatalogosNom::class);
    });

    // ---------------------------------------------------------------- Clínicos (Médico, Enfermería, Expediente, Agendas, Laboratorio e Imagen)
    // Cada ruta abre su pantalla en resources/php/paginas/<archivo>.php
    $pagina = function (string $url, string $archivo, ?string $nombre = null) {
        $r = Route::match(['get', 'post'], $url, PaginaPhpController::class)->defaults('archivo', $archivo);
        if ($nombre) $r->name($nombre);
    };
    if ($listo('medico')) {
    $pagina('/medico', 'medico/index', 'modulo.medico');
    $pagina('/medico/paciente', 'medico/paciente');
    $pagina('/medico/imprimir', 'medico/imprimir');
    } else $pendiente('medico');
    if ($listo('enfermeria')) {
    $pagina('/enfermeria', 'enfermeria/index', 'modulo.enfermeria');
    $pagina('/enfermeria/paciente', 'enfermeria/paciente');
    $pagina('/enfermeria/hoja', 'enfermeria/hoja');
    } else $pendiente('enfermeria');
    if ($listo('medico')) {
    $pagina('/expediente/nota', 'expediente/nota');          // lleva a la nota dentro de Médico o Enfermería
    }
    // Expediente completo (con cuenta y estudios): llega con Administrativo
    Route::get('/expediente', [InicioController::class, 'pendiente'])->defaults('modulo', 'expediente')->name('modulo.expediente');
    Route::get('/expediente/signos', [InicioController::class, 'pendiente'])->defaults('modulo', 'expediente');
    // Agendas y quirófano: siguiente entrega
    foreach (['medico/agenda', 'medico/quirofano', 'enfermeria/agenda', 'enfermeria/quirofano', 'agenda'] as $m) $pendiente($m);
    if ($listo('estudios')) {
    $pagina('/estudios', 'estudios/index', 'modulo.estudios');
    $pagina('/estudios/archivo', 'estudios/archivo');
    $pagina('/estudios/solicitud', 'estudios/solicitud');
    $pagina('/laboratorio', 'laboratorio/index');
    $pagina('/imagenologia', 'imagenologia/index');

    } else { $pendiente('estudios'); $pendiente('laboratorio'); $pendiente('imagenologia'); }
    // Farmacia (stock, stock_ceye, entradas, cart_almacen, ventas_publico de SIMA)
    $pagina('/farmacia', 'farmacia/index', 'modulo.farmacia');
    Route::match(['get', 'post'], '/farmacia/catalogo/{cual?}', \App\Http\Controllers\Farmacia\Catalogo::class)->where('cual', 'materiales');
});
