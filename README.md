# Warehouse Management System

Aplicación independiente para administrar depósitos, existencias y operaciones de entrada y salida. El WMS está disponible para implementar en operaciones de depósito; cada puesta en marcha requiere preparar la infraestructura, la seguridad y los respaldos según las necesidades de la operación. El nombre definitivo del producto está pendiente.

## Funciones

- Productos, depósitos y ubicaciones; existencias, ajustes, transferencias y conteos con trazabilidad.
- Recepciones y despachos parciales; reservas, lotes y fechas de vencimiento. La reserva prioriza por FEFO entre ubicaciones activas y excluye lotes vencidos.
- Picking con asignación de operador, avance persistente, lectura o ingreso manual de códigos y traslado de stock reservado a una ubicación de despacho. El despacho utiliza las cantidades preparadas.
- Importación validada de productos CSV, exportaciones de inventario y etiquetas Code 128 imprimibles.
- API HTTP versionada con tokens, permisos e idempotencia en operaciones de escritura. Incluye documentación en `/documentation/api` tras iniciar sesión.

No incluye facturación ni pagos. La integración con una aplicación comercial está pendiente; la API no es por sí sola un conector terminado. La importación todavía no carga ubicaciones ni saldos. El propietario informa que probó satisfactoriamente la lectura y la impresión con un lector y una impresora genéricos; la compatibilidad con otros dispositivos requiere verificación.

## Arranque local con Docker

Requisitos: Docker Engine con Compose, acceso a internet para construir las imágenes y puertos locales disponibles. La configuración incluida es **solo para desarrollo local**: usa el servidor de desarrollo de PHP y publica la app únicamente en `127.0.0.1:8080`.

1. Copiá el archivo de configuración y completá las variables:

   ```sh
   cp .env.example .env
   ```

   Definí valores propios para `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `MYSQL_ROOT_PASSWORD`, `WMS_ADMIN_EMAIL` y `WMS_ADMIN_PASSWORD` (mínimo 12 caracteres). Usá contraseñas distintas para el usuario y el administrador de MySQL. Ajustá `APP_URL=http://localhost:8080`; dejá `APP_DEBUG=false`. Si el puerto 8080 está ocupado, cambiá `WMS_HTTP_PORT` y ajustá `APP_URL` para que coincida. No compartas ni subas `.env`.

2. Construí la imagen y generá una clave. Copiá el valor impreso en `APP_KEY` dentro de `.env`:

   ```sh
   docker compose build
   docker compose run --rm --no-deps app php artisan key:generate --show
   ```

3. Inicializá la base nueva y levantá la aplicación:

   ```sh
   docker compose up -d db
   docker compose run --rm app php artisan migrate --seed --force
   docker compose up -d app
   ```

   Entrá a `APP_URL` (por defecto <http://localhost:8080>) con el correo y la contraseña de administración que elegiste. El inicializador crea roles y la cuenta administrativa; no carga datos de demostración.

4. Para detener el entorno sin borrar datos, usá `docker compose stop`. Para volver a iniciarlo, `docker compose up -d`. La base y el almacenamiento tienen volúmenes propios; no ejecutes `down -v` ni `migrate:fresh` si necesitás conservarlos.

La primera instalación y las actualizaciones requieren procedimientos de respaldo y restauración adecuados. La configuración incluida no instala TLS, copias automáticas ni monitoreo; no debe exponerse a internet tal como está.

## Pruebas aisladas

```sh
docker compose -f compose.test.yaml build tests
docker compose -p wms-tests -f compose.test.yaml run --rm tests
docker compose -p wms-tests -f compose.test.yaml down
```

El contenedor de pruebas usa MySQL temporal, sin puertos publicados y con parámetros exclusivos. Al detenerlo se descarta su base. `phpunit.xml` ejecuta la suite `tests/Recovery`; las pruebas heredadas de `tests/Feature` no están incluidas y no se presentan como aprobadas. Las pruebas automatizadas no sustituyen la validación de los procesos ni la compatibilidad de los dispositivos utilizados en cada instalación.

## Documentación

- [API v1](docs/API-v1.md)
- [Picking, importación y etiquetas](docs/operaciones-picking-importacion-etiquetas.md)
- [Seguridad y reporte de problemas](SECURITY.md)

## Licencia

El código propio se distribuye bajo la [licencia MIT](LICENSE). Las dependencias y los componentes de terceros conservan sus respectivas licencias y avisos: JsBarcode incluye su aviso MIT en `public/js/JsBarcode.LICENSE`; las licencias de las dependencias se indican en sus paquetes y archivos de bloqueo.
