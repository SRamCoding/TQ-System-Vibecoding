# Ficha · Catálogo comercial (CRM-06)

- **Estado:** en curso (v1 aprobada)
- **Versión:** v5 (2026-12-16, observaciones-25, punto 8: el catálogo se ve y se edita en Almacén › Productos, descrito en `t3-compras.md` v12; v4: 2026-12-15, observación 23.1: el ítem toma su línea de su familia, árbol Línea › Familia ›
  Subfamilia, descrito en `r1-familias-catalogo.md` v3; v3 del 2026-12-15, observación 22.1: la lista pasa a una portada en tarjetas por familia, descrita en
  `r1-familias-catalogo.md` v2; v2 del 2026-12-03, observación 13.6: el buscador y el orden de la tabla usan las columnas de `productos`
  y ninguna búsqueda da error; v1: buscar «h» daba error 500 por la columna `codigo` ambigua)
- **Tramo de la ruta:** T1
- **Aprobada:** 2026-11-19 · etiqueta `aprobado/t1-catalogo-v1`
- **Fuentes del diseño:** `docs/diseno/v4/parte-2-crm.md` (paso 6, «Catálogo comercial»); `crm-pantallas.md` (CRM-06:
  catálogo, ficha de producto, nuevo ítem, carga masiva de precios, equivalencias del Estado); DBML `productos`,
  `familias_producto`, `producto_precios`, `producto_cubso`.

## Qué hace

> Las familias del catálogo (filtro, panel «Familias», «Crear subfamilia»; observación 19.7, MV-172) tienen su
> ficha aparte: `r1-familias-catalogo.md`.

Es la lista de lo que vende Techquk, la misma que usan cotizaciones, presupuestos, compras y almacén («casi nadie lo
abre y todo el mundo lo usa»). Cada ítem tiene familia, unidad, marca, modelo, código del Estado (CUBSO) y un precio
referencial con su costo y su margen objetivo. Los precios no se sobrescriben: cada cambio crea un registro con su
vigencia y el anterior queda en la historia. Los precios se pueden cargar en bloque pegando desde Excel. Al cotizar
un ítem del catálogo, la cotización trae su precio vigente y su costo referencial.

## Decisiones de Sebastián

- **MV-228** (ficha `t3-compras`) · El catálogo ya no tiene pantalla propia: es Almacén › Productos. MV-229: su
  ficha es la única del producto. MV-230: alta corta.
- **MV-005** (ficha) · Va en el tramo 1, después de la agenda.
- **MV-009** (general) · Aprobada sin revisión, como todas hasta terminar el sistema; los cambios vienen al final.
- **MV-193** (ficha `r1-familias-catalogo`) · La lista del catálogo pasa a tarjetas por familia con su ventana al
  centro; reemplaza la tabla agrupada y el filtro «Ver».
- **MV-118** (cruza módulos) · El buscador funciona: busca y ordena por código y descripción del producto. En toda
  tabla que une otra tabla, lo que se busca u ordena lleva el nombre de su tabla, y una búsqueda nunca da error 500.

## Pantallas y navegación

- **v5 (MV-228): la caja, la portada `/catalogo` y la ficha del ítem de arriba ya no existen**; todo está en Almacén
  › Productos (`t3-compras.md` v12). El «Nuevo ítem» largo se reemplaza por el corto y por «Editar» en la ficha. La
  lógica (productos, familias, precios) sigue en este módulo.
- **Inicio:** caja «Catálogo» en el área CRM.
- **Catálogo comercial** `/catalogo` (v3, MV-193): ya no es una tabla. Arriba cinco cifras con «De dónde sale» (Ítems
  activos, Sin precio, Precio de más de 90 días, Sin código del Estado, Descontinuados; reemplazan al filtro «Ver»);
  chips de familias, buscador de productos y familias y los botones **Carga masiva de precios**, **+ Nueva familia** y
  **+ Nuevo ítem**; una tarjeta por familia que abre la ventana de esa familia con sus ítems en renglones (precio y
  desde cuándo rige, margen objetivo y aviso; sin «Und» ni el número del código del Estado, que quedan en la ficha).
  Todo el detalle, en `r1-familias-catalogo.md`.
- **Ficha del ítem** `/catalogo/{id}`: datos del ítem (familia, unidad, tipo, marca, modelo, código del Estado, precio
  vigente desde cuándo, estado, «Lo usan: cotizaciones, presupuestos, compras y almacén») y la tabla **Historia de
  precios** (desde, hasta, precio, costo, margen, origen manual o carga masiva, vigente o histórico). Botones: **Nuevo
  precio**, **Editar**, **Descontinuar / Reactivar**.
