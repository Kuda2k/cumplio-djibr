# Vista oficial de DJIBR dentro del CORE

Muestra cómo se ve DJIBR embebido en el CORE de Cumplió: la barra superior azul, el menú lateral y DJIBR cargado en el iframe, igual que DJI en `core.cumplio.pe/entidad/sistema/dji`. Lo único que cambia son los nombres.

- `captura-djibr.png`: la captura aprobada, a 1440 × 900 (@2x).
- `assets/`: copia estática del marco del CORE (HTML, CSS, JS e iconos) para levantarla en local.

## Qué debe reflejar el CORE real

1. **DJIBR es un sistema adicional.** En el menú «Sistemas», DJI (Declaración Jurada de Intereses) se queda como está y DJIBR va justo debajo, como sistema propio:
   - Nombre en el menú: `Declaración Jurada de Ingresos, Bienes y Rentas`
   - Título del encabezado: `Declaración Jurada de Ingresos, Bienes y Rentas - DJIBR`
   - Subtítulo: `Seguimiento y monitoreo de presentación DJIBR`
   - Icono: `assets/storage/core/tarjetas/iconos/djibr.svg` (el de DJI con el rótulo «DJIBR»)
2. **El título va en una sola línea.** Si no cabe a 26 px, la letra se achica en vez de pasar a una segunda línea:

   ```css
   .saas-topbar .saas-system-head h1 {
       white-space: nowrap;
       font-size: clamp(16px, calc((100vw - 732px) / 33.5), 26px);
   }
   ```

## Cómo levantarla en local

1. Levanta DJIBR en `http://localhost:8090`.
2. Agrega al `.env` de DJIBR el permiso para embeberlo y limpia la caché de configuración:

   ```
   DJIBR_FRAME_ANCESTORS="'self' http://localhost:8092"
   ```

   ```bash
   php artisan config:clear
   ```

3. Entra una vez en modo embebido con un ticket. Agrégale `embed=entidad` a la URL que genera este comando y ábrela en el navegador:

   ```bash
   php artisan djibr:ticket --entidad=1 --ttl=300
   ```

4. Sirve el marco y abre `http://localhost:8092`:

   ```bash
   php -S 127.0.0.1:8092 -t docs/vista-core/assets
   ```

Los datos de la captura son de prueba (Municipalidad Demo de Prueba).
