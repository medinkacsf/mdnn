<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Bitácora (NOM-024): quién hizo qué, cuándo, desde qué IP y con qué dispositivo. Tabla auditoria.
 * Se llama en cada acción importante: entrar, ver un expediente, firmar, editar, imprimir, exportar…
 */
class Auditoria
{
    public static function registrar(string $accion, ?string $tabla = null, $registroId = null, ?array $despues = null, ?array $antes = null, ?int $usuarioId = null, ?string $detalle = null): void
    {
        $r = request();
        DB::table('auditoria')->insert([
            'id_usua'     => $usuarioId ?? auth()->id(),
            'accion'      => $accion,
            'tabla'       => $tabla,
            'registro'    => $registroId === null ? null : (string) $registroId,
            'antes'       => $antes === null ? null : json_encode($antes, JSON_UNESCAPED_UNICODE),
            'despues'     => $despues === null ? null : json_encode($despues, JSON_UNESCAPED_UNICODE),
            'detalle'     => $detalle === null ? null : mb_substr($detalle, 0, 255),
            'ip'          => $r?->ip(),
            'dispositivo' => mb_substr((string) $r?->userAgent(), 0, 255) ?: null,
        ]);
    }
}
