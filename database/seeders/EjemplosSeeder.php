<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Pacientes FICTICIOS para probar Médico y Enfermería mientras se adapta Administrativo.
 * Se guardan en paciente y dat_ingreso (con su cama en cat_camas), como lo haría admisión.
 * Solo se cargan si no hay ningún paciente. Para quitarlos: php artisan db:seed --class=EjemplosSeeder (con QUITAR=1).
 */
class EjemplosSeeder extends Seeder
{
    public const PACIENTES = [
        // nombre, apellido 1, apellido 2, sexo, nacimiento, sangre, alergias, motivo, área de cama, aseguradora, tipo
        ['MARÍA FERNANDA', 'EJEMPLO', 'PRUEBA', 'Mujer', '1985-03-14', 'O+', 'PENICILINA', 'DOLOR ABDOMINAL EN FOSA ILIACA DERECHA', 'HOSPITALIZACIÓN', 'TRATAMIENTO MEDICO'],
        ['JOSÉ LUIS', 'DEMO', 'FICTICIO', 'Hombre', '1958-11-02', 'A+', 'NINGUNA', 'DESCONTROL GLUCÉMICO', 'HOSPITALIZACIÓN', 'TRATAMIENTO MEDICO'],
        ['ANA SOFÍA', 'MUESTRA', 'EJEMPLO', 'Mujer', '1992-07-25', 'B+', 'NINGUNA', 'TRABAJO DE PARTO', 'HOSPITALIZACIÓN', 'QUIRURGICO'],
        ['ROBERTO', 'PRUEBA', 'DEMO', 'Hombre', '1971-01-30', 'O-', 'SULFAS', 'NEUMONÍA ADQUIRIDA EN LA COMUNIDAD', 'TERAPIA INTENSIVA', 'TRATAMIENTO MEDICO'],
        ['LUCÍA', 'FICTICIA', 'MUESTRA', 'Mujer', '2001-09-09', 'A-', 'NINGUNA', 'TRAUMATISMO DE TOBILLO DERECHO', 'OBSERVACIÓN', 'TRATAMIENTO MEDICO'],
    ];

    public function run(): void
    {
        if (getenv('QUITAR')) { $this->quitar(); return; }
        if (DB::table('paciente')->exists()) { $this->command?->getOutput()->writeln('  Ya hay pacientes; no se agregan ejemplos.'); return; }
        $medico = DB::table('reg_usuarios')->where('id_rol', 2)->orderBy('id_usua')->value('id_usua') ?? 1;
        $enf = DB::table('reg_usuarios')->where('id_rol', 3)->orderBy('id_usua')->value('id_usua') ?? 1;
        $aseg = DB::table('cat_aseg')->orderBy('id_aseg')->value('aseg') ?? 'PARTICULAR';
        foreach (self::PACIENTES as $i => [$nom, $pa, $sa, $sexo, $nac, $sangre, $alergias, $motivo, $area, $tipo]) {
            $exp = DB::table('paciente')->insertGetId([
                'curp' => '', 'papell' => $pa, 'sapell' => $sa, 'nom_pac' => $nom, 'fecnac' => $nac,
                'edad' => (string) (new \DateTime($nac))->diff(new \DateTime())->y, 'sexo' => $sexo, 'tip_san' => $sangre,
                'nac' => 'MEXICANA', 'dir' => 'DOMICILIO DE EJEMPLO', 'tel' => '5500000000', 'fecha' => now(), 'p_activo' => 'SI',
                'resp' => 'FAMILIAR DE EJEMPLO', 'paren' => 'HIJO(A)', 'tel_resp' => '5500000001', 'edociv' => 'CASADO(A)', 'ocup' => 'EMPLEADO(A)',
            ]);
            $ingreso = now()->subDays(3 - min($i, 3))->subHours($i * 2);
            $a = DB::table('dat_ingreso')->insertGetId([
                'Id_exp' => $exp, 'fecha' => $ingreso, 'especialidad' => 'MEDICINA INTERNA', 'alergias' => $alergias, 'tipo_a' => $tipo,
                'id_usua' => $medico, 'area' => $area, 'motivo_atn' => $motivo, 'cama' => 1, 'alta_med' => 'NO', 'alta_adm' => 'NO',
                'activo' => 'SI', 'valida' => 'NO', 'aseg' => $aseg, 'fecha_cama' => $ingreso, 'id_usua2' => 0, 'id_usua3' => 0, 'id_usua4' => 0, 'id_usua5' => 0,
            ]);
            $cama = DB::table('cat_camas')->where('tipo', $area)->where('estatus', 'LIBRE')->orderBy('num_cama')->value('id');
            if ($cama) DB::table('cat_camas')->where('id', $cama)->update(['estatus' => 'OCUPADA', 'id_atencion' => $a]);
            // Signos de las últimas horas (como los registra enfermería)
            foreach ([8, 4, 0] as $j => $h) {
                $t = now()->subHours($h);
                DB::table('signos_vitales')->insert([
                    'id_atencion' => $a, 'id_usua' => $enf, 'fecha' => $t->toDateString(), 'hora' => $t->format('H'), 'fecha_registro' => $t,
                    'p_sistol' => (string) (118 + $i * 4 + $j * 2), 'p_diastol' => (string) (76 + $i * 2), 'fcard' => (string) (78 + $i * 3 - $j),
                    'fresp' => (string) (17 + $i % 3), 'temper' => (string) (36.5 + ($i === 3 ? 1.6 - $j * .4 : $j * .1)), 'satoxi' => (string) ($i === 3 ? 90 + $j : 96),
                    'peso' => 60 + $i * 6, 'talla' => 1.60 + $i * .03, 'niv_dolor' => (string) max(0, 5 - $j * 2), 'tipo' => $area,
                ]);
            }
        }
        $this->command?->getOutput()->writeln('  ' . count(self::PACIENTES) . ' pacientes de ejemplo internados.');
    }

    /** Borra los pacientes de ejemplo y todo lo que se les registró. */
    private function quitar(): void
    {
        $exps = DB::table('paciente')->where('dir', 'DOMICILIO DE EJEMPLO')->pluck('Id_exp');
        $ats = DB::table('dat_ingreso')->whereIn('Id_exp', $exps)->pluck('id_atencion');
        foreach (DB::select("SELECT table_name AS t FROM information_schema.columns WHERE table_schema = DATABASE() AND column_name = 'id_atencion' AND table_name NOT IN ('dat_ingreso', 'cat_camas')") as $r) {
            DB::table($r->t)->whereIn('id_atencion', $ats)->delete();
        }
        DB::table('cat_camas')->whereIn('id_atencion', $ats)->update(['estatus' => 'LIBRE', 'id_atencion' => 0]);
        DB::table('dat_hclinica')->whereIn('Id_exp', $exps)->delete();
        DB::table('dat_ingreso')->whereIn('id_atencion', $ats)->delete();
        DB::table('paciente')->whereIn('Id_exp', $exps)->delete();
        $this->command?->getOutput()->writeln('  Pacientes de ejemplo quitados.');
    }
}
