<?php
// Buscador de pacientes para agendar citas: responde JSON [{"texto": "Exp. … · NOMBRE", "tel": "…"}].
requiere_permiso('citas.programar');
$q = trim((string) ($_GET['q'] ?? ''));
$r = [];
if (mb_strlen($q) >= 2) {
    foreach (buscar_pacientes($q, 12) as $p) {
        $r[] = ['texto' => 'Exp. ' . $p['expediente'] . ' · ' . mb_strtoupper(trim($p['nombre'] . ' ' . $p['primer_apellido'] . ' ' . ($p['segundo_apellido'] ?? ''))),
                'tel' => $p['telefono'] ?? '', 'edad' => $p['edad'] ?? null];
    }
}
return response()->json($r, 200, ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE);
