# Ficha · Líneas de solución con su ícono

- **Estado:** en curso
- **Versión:** v3 (2026-12-16, observaciones-25, punto 6: una sola entrada en Listas, MV-225; v2: 2026-12-15, observaciones-23, punto 1: margen propio por línea; v1, observaciones-22)
- **Tramo de la ruta:** ronda de cambios (observaciones-22)
- **Aprobada:** —
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-22.md` (punto 3); lienzos `docs/vibe/pedidos/lienzos/contratos-cintas/`
  `Lineas.dc.html` (catálogo en tarjetas), `Editar.dc.html` (ventana con la vista previa) e `Icono.dc.html` (los íconos de
  ejemplo).

## Qué hace

Es la lista de lo que vende un integrador tecnológico al Estado en Perú (videovigilancia, redes, centro de datos…),
común a Oportunidades, Proyectos, Contratos, Subcontratos, Metas del año, Licitaciones, Leads y el Catálogo de productos.
Cada línea se activa o desactiva: la empresa deja activas las que vende y las demás quedan listas. Cada una lleva un
ícono que se sube como SVG y que el sistema muestra siempre en un solo color, parejo con los demás; es el que va en la
franja de Contratos y Subcontratos. Siempre existe «Otra», para lo que no encaja.

## Decisiones de Sebastián

- **MV-225** (ficha) · Las líneas de solución están en un solo lugar: una caja de Directorio › Listas, en «Proyectos
  y obras», que abre esta pantalla. Igual las categorías de herramienta.
- **MV-195** (cruza módulos: catálogo de la plataforma que usan Oportunidades, Proyectos, Contratos, Subcontratos,
  Metas del año y el Catálogo de productos) · Catálogo amplio de líneas, activables, con «Otra» siempre; cada una con
  su ícono SVG subido (solo SVG, hasta 100 KB, en un solo color, con vista previa al instante y aviso si trae colores).

## Pantallas y navegación

- **Cómo se entra** (v3, MV-225): Directorio › Listas › caja «Líneas de solución» (ya no hay pestaña aparte).
  Arriba, la ruta «Directorio › Listas › Líneas de solución». El enlace «¿No está la línea?» abre esta misma
  pantalla. La dirección no cambió.
- **Entrada:** Inicio › Directorio y catálogos › Listas › «Líneas de solución» (en el menú de Listas, debajo de
  Catálogos). La caja «Líneas de solución» de Catálogos lleva a esta misma pantalla (`/listas/lineas-de-solucion`).
- **Arriba:** chips «Activas · 7», «Desactivadas · 7», «Todas · 14» (filtran; se abre en Activas) y el botón
  «Nueva línea» a la derecha.
- **Tarjetas:** una por línea, en rejilla (cuatro por fila en pantalla ancha). A la izquierda el **recuadro turquesa**
  (52 px, esquinas de 14 px) con el ícono de 28 px; a la derecha el nombre y una nota: lo que la usa («17
  oportunidades · 6 proyectos», «Sin uso todavía») o «Desactivada». Las desactivadas van atenuadas (recuadro al 45 %,
  nombre gris). Si una línea no tiene ícono la nota agrega «· sin ícono» en ámbar (salvo «Otra», que usa el genérico a
  propósito). Orden: activas primero, «Otra» al final de las activas, el resto por nombre.
- **Al presionar una tarjeta** (o «Nueva línea»): la ventana al centro, con el nombre de la línea de título. Columna
  izquierda: Nombre, interruptor Activa (en «Otra» fijo y con la nota de por qué) y el campo **Ícono**: un recuadro
  punteado «Suelta aquí un archivo SVG o elígelo · Solo SVG · hasta 100 KB · se verá en un solo color»; ya cargado,
  una fila con el ícono chico, el nombre del archivo, su peso y fecha («2.4 KB · subido el 15/12/2026» o «sin
  guardar»), y los botones Reemplazar y Quitar. Si el archivo trae relleno o trazo de color, aviso ámbar: «El archivo
  trae colores: se mostrará entero en el turquesa del recuadro». Sin ícono: «Sin ícono, la línea usa el genérico de
  contrato». Columna derecha, **Vista previa** al instante (sin guardar) en tres tamaños: la franja de una tarjeta de
  contrato (recuadro de 64 px con ícono de 34 px y el estado «Vigente»), la tarjeta del catálogo (52/28) y un chip
  (ícono de 14 px con el nombre que se está escribiendo). Pie: Guardar y Cancelar.
- **Colores del recuadro:** claro, fondo `#cff4f7` e ícono `#0e7490`; oscuro, fondo `#24525b` e ícono `#5ee6ff` (los
  del lienzo).

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Nueva línea | nombre (texto, 1 a 80, obligatorio), activa (sí/no), ícono (archivo SVG, opcional) | nombre sin repetir (sin mayúsculas ni acentos); ícono solo SVG y hasta 100 KB | la línea con su código sacado del nombre («Domótica» → `DOMOTICA`; si existe, `_2`, `_3`…) |
| Editar línea | los mismos | lo mismo; bloqueo optimista por versión | cambia nombre, activa e ícono; el ícono nuevo guarda nombre de archivo y fecha de subida |
| Quitar ícono | — (botón Quitar y Guardar) | — | la línea vuelve al genérico de contrato |
| Desactivar / activar | el interruptor Activa | «Otra» no se desactiva (tampoco se borra desde Catálogos) | los selectores dejan de ofrecerla; lo que ya la tiene la sigue mostrando |

Permisos: ver con `catalogos.ver`, crear y editar con `catalogos.editar`.

## Datos

- `lineas_solucion` suma `icono_svg` (texto, opcional: el SVG tal cual), `icono_archivo` (texto 120, opcional) e
  `icono_subido_en` (fecha y hora, opcional).
