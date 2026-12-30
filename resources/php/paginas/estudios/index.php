<?php
// Laboratorio e Imagen: un solo lugar en el menú, con Laboratorio e Imagenología separados.
// Abre el primero que la persona puede usar.
requiere_login();
if (estudios_puede_modulo('laboratorio')) ir(url('laboratorio/'));
if (estudios_puede_modulo('imagenologia')) ir(url('imagenologia/'));
requiere_permiso('estudios.laboratorio');
