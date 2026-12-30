<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\Response;

/**
 * Ejecuta una pantalla escrita como en el MDN original (PHP que imprime HTML con layout_inicio / layout_fin)
 * y la entrega como respuesta de Laravel:
 *   - si usó layout_inicio(): su contenido va dentro del diseño (menú, barra, avisos);
 *   - si imprimió una página completa (documentos para imprimir): se entrega tal cual;
 *   - si regresó una respuesta (redirección, JSON, vista, descarga): se entrega esa.
 * ir(), requiere_permiso() y abort() cortan la ejecución con una excepción; aquí se limpian los búferes.
 */
class PaginaPhp
{
    public static function correr(callable $pagina): Response
    {
        $nivel = ob_get_level();
        $GLOBALS['mdn_layout'] = null;
        $GLOBALS['menu_compacto'] = false;
        ob_start();
        try {
            $r = $pagina();
        } catch (\Throwable $e) {
            while (ob_get_level() > $nivel) ob_end_clean();
            throw $e;
        }
        while (ob_get_level() > $nivel + 1) ob_end_flush();   // layout_inicio sin layout_fin
        $suelto = ob_get_clean();

        if ($r instanceof Response) return $r;
        if ($r instanceof \Illuminate\Contracts\Support\Responsable || $r instanceof \Illuminate\Contracts\View\View) return response($r);
        $l = $GLOBALS['mdn_layout'] ?? null;
        if ($l && isset($l['contenido'])) {
            return response()->view('pagina', $l + ['contenido' => $l['contenido'] . $suelto]);
        }
        return response($suelto);
    }
}
