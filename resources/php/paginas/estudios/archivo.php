<?php
// Entrega el archivo de resultado de un estudio solo a quien puede verlo.
$e = fila('SELECT id, tipo, atencion_id, descripcion, resultado_archivo FROM ' . est_vista('estudios') . ' WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
if (!$e || !$e['resultado_archivo']) abort(404, 'Archivo no encontrado.');
if (!estudios_puede_ver($e['tipo'])) abort(403, 'No tienes permiso para ver este estudio.');
// Los resultados nuevos se guardan en storage/app/private/estudios; los de SIMA en su carpeta (MDN_RESULTADOS_SIMA en .env)
$ruta = estudios_ruta_archivo($e);
if (!$ruta) abort(404, 'Archivo no encontrado. Si el resultado se subió en SIMA, indica su carpeta en MDN_RESULTADOS_SIMA del archivo .env.');
auditar('estudio.ver_archivo', EST_TABLAS[$e['tipo']][1], (int) $e['id'] % EST_BASE, ['registro' => $e['descripcion']]);
return response()->file($ruta, [
    'Content-Disposition' => 'inline; filename="estudio-' . (int) $e['id'] . '.' . pathinfo($ruta, PATHINFO_EXTENSION) . '"',
    'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
]);
