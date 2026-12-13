# API WMS v1

API HTTP JSON bajo `/api/v1`. El WMS sigue funcionando de forma independiente. La API no expone facturación, pagos ni la API comercial heredada.

## Acceso

Cada solicitud requiere `Authorization: Bearer <token>` y se recomienda `Accept: application/json`. Un administrador del servidor genera credenciales de usuario con el comando interactivo:

```sh
php artisan wms:token usuario@ejemplo.test integracion 'view stock' 'view products' --days=30
```

El comando imprime el secreto una sola vez; no registrarlo en tickets, archivos versionados ni mensajes. Su duración máxima es 90 días. El token tiene solamente las capacidades indicadas, que deben existir y estar asignadas al usuario; además se comprueba el permiso actual del usuario en cada petición. `GET /me` devuelve identidad, capacidades y vencimiento. `DELETE /tokens/current` revoca el token usado. El manejo administrativo de usuarios, roles, configuración y cierre de sesiones web permanece en la interfaz; no hay emisión remota de tokens.

La conexión debe protegerse con TLS cuando la API salga de una red de confianza. La demo local usa HTTP. El límite es 120 solicitudes por minuto. Una cookie de sesión web no sustituye un token.

## Escrituras y errores

Cada POST, PUT, PATCH o DELETE requiere `Idempotency-Key`, de 8 a 128 caracteres ASCII (`A-Z`, `a-z`, dígitos y `._:-`). Una clave identifica una solicitud por token: repetir el mismo método, ruta y cuerpo devuelve la respuesta previa con `Idempotency-Replayed: true`; reutilizarla con otra solicitud devuelve 409. Usar claves distintas por operación. Si cambian los permisos del usuario o capacidades del token, la respuesta guardada deja de repetirse. Las claves quedan guardadas en la base: hay que planificar su conservación antes de un uso de alto volumen.

Respuestas: 200/201 éxito; 400 clave ausente/inválida; 401 token ausente, inválido o vencido; 403 permiso/capacidad insuficientes; 404 recurso inexistente; 409 conflicto de estado; 422 validación; 429 límite excedido. Las listas se paginan (`per_page`, máximo 100) y devuelven el formato de paginación de Laravel. Cantidades aceptan hasta dos decimales.

## Catálogos y maestros

Para cada recurso `products`, `brands`, `tags`, `attributes`, `categories`, `customers`, `suppliers`, `warehouses`, `locations`:

- `GET /<recurso>` y `GET /<recurso>/{id}` (productos admite filtro exacto `sku` o `barcode`): `view products`, `view customers`, `view suppliers` o `view warehouses`, según corresponda.
- `POST /<recurso>`: `create` del grupo correspondiente.
- `PATCH /<recurso>/{id}`: `edit` del grupo correspondiente.
- `DELETE /<recurso>/{id}`: `delete` del grupo correspondiente; las relaciones históricas pueden impedir la baja.

Campos principales: productos `sku`, `name`, `barcode`, `unit_of_measure`, `track_inventory`, `is_active`; clientes/proveedores `code`, `name`, `status`; depósitos `code`, `name`, `is_active`; ubicaciones `warehouse_id`, `code`, `type` (`storage`, `picking`, `receiving`, `shipping`) y `status`. Categorías requieren `name` y `slug`. Las ubicaciones no cambian de depósito una vez creadas. Respuestas y validación exponen los demás campos admitidos.

Atributos: `POST /attributes/{id}/values`, `PATCH /attributes/{id}/values/{value}` y `DELETE` en la misma ruta; escritura requiere `edit products`. `PUT /products/{id}/tags` reemplaza asociaciones con `{"tags":[1,2]}`. `PUT /products/{id}/attributes` reemplaza asociaciones con `{"attributes":[{"attribute_id":1,"value_id":2}]}`. Un array vacío elimina asociaciones, no los maestros.

## Inventario

