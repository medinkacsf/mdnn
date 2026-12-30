<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Roles (tabla rol). "Acceso total" viene de seg_rol_config. */
class Rol extends Model
{
    protected $table = 'rol';
    protected $primaryKey = 'id_rol';
    public $timestamps = false;
    protected $guarded = [];

    public function getAttribute($key)
    {
        if ($key === 'nombre') return parent::getAttribute('rol');
        if ($key === 'id') return parent::getAttribute('id_rol');
        return parent::getAttribute($key);
    }

    public function accesoTotal(): bool
    {
        return (bool) \DB::table('seg_rol_config')->where('id_rol', $this->id_rol)->value('acceso_total');
    }
}
