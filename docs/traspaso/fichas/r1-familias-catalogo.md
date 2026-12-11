# Ficha · Las familias del Catálogo de productos

- **Estado:** en curso
- **Versión:** v1 (2026-12-11, observaciones-19, punto 7)
- **Tramo de la ruta:** ronda de cambios (observaciones-19)
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-19.md` (punto 7). El catálogo mismo viene del CRM (plan
  2.x del catálogo de productos) y vive en la caja «Catálogo de productos» de Directorio y catálogos.

## Qué hace

Las familias ordenan el catálogo (familia › subfamilia). Hasta ahora solo se veían como agrupación de la lista y en el
selector «Familia» del formulario de un ítem, y venían del seeder. Ahora se ven y se administran dentro de la caja
Catálogo de productos (no en Listas): un filtro por familia arriba de la lista, un panel «Familias» con el árbol
completo donde se crean, renombran, ordenan, desactivan, reactivan y (si están vacías) borran, y «Crear subfamilia»
desde el formulario del ítem.

## Decisiones de Sebastián

- **MV-172** (ficha) · Las familias de producto se ven y se administran en el Catálogo de productos: filtro en árbol a la vista (una familia incluye sus subfamilias); botón «Familias» (con el permiso de gestionar el catálogo) que abre el árbol con sus ítems activos y permite crear, renombrar, ordenar y desactivar; una familia con ítems no se borra, se desactiva (deja de ofrecerse y sus ítems la siguen mostrando); «Crear subfamilia» junto al selector del formulario.

## Pantallas y navegación

- **Catálogo de productos** `/catalogo`: los filtros pasan arriba de la lista, a la vista, y se aplican al cambiarlos
  (sin «Aplicar»): **Familia** (selector con buscador, «Todas las familias»; árbol: cada familia y debajo sus
  subfamilias con sangría «› Cámaras»; cada opción con sus ítems activos, «Redes · 11»; las desactivadas dicen
  «(desactivada)»; al final «Sin familia»; elegir una familia incluye sus subfamilias) y **Ver** (como antes). Los
  grupos de la lista siguen el orden del panel (familia y luego sus subfamilias).
- **Botón «Familias»** junto a «Carga masiva de precios», solo con `crm.catalogo.gestionar`: panel lateral «Familias del
  catálogo». Una línea de ayuda, «Nueva familia», y la tabla Familia (nombre y código en gris) · Ítems activos (la
  familia suma los de sus subfamilias), con todas las familias, también las que tienen 0. Insignias «Desactivada» o, en
  una subfamilia, «Su familia está desactivada». Por fila: Subir / Bajar (entre sus hermanas, sin ventana),
  Renombrar (ventana con el nombre), «+» Crear subfamilia (solo en familias, deshabilitado si está desactivada),
  Desactivar o Reactivar (con confirmación) y Borrar (solo si no tiene ningún ítem, ni discontinuado, ni subfamilias).
  El panel sigue abierto tras cada acción.
- **Formulario de un ítem** (Nuevo ítem, Editar): «Familia» ofrece solo subfamilias activas de familias activas, como
  «Familia › Subfamilia» (el valor que el ítem ya tiene se muestra aunque esté desactivado, marcado «(desactivada)»).
  Su etiqueta lleva «+ Crear subfamilia» (con el permiso de gestionar): ventana con Familia (las activas) y «Nombre de
  la subfamilia»; al crearla, queda elegida, sin salir del alta.

## Operaciones

Todas con el permiso existente `crm.catalogo.gestionar` y registradas: `crm.catalogo.crear-familia` (nombre; padre
opcional), `crm.catalogo.renombrar-familia`, `crm.catalogo.mover-familia` (arriba o abajo entre hermanas),
`crm.catalogo.desactivar-familia`, `crm.catalogo.reactivar-familia`, `crm.catalogo.borrar-familia`.

## Datos

`familias_producto` suma `orden` (entero; los existentes se numeraron por código dentro de su padre). `es_activa` ya
existía. Demo: «Energía › UPS y estabilizadores» sin ítems y «Redes › Telefonía analógica» desactivada.

## Reglas y números

- El nombre es obligatorio y no se repite entre hermanas (sin importar mayúsculas). Solo dos niveles: una subfamilia
  cuelga de una familia, nunca de otra subfamilia.
- No se crea una subfamilia bajo una familia desactivada, ni se reactiva una subfamilia con su familia desactivada.
- Una familia con ítems no se borra («tiene ítems: no se borra, se desactiva»), ni una con subfamilias.
- Desactivada, ya no se ofrece en el formulario (tampoco sus subfamilias); sus ítems la siguen mostrando en la lista, en
  su ficha y en el filtro.
- El código se genera solo: «Energía» → ENE; su subfamilia → ENE-UPS (con un número si ya existe). Una familia nueva va
  al final entre sus hermanas.

## Supuestos sin confirmar

- La cantidad de una familia suma los ítems activos de sus subfamilias.
- Además de desactivar se agregaron Reactivar y Borrar (este, solo sin ítems ni subfamilias).
- Desactivar una familia deja de ofrecer también todas sus subfamilias.
- Los códigos se generan solos y no se editan.
- Los filtros arriba y aplicados al instante cambian también cómo se ve «Ver».
- Las familias desactivadas siguen en el filtro.

## Atajos tomados

- El panel es una vista Blade con su estilo dentro; las flechas llaman a la acción registrada desde un método de la
  página (no una acción de Filament).
- «Crear subfamilia» del formulario llama al ejecutor de acciones directo, no por `AccionFilament::desde`.
- El orden de una familia nueva lo pone el modelo al crearse; el árbol del filtro y del formulario se arma entero en cada
  dibujo; sin bloqueo optimista al renombrar u ordenar.
- Al cambiar un filtro, la consola del navegador muestra «isGroupCollapsed is not defined» (de los grupos plegables);
  la pantalla funciona.

## Dónde está en el código

`app/Modules/Crm/Catalogo/Services/FamiliasProductoService.php` (y `FamiliaRechazada`), las seis acciones en
`Acciones/`, las vistas `catalogo::familias` y `catalogo::familia-fila`, `CatalogoResource` (filtro), `FormularioProducto`,
`Pages/ListarCatalogo`, el modelo `FamiliaProducto` y la migración `2026_12_11_000001_agregar_orden_familias_producto`;
demo en `database/seeders/Demo/CatalogoFamiliasCasosSeeder.php`.

## Cambios desde la versión anterior

- **v1** (observaciones-19, punto 7, MV-172): primera versión.
