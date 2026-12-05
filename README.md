# Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR)

Servicio de CUMPLIÓ para el monitoreo de la presentación de la **Declaración Jurada de Ingresos,
Bienes y Rentas (DJIBR)**. Es una aplicación Laravel.

Este repositorio parte del sistema **DJI (Declaración Jurada de Intereses)**. Es una copia con la
misma lógica y el mismo diseño, renombrada por completo a DJIBR: textos, código, tablas, rutas,
variables de entorno y la integración con el CORE.

---

## ⚠️ Pendiente: textos legales que todavía corresponden a la DJI

Los reportes y el encabezado aún citan la normativa y el sistema de la Contraloría **de la DJI**. No
se cambiaron porque no son un simple cambio de nombre: hay que reemplazarlos por la norma y el
sistema que correspondan a la DJIBR.

| Texto actual (DJI) | Dónde aparece |
|---|---|
| **Ley N° 31227** (Ley que regula la Declaración Jurada de Intereses) | `resources/views/components/djibr/header.blade.php` (subtítulo «Monitoreo de la presentación de la DJIBR – Ley N° 31227») y las definiciones de estados en `resources/views/reportes/monitoreo*.blade.php` («…plazo establecido en el Reglamento de la Ley N° 31227…») |
| **Sistema de Declaraciones Juradas para la Gestión de Conflicto de Intereses** | Fuente de los reportes de monitoreo (`resources/views/reportes/monitoreo*.blade.php`) y subtítulo del reporte ISCI (`app/Djibr/Reportes/ReporteTipo.php`) |
| **SIDJI** (sigla del sistema anterior) | Pregunta 13 ISCI en `resources/views/reportes/monitoreo.blade.php` y `monitoreo-inicio.blade.php` |

Cuando se definan los textos correctos, hay que actualizar también las pruebas que los comparan:
`tests/Feature/Db/ReporteServiceTest.php` y `tests/Feature/Db/ReporteGotenbergRealTest.php`.

---

## Integración con el CORE

DJIBR es un sistema distinto de DJI, así que **el CORE debe registrarlo como un sistema nuevo**. Todo
lo que antes decía `dji` ahora dice `djibr`:

| Concepto | Valor en DJIBR |
|---|---|
| Audiencia (`aud`) del ticket firmado `core_context` | `djibr` |
| Clave HMAC compartida con el CORE | `CORE_CONTEXT_KEY_DJIBR` |
| Campo `sistema` al publicar modelos operativos en el CORE | `DJIBR` |
| Código de modelo operativo que envía el CORE | `djibr:modelo:<id>` |
| Código de sistema en el panel de administración | `DJIBR` |
| Enlace de regreso al CORE | `https://core.cumplio.pe/entidad/sistema/djibr` |
| Health check | `GET /salud/djibr` → `{"system":"DJIBR","service":"cumplio-djibr-dev"}` |
| Códigos de modelo operativo locales | `DJIBR-MO-000001`, `DJIBR-PROVISIONAL-…` |
| Archivos del puente OyUO (`storage/app/private/`) | `cumplio_djibr_oyuo_bridge.key`, `cumplio_djibr_oyuo_bridge_url.txt`, `cumplio_djibr_oyuo_bridge_host.txt` |

## Variables de entorno

```
APP_NAME=DJIBR                    # también define el nombre de la cookie de sesión; no debe coincidir con el de DJI
CORE_CONTEXT_ISSUER=cumplio-core
CORE_CONTEXT_KEY_DJIBR=
DJIBR_CORE_PORTAL_URL=https://cumplio.pe/entidad/mis-sistemas
DJIBR_CORE_MODEL_SYNC_ENABLED=false
DJIBR_CORE_MODEL_SYNC_URL=
DJIBR_CORE_MODEL_SYNC_KEY=
DJIBR_CORE_MODEL_SYNC_HOST=
DJIBR_CORE_INDICADORES_SECRET=
DJIBR_ANIOS_DEFECTO=2024-2026
DJIBR_ISCI_DESDE=2025
DJIBR_EMBEBIDO=false
DJIBR_FRAME_ANCESTORS='self'
DJIBR_DEV_CTX=
DJIBR_DEV_NIVEL=NIVEL_1
GOTENBERG_URL=http://127.0.0.1:3000
```

## Base de datos

Las tablas usan el prefijo `djibr_` (`djibr_entidades`, `djibr_cargas`, `djibr_registros`,
`djibr_feriados`, `djibr_tickets_usados`, etc.). Es una base nueva: se crea con
`php artisan migrate`. La base de pruebas se llama `djibr_test` (ver `phpunit.xml`).

## Excel de la Contraloría

El importador espera las columnas `FECHA DE OBSERVACIÓN DJIBR Y COMUNICACIÓN` y `ESTADOS DJIBR`, y
también acepta los rótulos antiguos `FECHA DE OBSERVACIÓN DJI Y COMUNICACIÓN` y `ESTADOS DJI`
(`app/Djibr/Import/ColumnasReporte.php`). Si el Excel real de DJIBR trae columnas distintas, ese es
el lugar para ajustarlas.

## Comandos

```
php artisan djibr:ticket            # URL de entrada con un ticket firmado como el CORE (solo desarrollo)
php artisan djibr:demo              # entidad demo con los fixtures de referencia
php artisan djibr:anios             # años habilitados de una entidad
php artisan djibr:purgar-tickets
php artisan djibr:sync-modelos
php artisan djibr:oyuo-sincronizar
php artisan djibr:oyuo-sincronizar-todas
```