- **Cotización → «Del catálogo»:** al elegir el producto se llenan solos el precio vigente y el costo referencial
  (se pueden cambiar).

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Nuevo ítem | código (≤ 40, único, en mayúsculas), descripción (≤ 500), descripción corta, familia (obligatoria: «Línea › Familia › Subfamilia»), unidad, marca, modelo, código del Estado, es servicio, pide serie; precio, costo y margen opcionales | código único; descripción; familia | ítem activo con la línea de su familia (MV-200); si trae precio, su primer precio vigente desde hoy; sin margen, el objetivo de su línea (o el global) |
| Nuevo precio | precio (> 0), costo referencial, margen objetivo (0 a 99.99), vigente desde | lo mismo | el vigente se cierra el día anterior; el nuevo queda vigente (uno solo por ítem, lo asegura la base) |
| Carga masiva de precios | vigentes desde; filas pegadas «código, precio, costo, margen» (tabulador, punto y coma o coma; encabezado opcional) | cada fila: el código existe y el precio es un número | un precio nuevo por fila válida (origen «carga»); aviso con cuántos se cargaron y las filas con error («Fila 3: no hay ningún ítem con el código «NOEXISTE».») |
| Editar | los del ítem salvo el código | familia obligatoria | si cambia de familia, la línea pasa a la de la nueva; lo ya cotizado no cambia (MV-200) |
| Descontinuar / reactivar | — | — | el ítem deja de ofrecerse al cotizar y comprar; lo ya hecho no cambia |

## Datos

- Tabla nueva `familias_producto` (padre, código único, nombre, activa).
- Tabla nueva `producto_precios` (ítem, moneda, precio, costo referencial, margen objetivo, vigente desde, vigente
  hasta, es vigente, origen, auditoría), con un solo vigente por ítem.
- `productos` suma familia y línea de solución (las dos obligatorias desde MV-200; la línea es la de la familia), marca (texto), modelo y `cubso_id` (un código del Estado principal).
  El DBML tiene `marcas` y `producto_cubso` como tablas aparte; aquí son columnas.
- `CatalogoService` suma `precioVigente()` para cotizaciones y presupuestos. Permisos `crm.catalogo.ver` y
  `crm.catalogo.gestionar`.

## Reglas y números

- CAM-D4M: 1,095.00 desde el 05/01/2026 (cerrado el 31/08/2026) y 1,180.00 desde el 01/09/2026 por carga masiva, costo
  850.00, margen objetivo 28 %. Al cotizarla, la línea trae 1,180.00 y 850.00.
- Demo: 17 familias (4 de primer nivel), 11 códigos del Estado inventados, 32 ítems (30 activos, 2 descontinuados), 6
  sin precio vigente, 8 bienes sin código del Estado, 10 con dos vigencias.

## Supuestos sin confirmar

- (v2) Si una búsqueda falla en la base, la tabla vuelve a mostrar todo (sin búsqueda ni orden) con el aviso «No se
  pudo buscar»; el pedido decía «queda vacía con un aviso»: se prefirió no dejar la pantalla en blanco.
- La carga masiva es «pegar desde Excel», no subir un archivo.
- Un solo código del Estado principal por ítem.
- Los servicios no necesitan código del Estado (no cuentan como faltantes).
- Quedan fuera: la vista «Por catalogar» (líneas libres de las cotizaciones para volverlas ítems), la pantalla
  «Equivalencias del Estado», marcas como tabla y proveedores por ítem (`producto_proveedores`, llega con Compras).

## Atajos tomados

- (v2) La red contra búsquedas que fallan prueba la consulta antes de dibujar la tabla (una consulta más cada vez que
  hay búsqueda u orden). En el repo original: búsquedas tipadas en el endpoint, no una red genérica.
- Sin acciones registradas ni bloqueo optimista: los botones escriben con el servicio o el modelo.
- Marca como texto y código del Estado como columna.
- El precio es siempre en soles.
- La lista calcula el código del Estado de cada fila con una consulta aparte.
- El seeder inserta los códigos del Estado directo en la tabla del núcleo.

## Dónde está en el código

`app/Modules/Crm/Catalogo/` (migración `crear_productos`, modelos `FamiliaProducto` y `PrecioProducto`,
`Services/PreciosCatalogoService.php`, `PrecioVigente.php`, `TableroCatalogo.php` (v3), `Filament/Resources/Catalogo/`); en Cotizaciones,
`Filament/LineasDeCotizacion.php` (precio sugerido); datos en `CarteraDemo` (`familias`, `cubso`, `productos`) y
`DemoSeeder::catalogo()`. La red de búsquedas (v2): `app/Modules/Nucleo/Filament/BusquedaSegura.php`, registrada en
`NucleoServiceProvider`; la misma corrección de columnas en `Erp/Compras/Filament/Pages/Herramientas.php`.

## Cambios desde la versión anterior

- **v5** (2026-12-16): se ve y se edita en Almacén › Productos (MV-228 a MV-230).
- **v2** (observación 13.6, MV-118): búsquedas sin error.
- **v3** (observación 22.1, MV-193): la tabla agrupada y el filtro «Ver» se reemplazan por la portada en tarjetas por
  familia (ver `r1-familias-catalogo.md` v2). El selector «Línea de solución» del formulario ofrece solo las activas
  más la que el ítem ya tiene (MV-195).
- **v4** (observación 23.1, MV-200): el selector suelto «Línea de solución» sale del formulario; el ítem toma la
  línea de su familia (obligatorias las dos) y el selector «Familia» muestra «Línea › Familia › Subfamilia». La
  costura C4 suma línea y familia al resumen y la «línea preferida» a la búsqueda (detalle y traspaso en
  `r1-familias-catalogo.md` v3).
