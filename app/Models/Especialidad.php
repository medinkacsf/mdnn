<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Especialidades médicas (tabla cat_espec). */
class Especialidad extends Model
{
    protected $table = 'cat_espec';
    protected $primaryKey = 'id_espec';
    public $timestamps = false;
    protected $guarded = [];

    public function getAttribute($key)
    {
        return $key === 'nombre' ? parent::getAttribute('espec') : parent::getAttribute($key);
    }
}
