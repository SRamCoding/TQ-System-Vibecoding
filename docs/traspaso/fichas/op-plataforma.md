# Ficha · Reglas de la plataforma

- **Estado:** en curso
- **Versión:** v1 (2026-12-03, observaciones-15)
- **Tramo de la ruta:** ronda de cambios (observaciones-15)
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-15.md` (puntos 1, 3, 6 y 7) y ARCHITECTURE.md, «Interfaz».

## Qué hace

Reúne lo que vale para todas las pantallas sin que cada una lo haga por su cuenta: cómo se cierra lo que se abrió con
Esc, cómo se abre algo en otra pestaña, qué parte de la pantalla se actualiza al paginar o filtrar, y qué encuentra el
buscador de arriba. Cada regla está escrita en ARCHITECTURE.md para que lo nuevo la cumpla solo.

## Decisiones de Sebastián

- **MV-130** (plataforma) · Esc cierra lo último que se abrió, una capa por vez, y el foco vuelve a lo que la abrió;
  si en una ventana hay algo escrito sin guardar, pregunta antes de descartarlo.
- **MV-131** (plataforma) · Ctrl + clic (Cmd + clic) y la rueda abren en otra pestaña cualquier cosa que lleve a otra
  pantalla; el clic normal sigue igual. Todo lo que navega es un enlace de verdad.
- **MV-132** (plataforma) · Paginar, filtrar, buscar, ordenar, cambiar de pestaña interna o abrir un panel actualiza
  solo esa parte: sin la franja de carga, sin perder el scroll ni lo escrito; la franja queda para cambiar de pantalla.

## Pantallas y navegación

- **Esc (MV-130).** En cualquier pantalla, Esc cierra lo de más arriba: un globo, un menú desplegable (el del
  usuario, el de acciones, el de rol de Mien, los chips de filtros), un panel deslizante (los propios de Catálogos,
  Roles, Alertas, Plantillas, Configuración inicial, el árbol de partidas, la ficha de una oportunidad, la portada de
  presupuestos, la IA; y los de Filament), una ventana de acción, la campana, el buscador, el chat y el menú del
  asistente, la cuadrícula del muelle y su formulario, la agenda del muelle, el gran momento y la ventana del modo
  desarrollo. Si hay una ventana encima de un panel, el primer Esc cierra la ventana y el segundo el panel. Al
  cerrar, el foco vuelve al botón, la tarjeta o la fila que la abrió. En una ventana de acción con algo escrito,
  pregunta «Hay algo escrito sin guardar. ¿Descartarlo y cerrar?»; si se responde que no, sigue abierta. Si no hay
  nada abierto, Esc hace lo que hacía en ese lugar (deshacer una celda del tareo, borrar un buscador).

- **Otra pestaña (MV-131).** Ctrl + clic, Cmd + clic, Shift + clic o la rueda sobre cualquier cosa que lleva a otra
  pantalla la abren en otra pestaña: enlaces, filas de tablas (las de Filament y las propias, como los ítems del
  Almacén), cajas del inicio y de los procesos, tarjetas de Campañas, enlaces del muelle, de la campana y de los
  paneles. Las tarjetas que con un clic abren su panel y con doble clic su ficha (Contratos, Subcontratos): Ctrl + clic
  o la rueda abren la ficha en otra pestaña sin abrir el panel.

- **Solo cambia esa parte (MV-132).** Las tablas de Filament y las listas propias ya paginan, filtran y ordenan sin
  recargar. Las pestañas internas que son páginas distintas (Asignación/Tareo, Personas/Planilla en Fichas laborales,
  las vistas de Oportunidades) cambian sin recargar, sin la franja de carga de arriba y sin mover el scroll. Si un
  cambio interno tarda más de un segundo, el contenido se atenúa y una línea fina corre arriba de él (MV-047).

## Operaciones

Ninguna: son reglas de presentación.

## Datos

Ninguno.

## Reglas y números

- **Qué es la capa de arriba:** cada capa recibe un turno cuando aparece (tras un clic, una tecla o una respuesta del
  servidor); la de turno más alto está arriba y, a igual turno, la que está dentro de la otra. Una capa que se cierra
  por cualquier camino pierde su turno; al volver a abrirse queda arriba.
- **Qué la abrió:** el último botón, enlace, fila o campo presionado antes de que apareciera (si no está dentro de
  ella).
- **Escrito sin guardar:** cualquier tecleo o cambio de campo dentro de la capa desde que se abrió.
- **No se interceptan:** un `<select>` nativo o un combobox abierto cierran su lista primero, como siempre; un
  buscador con texto marcado `data-esc-borra` (el del calendario del muelle) se borra primero y el siguiente Esc
  cierra la capa.

## Supuestos sin confirmar

- Shift + clic también abre en otra pestaña (el navegador lo abre en otra ventana en los enlaces de verdad).

- Solo las ventanas de acción (y los formularios propios marcados para eso, como «Agregar aplicación» del muelle)
  preguntan antes de descartar lo escrito; un globo, un menú, un chat o un buscador se cierran sin preguntar.

## Atajos tomados

- El manejador reconoce las capas de Filament por sus clases (`.fi-modal-open`, `.fi-dropdown-panel`) y cierra la
  ventana y el desplegable con sus métodos de Alpine. En el repo original (Vue) es un servicio de capas al que cada
  componente se suscribe al abrirse.

## Dónde está en el código

- `app/Modules/Nucleo/resources/views/filament/capas.blade.php` (el manejador; se carga en el `<head>` desde
  `AppPanelProvider`).
- Las capas propias: `data-tq-capa` y `x-on:tq-cerrar` en sus vistas.
- `app/Modules/Nucleo/resources/views/filament/enlaces.blade.php` (`data-tq-enlace` y `data-tq-ficha`).