- `GET /stock`, opcional `product_id` y `warehouse_id`; `GET /stock/{id}` incluye `last_movement_id`. Devuelve existencia, reserva, vencido y habilitado para reservar. Requiere `view stock`.
- `GET /movements`: movimientos; `view stock`. `GET /stock/{id}/counts` consulta el historial de conteos.
- `POST /stock/movements`: `type` (`ADJUSTMENT_IN`, `ADJUSTMENT_OUT`, `TRANSFER`), `product_id`, `location_id`, `quantity`, `reason` y `to_location_id` para transferencias. Requiere `adjust stock` o `transfer stock`.
- `POST /stock/{id}/count`: `expected`, `expected_reserved`, `expected_movement`, `counted`, `reason`. Se rechaza una lectura desactualizada; `adjust stock`.
- `GET /lots` y `/lots/{id}`: lotes y saldos; `view purchase orders`. `GET /lots/{id}/movements` traza sus movimientos y exige `view stock` y `view purchase orders`.

## Entradas

`GET /inbound-orders`, `GET /inbound-orders/{id}`, `POST /inbound-orders`, `POST /inbound-orders/{id}/confirm`, `POST /inbound-orders/{id}/cancel`, `POST /inbound-orders/{id}/receipts`. La creación recibe `supplier_id`, `warehouse_id`, `expected_date`, `items` con `product_id`, `location_id`, `quantity`. Permisos correspondientes: `view/create/confirm/edit purchase orders` y `create receipts`.

`GET /receipts`, `GET /receipts/{id}` y `POST /receipts/{id}/receive`. Para recibir, enviar `quantities` como objeto con ID de cada línea y cantidad; cero deja la línea pendiente. `expiry_dates` es opcional, con la misma clave y fecha `YYYY-MM-DD`. Requiere `view receipts` o `receive receipts` según operación. `scan_mode: true` exige `scan_codes` por línea con cantidad positiva; valida el producto, no cuenta unidades ni valida lote/ubicación.

## Salidas

`GET /outbound-orders`, `GET /outbound-orders/{id}` (incluye asignaciones reservadas por ubicación y lote), `POST /outbound-orders`, `POST /outbound-orders/{id}/confirm`, `POST /outbound-orders/{id}/cancel`, `POST /outbound-orders/{id}/dispatch`. La creación recibe `customer_id`, `warehouse_id`, `requested_ship_date` e `items` con `product_id` y `quantity`. Permisos: `view/create/confirm/edit sales orders` y `ship shipments` para despachar.

Para despachar, enviar `quantities` y `expected_shipped` como objetos con ID de todas las líneas. `expected_shipped` es la cantidad ya despachada leída al consultar la orden; previene envíos desde una vista desactualizada. Cero en `quantities` deja una línea pendiente. También se admite `scan_mode`/`scan_codes` con la misma semántica de recepción. FEFO compara ubicaciones y se bloquean lotes vencidos. `GET /shipments` y `/shipments/{id}` requieren `view shipments`.

## Ejemplo

```sh
curl -H "Authorization: Bearer $WMS_TOKEN" -H 'Accept: application/json' \
  'http://localhost:18094/api/v1/stock?warehouse_id=1'

curl -X POST -H "Authorization: Bearer $WMS_TOKEN" -H 'Accept: application/json' \
  -H 'Content-Type: application/json' -H 'Idempotency-Key: ajuste-20261212-0001' \
  -d '{"type":"ADJUSTMENT_IN","product_id":1,"location_id":1,"quantity":"2.50","reason":"Conteo inicial"}' \
  'http://localhost:18094/api/v1/stock/movements'
```

## Ejemplos de operaciones

Los identificadores de estos ejemplos son ilustrativos. Definí `WMS_URL` con la dirección base de tu instalación y `WMS_TOKEN` con un token que tenga los permisos de cada operación. Generá una clave de idempotencia nueva para cada solicitud distinta.

### Crear una orden de entrada

