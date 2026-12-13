# Picking, importación y etiquetas

## Preparación de picking

En una orden confirmada o parcialmente despachada, abrir **Guía de picking**. Una persona con permiso de despacho toma la preparación, escanea o ingresa ubicación, SKU o código de barras y lote, y guarda por línea la cantidad total preparada y una observación opcional de faltantes. El avance persiste por reserva de lote y ubicación; las anotaciones y los cambios registran operador y hora. Solo puede tener un operador asignado a la vez: este puede liberarla para otro y un administrador o gerente puede liberarla cuando el operador no esté disponible. Se requiere recargar si otra acción cambia la revisión.

La cantidad a despachar de un producto con stock controlado no puede superar la cantidad preparada. El despacho consume exactamente los lotes y ubicaciones preparados, rebaja el avance y deja historial; se pueden preparar y despachar cantidades parciales. El sistema verifica la reserva y el vencimiento al despachar. Preparar no mueve físicamente el stock ni cuenta automáticamente las unidades: la cantidad la declara el operador.

Cada lectura de producto suma una unidad, luego de identificar ubicación y lote. El mismo campo acepta entrada manual: para probar sin lector, escribí los códigos y usá **Contar una unidad**. La página mantiene ubicación y lote entre lecturas mientras esté abierta. Para cantidades fraccionarias o correcciones usá la carga manual. Una lectura que falle o cuya respuesta no se confirme no debe repetirse sin actualizar primero la pantalla.

Para staging, configurá una ubicación activa de tipo **despacho** en el mismo depósito. Desde la línea preparada elegí esa ubicación y la cantidad a trasladar; el movimiento transfiere el stock, el lote y la reserva de la orden y conserva trazabilidad. Un despacho prioriza cantidades preparadas en ubicaciones de despacho. Si cancelás la orden, el stock queda físicamente en su ubicación actual y se libera la reserva.

La API ofrece consulta, asignación, liberación, conteo y staging; ver API-v1.md. La lectura física con scanner y la impresión de etiquetas requieren validación con hardware real.

## Importación de productos

En Productos > Importar CSV se descarga la plantilla UTF-8, separada por punto y coma, con columnas `sku;name;barcode;unit_of_measure;min_stock`. Se admiten hasta 1000 filas y 1 MB; la vista previa valida campos y códigos repetidos. Confirma la creación de todos los productos nuevos en una transacción y revalida antes de guardar; no modifica productos existentes. El inventario comienza sin saldos. Se requiere permiso de creación de productos.

Alcance pendiente: importación de ubicaciones y saldos iniciales con controles de inventario; actualización de productos existentes; y disponibilidad de estas funciones por API.

## Etiquetas

Desde producto, ubicación o lote se puede abrir e imprimir una etiqueta con Code 128, generada localmente en el navegador mediante JsBarcode 3.12.1 (MIT). El producto usa código de barras y, si no existe, SKU. Ubicación y lote usan sus códigos. Valores que no pueda representar Code 128 se muestran como texto con un aviso. Comprobar dimensiones y lectura física antes de operar. No se requieren servicios externos.
