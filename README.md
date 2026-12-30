# Médica Dulce Nombre · Laravel

Sistema hospitalario (expediente clínico NOM-004, catálogos NOM-024, farmacia, almacén y cuentas) en **Laravel 13** con **una sola base de datos** (`mdn`, 51 tablas relacionadas).

## Requisitos

- PHP **8.3 o más nuevo** (revisa con `php -v`) con las extensiones `pdo_mysql`, `mbstring`, `intl`, `fileinfo`, `zip` y `gd`.
- [Composer](https://getcomposer.org/download/) 2.
- MySQL 8 (en Workbench).

## Instalación (Windows)

```bat
cd C:\Users\keyyy\Desktop\mdn-laravel
composer install
copy .env.example .env
php artisan key:generate
```

1. En Workbench crea la base: `CREATE DATABASE mdn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. Abre `.env` y pon tu usuario y contraseña de MySQL en `DB_USERNAME` y `DB_PASSWORD`.
3. Crea las tablas y carga los catálogos (tarda 1 o 2 minutos por los 480 mil registros de localidades y códigos postales):

```bat
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Entra a http://localhost:8000

### Usar la base que ya tienes (`dulce_nombre`)

Puedes vaciar `dulce_nombre` y usarla para Laravel en lugar de crear `mdn`:

1. (Recomendado) Saca una copia antes: en Workbench, *Server › Data Export* de `dulce_nombre`.
2. En `.env` pon `DB_DATABASE=dulce_nombre` (y tu usuario y contraseña).
3. Corre estos dos comandos, en este orden:

```bat
php artisan db:wipe --drop-views
php artisan migrate --seed
```

`db:wipe` **borra todas las tablas y vistas** de esa base (pacientes, cuentas y notas del MDN en PHP); `--drop-views` quita también `v_mapa_camas` y `v_saldo_cuentas`.
Se usa `db:wipe` y no `migrate:fresh` porque `migrate:fresh` solo vacía la base si ya tiene la tabla `migrations` de Laravel, y la base del MDN en PHP no la tiene.
Después de esto el MDN en PHP ya no funciona con esa base.

## Comandos útiles

- `php artisan migrate:fresh --drop-views --seed` borra todo y vuelve a crear la base con los datos de ejemplo (cuando la base ya es de Laravel).
- `composer dump-autoload` después de copiar una fase nueva encima de la anterior (registra los archivos nuevos de `app/Dominio`).
- `php artisan db:seed --class=EjemplosSeeder` solo agrega los pacientes de ejemplo.

## Dónde está cada cosa

| Carpeta | Qué hay |
|---|---|
| `database/migrations` | Las 51 tablas en 5 archivos: acceso, catálogos oficiales, hospital, expediente, cuentas e inventario |
| `database/seeders` | Catálogos NOM-024, catálogos del hospital, roles y permisos, usuarios y pacientes de ejemplo |
| `app/Models` | Un modelo por tabla con sus relaciones |
| `app/Support` | Permisos (matriz por módulo), menú, auditoría y folios |
| `app/Dominio` | Reglas de cada módulo (pacientes, cuentas, catálogos, camas, auditoría), las mismas funciones del MDN adaptadas a la base nueva |
| `app/Http/Controllers/<Módulo>` | Una clase por pantalla (`Administrativo/Cuenta.php` = la antigua `administrativo/cuentas/cuenta.php`) |
| `resources/views` | Pantallas (Blade) con el mismo diseño del MDN |
| `public/assets` | CSS, JS e imágenes del MDN |
| `docs/DISENO_BASE.md` | Tablas, para qué sirve cada una y qué tabla vieja reemplaza |

## Fases

1. Base de datos, modelos, catálogos, acceso, roles y permisos, inicio y Mi perfil.
2. Administrativo (pacientes, admisión, cuentas, caja, censo, externos, hoja frontal, servicios), mapa de camas y Configuración (catálogos, personal, roles, permisos por persona, imágenes, catálogos NOM-024, auditoría).
3. **Médico, Enfermería, Expediente, Agenda de citas, Agenda quirúrgica y Laboratorio e Imagen.** ← esta entrega
4. Farmacias y almacén.