```sh
curl -X POST "$WMS_URL/inbound-orders" \
  -H "Authorization: Bearer $WMS_TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: entrada-ejemplo-001' \
  -d '{"supplier_id":1,"warehouse_id":1,"expected_date":"2027-01-15","items":[{"product_id":1,"location_id":1,"quantity":"10.00"}]}'
```

Luego confirmá la orden con `POST /inbound-orders/{id}/confirm` y creá un borrador con `POST /inbound-orders/{id}/receipts`. Cada una de esas solicitudes necesita su propia clave de idempotencia.

### Recibir una parte

Consultá `GET /receipts/{id}` para obtener los identificadores de las líneas. En este ejemplo se reciben cuatro unidades de la línea 12; el resto permanece pendiente.

```sh
curl -X POST "$WMS_URL/receipts/5/receive" \
  -H "Authorization: Bearer $WMS_TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: recepcion-ejemplo-001' \
  -d '{"quantities":{"12":"4.00"},"expiry_dates":{"12":"2027-12-31"}}'
```

### Despachar una parte

Consultá `GET /outbound-orders/{id}` antes de despachar. El ejemplo envía dos unidades de la línea 31, que todavía no tenía unidades despachadas. Si la orden tiene otras líneas, también deben enviarse con cantidad cero o con la cantidad correspondiente.

```sh
curl -X POST "$WMS_URL/outbound-orders/8/dispatch" \
  -H "Authorization: Bearer $WMS_TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: despacho-ejemplo-001' \
  -d '{"quantities":{"31":"2.00"},"expected_shipped":{"31":"0.00"}}'
```

Para el siguiente despacho, volvé a consultar la orden y enviá el nuevo valor de `quantity_shipped` en `expected_shipped` con otra clave de idempotencia.

### Preparación persistente

- `GET /api/v1/outbound-orders/{id}/picking` consulta sesión, operador asignado, revisión, reservas y cantidades preparadas. Requiere `view sales orders`.
- `POST /api/v1/outbound-orders/{id}/picking/claim` asigna la preparación al usuario del token; otra persona debe esperar a su liberación.
- `POST /api/v1/outbound-orders/{id}/picking/release` con `{"revision":1}` libera la asignación conservando el avance.
- `POST /api/v1/outbound-orders/{id}/picking/line` con `{"revision":2,"allocation_id":1,"location":"A-01","product":"SKU-1","lot":"LOTE-1","quantity":"1.25","note":"Faltan unidades"}` guarda la cantidad total preparada para una reserva. `lot` puede ser nulo en reservas sin lote. La revisión cambia al guardar, liberar, asignar o despachar; volver a consultar ante un conflicto. Todas las escrituras requieren permiso `ship shipments` e `Idempotency-Key`.

El despacho de productos con inventario controlado requiere cantidad preparada suficiente; consume exactamente el lote y ubicación preparados y actualiza el avance. El escaneo valida el código pero no acredita por sí solo la manipulación física de unidades.


### Lecturas y staging

- `POST /api/v1/outbound-orders/{id}/picking/scan` suma una unidad a la línea identificada: `{"revision":2,"allocation_id":1,"location":"A-01","product":"SKU-1","lot":"LOTE-1"}`. No admite sumar una unidad si supera la reserva; para fracciones se usa la carga de línea.
- `POST /api/v1/outbound-orders/{id}/picking/stage` traslada stock preparado, su lote y reserva a una ubicación activa `shipping` del mismo depósito: `{"revision":3,"allocation_id":1,"destination_id":2,"quantity":"1.50"}`. Devuelve el nuevo estado y revisión.

Ambas operaciones requieren `ship shipments`, token con esa capacidad e `Idempotency-Key`. Un despacho prioriza lo preparado en ubicación de despacho. Ante un resultado desconocido, reintentar API con la misma clave de idempotencia; en la pantalla web, actualizar antes de repetir.