- Catálogo inicial (código · nombre · activa en la demo): VIDEOVIGILANCIA · Videovigilancia · sí; CONTROL_ACCESOS ·
  Control de acceso · no; DETECCION_INCENDIOS · Detección de incendios y alarmas · no; REDES · Redes y cableado · sí;
  ENLACES · Telecomunicaciones y radio · no; COMPUTO · Cómputo y servidores · sí; DATACENTER · Centro de datos · sí;
  ENERGIA · Energía (UPS y eléctrico) · no; AUDIO_VIDEO · Audio y video · no; SOFTWARE · Software y sistemas · sí;
  MANTENIMIENTO · Mantenimiento y soporte · sí; CONSULTORIA · Consultoría · no; DOMOTICA · Domótica · no (sin ícono,
  para ver el genérico); OTRA · Otra · sí (del sistema, sin ícono: usa el genérico). Las cuatro de antes («Redes», «Data
  center», «Software») cambian a su nombre nuevo conservando su código.
- Íconos de la demo: SVG de trazo de 24 × 24, trazo 1.6, puntas redondeadas (los de `Icono.dc.html`).

## Reglas y números

- Tope del ícono: 100 KB (102 400 bytes). Uno de 2.4 KB entra; uno de 120 KB se rechaza con «El ícono pesa más de
  100 KB» (en la pantalla, antes de llegar al servidor: «El archivo pesa 120.0 KB: el tope es 100 KB»).
- Solo SVG: el archivo tiene que terminar en `.svg` o ser `image/svg+xml` y contener una etiqueta `<svg>`.
- **Un solo color:** el ícono se dibuja como máscara: lo opaco del SVG toma el color del recuadro, sin importar con qué
  colores venga, y se ajusta al cuadro manteniendo su proporción. Un SVG con un rectángulo rojo de 44 × 28 y un círculo
  blanco se ve como un rectángulo turquesa entero (el círculo no se distingue): por eso el aviso.
- Aviso de color: si algún `fill` o `stroke` trae un color que no sea `none`, `currentColor`, `transparent` o `inherit`.
- Selectores, filtros y metas ofrecen solo las activas, por nombre y con «Otra» al final; más la que el registro ya
  tiene aunque esté desactivada, con «(desactivada)».
- Sin ícono, el genérico de contrato: una hoja con tres renglones.
- Para otros módulos: el servicio de líneas da el ícono de una línea listo para mostrar en el tamaño pedido, solo o
  dentro del recuadro turquesa (lo usarán Contratos y Subcontratos en su franja).

## Supuestos sin confirmar

- **Categorías de herramienta** (MV-225) dejó también de ser pestaña: es la caja del grupo «Abastecer» de Listas,
  como suponía el pedido.
- Qué líneas quedan activas en la demo: las seis que usa la cartera más «Otra»; «Domótica» se agrega desactivada y sin
  ícono solo para que se vea ese caso, como en el lienzo.
- Los colores del recuadro en claro (`#cff4f7` / `#0e7490`): el lienzo solo trae el oscuro.
- El código de las líneas nuevas sale del nombre y no se muestra ni se edita en esta pantalla.
- Los permisos: los de Catálogos (`catalogos.ver` y `catalogos.editar`), sin uno propio.
- La nota de uso cuenta todas las oportunidades de la línea (de cualquier estado) y los proyectos que nacen de ellas.

## Atajos tomados

- **El SVG no se limpia**: se guarda tal cual (solo se le agrega el espacio de nombres si falta). En el repo original se
  sanea antes de guardarlo (sin scripts, sin enlaces externos, sin `foreignObject`) y se guarda como adjunto.
- El SVG vive en una columna de texto de la misma tabla, no en el almacenamiento de adjuntos.
- El archivo se lee en el navegador y viaja como texto en el formulario; el tope se revisa en el navegador y otra vez
  al guardar.
- La nota de uso cuenta en las tablas de Oportunidades y Proyectos directamente desde el núcleo, sin pasar por sus
  servicios.
- Los selectores de Metas del año, Licitaciones, Leads y el Catálogo de productos llaman al servicio de líneas desde
  la pantalla.

## Dónde está en el código

`app/Modules/Nucleo/Services/LineasSolucionService.php` (listado, opciones, guardar, validar, ícono y recuadro),
`Filament/Pages/LineasDeSolucion.php`, vistas `resources/views/filament/lineas-solucion/` (pantalla, campo del ícono,
vista previa), migración `2026_12_15_100001_icono_de_las_lineas_de_solucion.php`, catálogo y su demo en
`database/seeders/CatalogosSeeder.php` (`lineasSolucion()`); «Otra» del sistema en `Enums/Catalogo.php`.

## Cambios desde la versión anterior

- **v3** (2026-12-16): una sola entrada, como caja de Listas (MV-225).
- **v1** (observaciones-22, MV-195): primera versión.
- **v2** (observaciones-23, punto 1, MV-200): la ventana de la línea suma «Margen objetivo (%)» y «Margen mínimo
  (%)», opcionales (0 a 99.99; el mínimo no puede pasar al objetivo; vacíos muestran «global 25 %» y «global 22 %»).
  La tarjeta dice «margen 20 % (mín. 15 %)» si tiene. La cotización mide su margen con los de la línea de su
  oportunidad y un ítem nuevo del catálogo toma el objetivo de su línea; sin nada cargado, el global de siempre. Las
  líneas se crean solo aquí: el Catálogo enlaza con «¿No está la línea? Créala en Listas ›». Demo: Centro de datos con
  20 % y 15 %; las demás, global. Supuesto sin confirmar: los números reales los decide Gerencia Comercial
  (`pendientes.md`).
