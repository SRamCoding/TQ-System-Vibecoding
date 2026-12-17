# Ficha · Las familias del Catálogo de productos

- **Estado:** en curso
- **Versión:** v4 (2026-12-16, observaciones-25, punto 8: las familias se administran desde Almacén › Productos, MV-228; v3: 2026-12-15, observaciones-23, punto 1: un solo árbol Línea › Familia › Subfamilia; v2 del
  2026-12-15, observaciones-22, punto 1; v1 del 2026-12-11, observaciones-19, punto 7)
- **Tramo de la ruta:** ronda de cambios (observaciones-19 y 22)
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-19.md` (punto 7) y `observaciones-22.md` (punto 1, con los
  lienzos `docs/vibe/pedidos/lienzos/catalogo-familias/`: `Main.dc.html`, `Ventana.dc.html` y la tarjeta «A · Resumen» de
  `Tarjetas.dc.html`). El catálogo mismo viene del CRM (plan
  2.x del catálogo de productos) y vive en la caja «Catálogo de productos» de Directorio y catálogos.

## Qué hace

Las familias ordenan el catálogo (familia › subfamilia) y, desde la v2, son la portada del Catálogo de productos: una
tarjeta por familia de primer nivel que dice cuántos ítems activos tiene y qué le falta (sin precio, precios viejos,
sin código del Estado). Al presionar una tarjeta se abre la ventana de esa familia con sus ítems ordenados por
urgencia, y desde ahí se administra la familia (renombrar, subfamilias, desactivar, ordenar, borrar) y se crea un ítem
con la familia ya elegida. Reemplaza la tabla agrupada, los filtros «Familia» y «Ver» y el panel «Familias» de la v1.

## Decisiones de Sebastián

- **MV-228** (ficha `t3-compras`) · El botón «Familias» de Almacén › Productos reemplaza la portada en tarjetas y la
  ventana de MV-193; las reglas de las familias no cambian.
- **MV-172** (ficha) · Las familias se ven y se administran en el Catálogo de productos; una familia con ítems no se
  borra, se desactiva; «Crear subfamilia» junto al selector del formulario. Su filtro en árbol, el botón «Familias» y
  su panel quedan reemplazados por MV-193; las reglas siguen.
- **MV-193** (ficha) · Portada en tarjetas por familia, cifras arriba con «De dónde sale», chips Todas · Con avisos ·
  Desactivadas, buscador de productos y familias, ventana al centro por familia y botonera «Carga masiva de precios ·
  + Nueva familia · + Nuevo ítem».
- **MV-200** (cruza módulos: Catálogo, Listas, Cotizaciones, Oportunidades, Así va Techquk; costura C4) · Un solo
  árbol Línea › Familia › Subfamilia: la familia de primer nivel cuelga de una línea de solución y el producto toma la
  línea de su familia (una sola, la de su «casa», obligatoria); las líneas se crean solo en Listas; la cotización
  guarda la línea como foto en cada renglón y se analiza por línea (composición y «Por línea de producto»); margen
  objetivo y mínimo opcionales por línea.

## Pantallas y navegación

- **v4 (MV-228): la portada en tarjetas y la ventana de una familia ya no existen.** En su lugar, el botón
  **Familias** de Almacén › Productos abre un panel con todo el árbol, agrupado por línea: ítems activos de cada una
  y sus botones (subir, bajar, renombrar, cambiar de línea, + subfamilia, desactivar o reactivar, borrar si está
  vacía), y «+ Nueva familia». Las flechas ordenan dentro de la línea.
- **Entrada:** Inicio › Directorio y catálogos › Catálogo de productos (`/catalogo`).
- **Cifras arriba** (cinco, estilo de tableros MV-171; cada una se presiona y abre «De dónde sale», MV-173, con la
  cuenta por familia, el porqué y la lista de ítems, cada uno con «Ver ficha»): **Ítems activos** (nota «en N
  familias»: las familias activas de primer nivel con algún ítem activo), **Sin precio** (número en coral, «no se
  pueden cotizar»), **Precio de más de 90 días** (ámbar, «revisar antes de cotizar»), **Sin código del Estado**
  (ámbar, «para licitaciones (sin servicios)») y **Descontinuados** («ya no se ofrecen»; es el único lugar donde se
  ven los descontinuados). El número va en color solo si es mayor que cero.
- **Franja:** chips «Todas · N» (familias activas), «Con avisos · N» (activas con algún aviso), «Desactivadas · N»
  (las desactivadas solo se ven con este chip; presionar el chip elegido vuelve a Todas); buscador «Buscar un producto
  o una familia»; y, con `crm.catalogo.gestionar`, los botones «Carga masiva de precios» (panel lateral, como antes),
  «+ Nueva familia» (ventana con el nombre) y «+ Nuevo ítem» (primario; panel lateral del alta).
- **Tarjetas:** dos columnas (una en pantallas angostas), todas de la misma altura, sin ícono, en el orden de las
  familias. Cada una: nombre; debajo «N subfamilias» (o «Sin subfamilias»; «· desactivada» si lo está); a la derecha
  los ítems activos (suma los de sus subfamilias) con «ítems activos» debajo; los nombres de sus subfamilias en una
  línea separados por « · » (las desactivadas con «(desactivada)»; si no caben, puntos suspensivos); y los avisos
  sumados en texto de color: «2 sin precio» en coral, «2 precios viejos» (o «1 precio viejo») y «1 sin código del
  Estado» en ámbar. Sin avisos: «Todo completo» en verde; sin ítems: «Sin ítems todavía» en gris. Si hubiera ítems
  activos sin familia, sale al final una tarjeta «Sin familia». Pie común de páginas (MV-191), ocho tarjetas por
  página: «Mostrando 1–6 de 6 familias».
- **Búsqueda:** con texto, en lugar de las tarjetas: «Productos · N» con los ítems activos que coinciden (código,
  descripción, marca y modelo o familia) en los mismos renglones de la ventana (el detalle gris dice «Familia ›
  Subfamilia») y, debajo, «Familias · N» con las tarjetas cuyas familias o subfamilias coinciden. El buscador de
  arriba (Ctrl K) sigue encontrando productos.
- **Ventana de una familia** (al centro, fondo desenfocado; encabezado y pie opacos, MV-182; ancho grande):
  - Encabezado: el nombre; «3 subfamilias · 8 ítems activos · 2 sin precio · 2 precios viejos · 1 sin código del
    Estado» con los mismos colores; la X cierra (también Esc).
  - Chips «Todas · 8» y uno por subfamilia con sus ítems activos («Impresión · 2»; las desactivadas solo si tienen
    ítems), y un buscador «Buscar en <familia>».
  - Renglones con encabezado Producto · Precio · desde · Margen obj. · Avisos: descripción y debajo, en gris, marca y
    modelo · subfamilia · código; el precio («S/ 18,400.00») con «hace 150 días» debajo (en ámbar si pasa de 90) o
    «sin precio» en coral; el margen objetivo («18 %» o «—»); el aviso («Sin precio · sin código del Estado» en coral;
    «Precio viejo» o «Sin código del Estado» en ámbar). Sin «Und» ni el número del código del Estado. Presionar un
    renglón abre la ficha del ítem. Debajo, «Mostrando N de M».
  - Pie (con `crm.catalogo.gestionar`): «Renombrar familia», «+ Subfamilia» (apagado si la familia está desactivada),
    el menú «⋯» (Ordenar, desactivar o borrar subfamilias — abre al costado el árbol de esa familia con Subir/Bajar,
    Renombrar, Desactivar/Reactivar y Borrar por subfamilia —, Subir o Bajar la familia en la portada, Desactivar o
    Reactivar la familia, Borrar familia si no tiene ítems ni subfamilias) y, a la derecha, «+ Nuevo ítem en
    <familia>», que abre el alta con el selector «Familia» limitado a sus subfamilias (ya elegida la del chip
    marcado, o la única si hay una). Cada botón abre su ventana encima y, al terminar, la ventana de la familia sigue
    abierta y al día.
- **Formulario de un ítem** (Nuevo ítem, Editar): como en la v1 (solo subfamilias activas, «+ Crear subfamilia»).
- **v3 (MV-200) · el árbol con su línea:**
  - La portada agrupa las tarjetas bajo el nombre de su línea (encabezado con el ícono de la línea de MV-195 y «N
    familias»; «· línea desactivada» si lo está). Orden: líneas por nombre, «Otra» al final y las desactivadas
    después; dentro de la línea, el orden de sus familias. Junto al buscador, un selector «Todas las líneas» filtra
    tarjetas y cifras por línea (el «De dónde sale» también).
  - La ventana de una familia muestra arriba su línea con su ícono. Su menú «⋯» suma «Cambiar de línea».
  - «+ Nueva familia» pide primero la línea (solo activas) y luego el nombre; debajo del selector, «¿No está la
    línea? Créala en Listas ›» (abre Listas › Líneas de solución en otra pestaña; solo con el permiso de crear
    líneas). Una subfamilia no elige línea: toma la de su familia.
  - **Cotizaciones (Presupuestar y cotizar › una cotización):** cada renglón muestra debajo su línea; la ficha suma
    la caja «Composición por línea de producto» junto a Totales: una barra partida y, por línea, su ícono, % y monto,
    con la nota «La oportunidad es de <línea>: lo demás es de otras líneas de producto». El margen objetivo y mínimo
    de la cotización salen de la línea de su oportunidad (o del global). El buscador de productos del renglón pone
    primero los de la línea de la oportunidad, sin excluir a los demás. Al agregar un producto, el renglón copia su
    línea (foto, no cambia si el producto se mueve); los renglones libres y los del presupuesto toman la línea de la
    oportunidad y se pueden cambiar al editarlos. No se bloquea mezclar líneas.
  - **Así va Techquk:** sección «Por línea de producto» (ver `op-techquk.md` v4).
  - El formulario del ítem ya no tiene el selector suelto «Línea de solución»: el selector «Familia» muestra
    «Línea › Familia › Subfamilia» (solo ramas activas de líneas activas, más la que el ítem ya tiene con
    «(desactivada)»). La ficha del ítem muestra su lugar en el árbol y «(línea desactivada)» si lo está.

## Operaciones

Todas con el permiso existente `crm.catalogo.gestionar` y registradas: `crm.catalogo.crear-familia` (nombre; padre
opcional), `crm.catalogo.renombrar-familia`, `crm.catalogo.mover-familia` (arriba o abajo entre hermanas),
`crm.catalogo.desactivar-familia`, `crm.catalogo.reactivar-familia`, `crm.catalogo.borrar-familia`.

v3 (MV-200): `crm.catalogo.crear-familia` suma la línea (obligatoria en la de primer nivel; solo activas; la subfamilia
la toma de su padre) y hay una nueva, `crm.catalogo.cambiar-linea-familia` (familia de primer nivel, línea activa de
destino): mueve la familia con sus subfamilias y actualiza la línea de todos sus ítems en la misma operación. Crear o
mover un ítem de familia guarda su línea (la de la familia); no se elige a mano. Un ítem nuevo sin margen toma como
margen objetivo de partida el de su línea (si la línea no tiene, el global).

## Datos

`familias_producto` suma `orden` (entero; los existentes se numeraron por código dentro de su padre). `es_activa` ya
existía. No hay tablas nuevas: los avisos se calculan del ítem y de su precio vigente.

v3 (MV-200): `familias_producto` suma `linea_solucion_id` (en la de primer nivel es obligatoria; la subfamilia guarda
la de su padre). `productos.linea_solucion_id` y `productos.familia_producto_id` pasan a obligatorios (desaparece «Sin
familia»). Lo que no encaja en ninguna línea va a la rama fija «Otra › General». La migración pasó los datos: cada
familia de primer nivel a la línea que se llama como ella (o empieza igual; si no hay, «Otra»), las subfamilias a la
de su padre y los ítems sin familia a «Otra › General».

Demo v3: Videovigilancia (Cámaras › Domo, Bullet, PTZ, Térmicas y de placas; Grabadores y almacenamiento; Postes y
accesorios), Redes y cableado (Switches › PoE, Distribución; Cableado estructurado; Inalámbrico; Seguridad de red;
Telefonía analógica desactivada), Energía (UPS y estabilizadores; Baterías; Tableros eléctricos), Cómputo y
servidores (Computadoras; Impresión; Servidores de sucursal), Centro de datos (Servidores de rack; Almacenamiento;
margen propio 20 % objetivo y 15 % mínimo), Mantenimiento y soporte (Instalación; Mantenimiento), Software y sistemas
(Software y desarrollo), «Otra › General» (un letrero de señalización) y dos líneas desactivadas con ítems que las
conservan (Control de acceso con lectores y cerraduras; Audio y video con el parlante descontinuado). Las demás líneas
usan el margen global. La cotización aceptada de la Videovigilancia de la Plaza de Armas (OP-2026-0003) suma dos
switches PoE (Redes) y una UPS (Energía): composición 51 % Videovigilancia, 32 % Redes, 17 % Energía; la del hospital
(Software y sistemas) suma servidores de rack, switches y UPS.

Demo (v2): seis familias activas con 43 ítems activos — Cómputo 8 (2 sin precio, 2 precios viejos: el servidor de
rack 2U a S/ 18,400.00 desde hace 150 días y la computadora con monitor de 22" a S/ 2,150.00 desde hace 120 días; 1 sin
código del Estado), Redes 11, Servicios 4 (3 precios viejos), Videovigilancia 14, Energía 3 (UPS y estabilizadores,
Baterías, Tableros eléctricos) y Control de acceso 3 (Lectores biométricos, Cerraduras; «Todo completo») —; «Audio y
perifoneo › Parlantes» desactivada con un parlante descontinuado; los tres ítems de obra sin familia pasan a
Videovigilancia › Postes y accesorios; el resto de los precios, actualizados en los últimos 90 días. «Redes ›
Telefonía analógica» sigue desactivada.

## Reglas y números

- El nombre es obligatorio y no se repite entre hermanas (sin importar mayúsculas). Solo dos niveles: una subfamilia
  cuelga de una familia, nunca de otra subfamilia.
- No se crea una subfamilia bajo una familia desactivada, ni se reactiva una subfamilia con su familia desactivada.
- Una familia con ítems no se borra («tiene ítems: no se borra, se desactiva»), ni una con subfamilias.
- Desactivada, ya no se ofrece en el formulario (tampoco sus subfamilias); sus ítems la siguen mostrando en la lista, en
  su ficha y en el filtro.
- Un precio es **viejo** cuando el vigente rige desde hace **más de 90 días** a la fecha de hoy; un ítem sin precio
  no cuenta como viejo. «Sin código del Estado» cuenta solo bienes (los servicios no lo llevan).
- Los avisos de una tarjeta y del encabezado de la ventana suman los de sus subfamilias y salen del mismo cálculo que
  las cifras de arriba y su «De dónde sale»: siempre cuadran. Solo cuentan ítems activos.
- Orden de los renglones (urgencia): primero los sin precio, luego los de precio viejo (el más viejo primero) y luego
  el resto, del precio más viejo al más nuevo; a igual fecha, por descripción.
- «Con avisos» = familia activa con al menos un aviso.
- v3 (MV-200): la línea de un ítem es siempre la de su familia; si la familia cambia de línea, sus ítems cambian en
  la misma operación. Una línea desactivada no ofrece sus familias para ítems nuevos ni para familias nuevas; los ítems
  que ya están la conservan y se ve «(desactivada)». Las líneas no se crean desde el Catálogo.
- El código se genera solo: «Energía» → ENE; su subfamilia → ENE-UPS (con un número si ya existe). Una familia nueva va
  al final entre sus hermanas.

## Supuestos sin confirmar

- La cantidad de una familia suma los ítems activos de sus subfamilias.
- Además de desactivar se agregaron Reactivar y Borrar (este, solo sin ítems ni subfamilias).
- Desactivar una familia deja de ofrecer también todas sus subfamilias.
- Los códigos se generan solos y no se editan.
- El plazo de 90 días; que el botón «Familias» desaparezca y su gestión pase a la ventana con un menú «⋯»; que las
  tarjetas sigan el orden de las familias y no un orden por urgencia (los eligió la analista; Sebastián aprobó el
  lienzo).
- «Ordenar, desactivar o borrar subfamilias» abre el árbol de esa familia en un panel al costado, encima de la ventana.
- Subir o bajar la familia en la portada va en el mismo menú «⋯».
- Ocho tarjetas por página. Una familia sin ítems dice «Sin ítems todavía» (no «Todo completo»).
- El buscador de la portada busca solo ítems activos; los descontinuados se ven desde su cifra.
- La nota de «Ítems activos» cuenta solo familias activas con ítems activos.
- La demo tiene 43 ítems activos (no los 35 del lienzo): se sumaron los de Energía, Control de acceso y dos servidores.

- v3: al migrar, cada familia fue a la línea de nombre parecido (o «Otra»); «Cambiar de línea» solo para familias de
  primer nivel y solo hacia líneas activas; el enlace a Listas abre otra pestaña; el selector de línea de la portada
  es una lista desplegable (no chips); los ítems nuevos de demo y fábrica van a «Otra › General» si no se dice otra.
- La familia que devuelve C4 es «Familia» o «Familia › Subfamilia» (sin la línea, que va aparte).

## Atajos tomados

- El panel es una vista Blade con su estilo dentro; las flechas llaman a la acción registrada desde un método de la
  página (no una acción de Filament).
- «Crear subfamilia» del formulario llama al ejecutor de acciones directo, no por `AccionFilament::desde`.
- El orden de una familia nueva lo pone el modelo al crearse; el árbol del filtro y del formulario se arma entero en cada
  dibujo; sin bloqueo optimista al renombrar u ordenar.
- Las cifras, las tarjetas y la ventana se calculan en memoria con todos los ítems en cada dibujo (sin paginar en la
  base).
- Los chips y el buscador de la ventana son propiedades de la página; el filtrado de los renglones se hace en la vista.
- Los botones del pie de la ventana montan las acciones de la página con un clic de Alpine; la consulta del «⋯» arma el
  árbol entero para saber si la familia se puede borrar.
- El seeder de la demo mueve las fechas de los precios vigentes directamente en la tabla (y cierra el anterior el día
  antes); en el repo original la demo se carga ya con sus fechas.

- v3: el árbol de la demo se arma moviendo familias directo en la base (`CatalogoLineasCasosSeeder`: el servicio no
  ofrece «subir una subfamilia a familia») y los renglones de catálogo de las dos cotizaciones aceptadas se insertan
  directo, cediendo venta y costo del renglón del presupuesto para no cambiar su total. La subfamilia guarda copiada la
  línea de su padre (en el repo original basta con la del padre). El agrupado por línea y el
  filtro se arman en memoria en cada dibujo. La ficha del ítem lee la línea con una consulta directa.

## Traspaso al repo original (MV-200)

- Cambia la costura C4 (registrarlo en el ADR 0020): el resumen de un producto suma la línea (id y nombre, obligatoria)
  y la familia (nombre con su ruta); `buscar()` suma un parámetro opcional «línea preferida» que pone primero los de
  esa línea sin excluir a los demás (el selector de productos de la cotización lo usa con la línea de la oportunidad);
  el catálogo en memoria suma la línea con un valor por defecto. Presupuesto no cambia.
- La migración de `productos` nace con `linea_solucion_id` y `familia_producto_id` obligatorios (ADR 0010, aún
  editables); `familias_producto` con su línea; `lineas_solucion` con margen objetivo y mínimo opcionales;
  `cotizacion_lineas` con `linea_solucion_id` obligatoria.
- Pruebas a escribir allá: la base rechaza un producto sin línea o sin familia; la línea del producto es la de su
  familia y se actualiza al moverlo (y al cambiar de línea la familia); `resumen()` devuelve línea y familia;
  `buscar()` con línea preferida ordena sin excluir; la cotización copia la línea al agregar un producto y no la cambia
  si después cambia la del producto; un renglón libre toma la de la oportunidad; el margen sale de la línea y, si no
  tiene, del global; el selector muestra la línea desactivada que el ítem ya tiene; arquitectura en verde (Catálogo no
  lee modelos de Oportunidades); escenarios del v4 con los mismos números.

## Dónde está en el código

`app/Modules/Crm/Catalogo/Services/TableroCatalogo.php` (ítems con sus avisos, cifras, tarjetas, ventana, búsqueda y
orden por urgencia), `DesgloseCifrasCatalogo.php` (el «De dónde sale»), `FamiliasProductoService.php` (y
`FamiliaRechazada`), las seis acciones en `Acciones/`, `Pages/ListarCatalogo` (página con la portada, la ventana y las
acciones), las vistas `catalogo::portada`, `ventana`, `renglon`, `cabecera-renglones`, `estilos`, `familias` y
`familia-fila`, `FormularioProducto`, el modelo `FamiliaProducto` y la migración
`2026_12_11_000001_agregar_orden_familias_producto`; demo en `database/seeders/Demo/CatalogoFamiliasCasosSeeder.php`. v3: `Acciones/CambiarLineaFamilia`, migración
`2026_12_15_300002_familias_y_productos_con_linea`, demo en `CatalogoLineasCasosSeeder`.

## Cambios desde la versión anterior

- **v4** (2026-12-16): panel «Familias» en Almacén › Productos (MV-228).
- **v1** (observaciones-19, punto 7, MV-172): primera versión.
- **v2** (observaciones-22, punto 1, MV-193): la tabla, los filtros «Familia» y «Ver» y el panel «Familias» se
  reemplazan por la portada en tarjetas por familia con cinco cifras y su «De dónde sale», chips, buscador de
  productos y familias, y la ventana al centro de cada familia (renglones por urgencia, gestión en su pie y menú «⋯»,
  alta con la familia ya elegida). Regla nueva: precio viejo a más de 90 días. Demo ampliada.
- **v3** (observaciones-23, punto 1, MV-200): un solo árbol Línea › Familia › Subfamilia. La familia de primer nivel
  cuelga de una línea; el ítem toma la de su familia (obligatoria) y todo ítem tiene familia («Otra › General» para lo
  que no encaja). Portada agrupada por línea con su ícono y filtro por línea; «+ Nueva familia» pide la línea con el
  enlace a Listas; «Cambiar de línea» en el menú «⋯»; el formulario pierde el selector suelto de línea. Demo repartida
  en el árbol nuevo.
