<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

/**
 * Personal del hospital: tabla reg_usuarios de la base anterior.
 * Las pantallas usan nombres claros (nombre, apellidos, cedula, correo…); aquí se traducen a las columnas de siempre.
 * La foto y la firma (img_perfil, firma) son imágenes guardadas en la base: no se cargan con cada consulta.
 */
class Usuario extends Authenticatable
{
    protected $table = 'reg_usuarios';
    protected $primaryKey = 'id_usua';
    public $timestamps = false;
    protected $guarded = [];
    protected $hidden = ['password', 'pass', 'remember_token', 'img_perfil', 'firma'];

    /** nombre claro => columna de reg_usuarios */
    public const COLUMNAS = [
        'id' => 'id_usua', 'titulo' => 'pre', 'cedula' => 'cedp', 'funcion' => 'cargp', 'correo' => 'email', 'telefono' => 'tel',
        'rol_id' => 'id_rol', 'especialidad_id' => 'id_espec', 'curp' => 'curp_u', 'fecha_nacimiento' => 'fecnac', 'ultimo_acceso_en' => 'ultimo_acceso',
    ];

    protected static function booted(): void
    {
        // Sin las imágenes; solo si tiene foto o firma
        static::addGlobalScope('sin_imagenes', function (Builder $q) {
            $q->select('reg_usuarios.id_usua', 'curp_u', 'nombre', 'papell', 'sapell', 'fecnac', 'mat', 'cedp', 'cargp', 'tel', 'email', 'pre', 'id_rol', 'univ',
                'u_activo', 'usuario', 'tip_sangre', 'alergias', 'padecimientos', 'tel_emergencia', 'password', 'debe_cambiar_password', 'ultimo_acceso',
                'remember_token', 'tema', 'color_principal', 'id_espec')
              ->selectRaw("(LENGTH(img_perfil) > 100) AS tiene_foto, (LENGTH(firma) > 100) AS tiene_firma");
        });
    }

    public function getAttribute($key)
    {
        if (isset(self::COLUMNAS[$key])) return parent::getAttribute(self::COLUMNAS[$key]);
        return match ($key) {
            'apellidos' => trim(parent::getAttribute('papell') . ' ' . parent::getAttribute('sapell')),
            'activo' => parent::getAttribute('u_activo') === 'SI',
            'foto' => (bool) parent::getAttribute('tiene_foto'),
            'firma_digital' => (bool) parent::getAttribute('tiene_firma'),
            default => parent::getAttribute($key),
        };
    }

    public function setAttribute($key, $value)
    {
        if (isset(self::COLUMNAS[$key])) return parent::setAttribute(self::COLUMNAS[$key], $value);
        if ($key === 'apellidos') {
            [$p, $s] = array_pad(preg_split('/\s+/', trim((string) $value), 2), 2, '');
            parent::setAttribute('papell', $p);
            return parent::setAttribute('sapell', $s);
        }
        if ($key === 'activo') return parent::setAttribute('u_activo', $value ? 'SI' : 'NO');
        if ($key === 'password' && $value !== null && !str_starts_with((string) $value, '$2y$')) $value = Hash::make($value);
        return parent::setAttribute($key, $value);
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function especialidad(): BelongsTo
    {
        return $this->belongsTo(Especialidad::class, 'id_espec', 'id_espec');
    }
}
