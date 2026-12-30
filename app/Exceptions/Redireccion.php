<?php

namespace App\Exceptions;

use Exception;
use Symfony\Component\HttpFoundation\Response;

/**
 * Termina la petición con una respuesta (redirección, descarga o "sin acceso") desde cualquier función.
 * No extiende RuntimeException para que los try/catch de validación no la atrapen.
 */
class Redireccion extends Exception
{
    public function __construct(public Response $respuesta)
    {
        parent::__construct('');
    }

    public function render(): Response
    {
        return $this->respuesta;
    }
}
