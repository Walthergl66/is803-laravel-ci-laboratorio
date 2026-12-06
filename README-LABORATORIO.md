# Laboratorio: enrutamiento de eventos para reservas

Práctica aislada en Laravel 12 que demuestra cómo una reserva registrada publica un evento y cómo dos consumidores locales reaccionan a él. La carpeta incluye su propio servicio Docker Compose y base SQLite; no modifica ni se conecta al backend Java del proyecto de aula.

## Flujo implementado

```text
Cliente HTTP
  -> POST /api/reservas
  -> validar cliente, fecha_reserva y comensales
  -> persistir reserva en SQLite
  -> publicar ReservaRegistrada
       -> RegistrarAuditoriaReserva: registra auditoria_reserva
       -> ConfirmarReservaSimulada: registra confirmacion_simulada
  -> HTTP 201 + X-Correlation-ID
```

`ReservaRegistrada` lleva el ID de la reserva, la fecha de creación y el `correlation_id`. Laravel descubre los listeners de `app/Listeners` automáticamente. Ambos son síncronos: se ejecutan dentro de la petición que publica el evento, sin cola ni worker.

| Consumidor | Clase | Efecto observable |
| --- | --- | --- |
| Auditoría | `App\Listeners\RegistrarAuditoriaReserva` | Entrada `auditoria_reserva` en el log |
| Confirmación simulada | `App\Listeners\ConfirmarReservaSimulada` | Entrada `confirmacion_simulada` en el log |

## Requisitos y puesta en marcha

Se requiere Docker con Docker Compose. Ejecuta desde esta carpeta (`laravel`) en PowerShell:

1. Crear configuración local y archivo SQLite. `.env` es local y está excluido por `.gitignore`; no lo compartas ni lo captures con valores sensibles.

   ```powershell
   Copy-Item .env.example .env
   New-Item -ItemType File -Force database/database.sqlite
   ```

2. Construir y levantar el servicio `api`:

   ```powershell
   docker compose up -d --build
   ```

   Compose publica el puerto del contenedor `9700` como `127.0.0.1:9800` en la máquina local.

3. Generar la clave de la aplicación y preparar la base de datos:

   ```powershell
   docker compose exec api php artisan key:generate
   docker compose exec api php artisan migrate --force
   ```

   La aplicación usa `DB_CONNECTION=sqlite`; la base persistente del laboratorio está en `database/database.sqlite`, compartida con el contenedor mediante el montaje de la carpeta.

4. Consultar el endpoint y el descubrimiento de eventos/listeners:

   ```powershell
   docker compose exec api php artisan route:list --path=api/reservas
   docker compose exec api php artisan event:list
   ```

La API queda en `http://127.0.0.1:9800`. Si cambiaste `.env` con el contenedor ya creado, reinicia el servicio con `docker compose up -d --build` para que reciba la configuración.

## Pruebas HTTP

Usa Postman con método `POST`, URL `http://127.0.0.1:9800/api/reservas`, encabezado `Content-Type: application/json` y cuerpo `raw` en formato JSON.

### Caso permitido: reserva válida

```json
{
  "cliente": "María López",
  "fecha_reserva": "2026-12-12 19:30:00",
  "comensales": 4
}
```

Se espera HTTP `201 Created`, JSON con `reserva_id`, datos de la reserva, `fecha_evento` y `correlation_id`, además del encabezado `X-Correlation-ID` con el mismo valor del cuerpo. El ID de correlación se genera para cada solicitud. Al terminar la petición válida, ambos listeners ya deben haber escrito sus entradas en el log.

También puedes hacer la llamada desde PowerShell:

```powershell
curl.exe -i -X POST http://127.0.0.1:9800/api/reservas -H "Content-Type: application/json" -d '{"cliente":"María López","fecha_reserva":"2026-12-12 19:30:00","comensales":4}'
```

### Caso rechazado: datos inválidos

Envía, por ejemplo, `comensales` igual a `0`:

```json
{
  "cliente": "María López",
  "fecha_reserva": "2026-12-12 19:30:00",
  "comensales": 0
}
```

Se espera HTTP `422 Unprocessable Content`, con `mensaje: "Datos inválidos"` y el detalle en `errores`. La validación establece `cliente` como requerido, texto de hasta 120 caracteres; `fecha_reserva` requerida y con formato de fecha; y `comensales` requerido, entero entre 1 y 20. Al fallar, no se guarda la reserva ni se emite `ReservaRegistrada`, por lo que este intento no genera registros de esos listeners.

## Comprobar los consumidores en el log

El archivo de log se encuentra en `storage/logs/laravel.log`. Para seguirlo en el contenedor:

```powershell
docker compose exec api sh -c "tail -f storage/logs/laravel.log"
```

Envía un POST válido mientras `tail` está activo. Deben aparecer `auditoria_reserva` y `confirmacion_simulada` con el mismo `reserva_id` y `correlation_id`. Para detener el seguimiento, usa `Ctrl+C`. También puedes consultar la salida del contenedor con `docker compose logs -f api`; los registros de aplicación se escriben en el archivo de Laravel.

Detén y elimina el contenedor con:

```powershell
docker compose down
```

## Alcance y límites

El código implementa publicación de evento con difusión a dos listeners; no evalúa contenido para elegir un destino ni descarta mensajes, y no contiene reglas explícitas de `Content-Based Router` o `Message Filter`. Ambos listeners se ejecutan para cada reserva válida. El consumidor de confirmación sólo escribe `confirmacion_simulada` en el log; no envía correo, SMS ni llama a otro servicio. Esta variante no contiene broker, cola asíncrona, reintentos ni conexión al backend Java. Aunque `.env.example` conserve `QUEUE_CONNECTION=database` para la configuración de Laravel, estos listeners no implementan `ShouldQueue`: su ejecución es síncrona. El endpoint didáctico no implementa autenticación.

## Archivos relevantes

- `routes/api.php`: ruta `POST /api/reservas`.
- `app/Http/Controllers/ReservaController.php`: valida, persiste y publica el evento.
- `app/Events/ReservaRegistrada.php`: datos transportados por el evento.
- `app/Listeners/RegistrarAuditoriaReserva.php` y `ConfirmarReservaSimulada.php`: consumidores locales.
- `app/Models/Reserva.php` y `database/migrations/`: modelo y esquema SQLite.
- `compose.yaml` y `Dockerfile`: puerto, montaje y arranque del laboratorio.
- `.env.example`: plantilla sin credenciales reales para la configuración local.

