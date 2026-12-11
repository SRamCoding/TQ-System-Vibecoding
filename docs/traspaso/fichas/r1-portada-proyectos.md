# Ficha · La portada de Proyectos

- **Estado:** en curso
- **Versión:** v1 (2026-12-11, observaciones-20, puntos 1 y 2)
- **Tramo de la ruta:** ronda de cambios (observaciones-20)
- **Fuentes del diseño:** la portada con tarjetas del repo original (plan 2.61: filtros con su cantidad a la izquierda,
  buscador y orden, tarjetas con foto o dibujo); `docs/vibe/pedidos/observaciones-20.md` (puntos 1 y 2).

## Qué hace

`/proyectos` (Gerencia de proyectos › Proyectos): las tarjetas de los proyectos con su portada (foto o dibujo), sus
filtros a la izquierda con la cantidad de cada opción (en gris las que tienen cero; dentro de un grupo, cualquiera de
las marcadas; entre grupos, todas), el buscador, el orden y los últimos cambios. Esta ficha registra lo que cambió en el
MVP; lo de antes viene del plan 2.61.

## Decisiones de Sebastián

- **MV-175** (ficha) · Dos grupos nuevos de filtro: «Línea de solución» (la de su oportunidad, por el servicio de Oportunidades; varias a la vez, con su cantidad) y «Origen» («De contrato», «Interno»); se combinan con los demás y con la búsqueda y quedan en la URL. Los internos no tienen línea: al elegir una, quedan fuera solos.
- **MV-174** (cruza módulos) · Los avisos del filtro «Salud» van en cintas diagonales sobre la portada; sin la pastilla «● Costo». Detalle en `op-plataforma.md`.

## Pantallas y navegación

- **Filtros**, en este orden: Salud (con su punto coral o ámbar), Estado, **Línea de solución** (v1, MV-175: todas las
  líneas activas más las que tenga algún proyecto, por nombre: Data center, Redes, Software, Videovigilancia…; la
  cantidad cuenta los proyectos con los demás filtros puestos), **Origen** (v1, MV-175: «De contrato», los que nacieron
  al ganar una oportunidad; «Interno», los creados con «Nuevo proyecto interno»; las dos marcadas equivalen a ninguna)
  y Jefe de proyecto (con «Solo los míos»). «Quitar todos los filtros» limpia también los dos nuevos. En la URL:
  `?linea[0]=<id>&origen[0]=contrato|interno`.
- **Tarjetas:** portada con foto o dibujo, la etiqueta de estado en su esquina y, si cae en algún aviso de «Salud», sus
  cintas diagonales (MV-174); debajo, código, nombre, cliente, plazo y pie con jefe y días.

## Datos

El proyecto no guarda su línea: es la de su oportunidad (`oportunidades.linea_solucion_id`), que da
`OportunidadesService::lineasDeSolucion()`. El origen es `proyectos.es_interno`.

## Supuestos sin confirmar

- El grupo «Línea de solución» muestra todas las líneas activas aunque no tengan proyectos (en gris, con 0).

## Atajos tomados

- La línea de cada proyecto se arma en memoria (todos los proyectos con oportunidad → su línea) en cada dibujo; vale
  para decenas o cientos de proyectos.

## Dónde está en el código

`Erp/Proyectos/Services/PortadaProyectos.php` (`filtrar`, `opciones`, `lineaPorProyecto`, `avisosDe`),
`FiltrosPortada.php`, `Filament/Resources/Proyectos/Pages/ListarProyectos.php`, la vista `portada/index.blade.php`.

## Cambios desde la versión anterior

- **v1** (observaciones-20, puntos 1 y 2, MV-174 y MV-175): cintas de aviso y filtros de línea y origen.
