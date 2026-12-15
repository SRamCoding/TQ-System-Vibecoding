# Ficha · Las portadas de Cotizaciones y de Presupuestos

- **Estado:** en curso
- **Versión:** v1 (2026-12-11, observaciones-20, punto 4)
- **Tramo de la ruta:** ronda de cambios (observaciones-20)
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-20.md` (punto 4), validado por Sebastián en una maqueta fuera
  del repositorio; el patrón de la portada de Proyectos (`r1-portada-proyectos.md`). Antes: Cotizaciones con el árbol
  «Carpetas» y una tabla; Presupuestos con tabla y pestañas por estado (planes del repo original).

## Qué hace

Las dos listas (proceso Presupuestar y cotizar) siguen el patrón de Proyectos: filtros con casillas a la izquierda,
buscador, «Agrupar» y «Ordenar» arriba, tarjetas en dos columnas (una por cotización o presupuesto, con su versión
vigente) y, al presionar una, un panel lateral con sus versiones, su vínculo y sus botones. Con el acento de su franja.

## Decisiones de Sebastián

- **MV-191** (cruza módulos) · Las portadas de Cotizaciones y Presupuestos se paginan con el pie común de las listas de
  tarjetas: 8 por página (`?pagina=`); las secciones (al agrupar) cuentan todas sus tarjetas aunque la página muestre
  solo las suyas; quitar filtros vuelve a la página 1.
- **MV-177** (ficha) · Cotizaciones y Presupuestos con filtros a la izquierda y tarjetas, como Proyectos: los filtros, la línea de búsqueda, agrupar y ordenar, las tarjetas con su versión vigente y el panel lateral con la línea de tiempo de versiones, el vínculo y los botones; se quitan el árbol de carpetas y las pestañas por estado; `?carpeta=`, `?aviso=` y `?panel=insumos` siguen funcionando.

## Pantallas y navegación

- **Común a las dos:** columna de filtros con casillas y su cantidad (en gris las de cero), varias a la vez, y «Quitar
  filtros» si hay alguno; arriba, el buscador, «Agrupar» y «Ordenar» en una línea; debajo, en gris, «N cotizaciones ·
  la versión vigente de cada una» («… de cada uno» en presupuestos); tarjetas sin borde (radio 16, sombra suave) con el
  código chico y gris, el nombre en negrita, el cliente, el total grande, un chip con el estado de la versión («v3 ·
  enviada») y una nota de color (ámbar, coral, verde o gris). Clic: panel fijo a la derecha (28 rem; se cierra con la X
  o Esc; queda en la URL como `?ver=<id>`). Todo filtro, la búsqueda, el agrupado y el orden quedan en la URL. «Cliente
  o entidad» muestra las 4 con más y «Ver los N». «Nueva cotización», «Nuevo presupuesto» e «Insumos», arriba a la
  derecha.
- **Cotizaciones** `/cotizaciones`. Filtros: «Solo mías» (soy el ejecutivo de su oportunidad); Revisar: «Por vencer en
  7 días» (punto ámbar: enviada y vence entre hoy y 7 días) y «Vencidas» (punto coral); Estado: Borrador (borrador, por
  aprobar o aprobada), Enviada (emitida y vigente), Aceptada, Rechazada, Vencida (vencida, o emitida con la fecha ya
  pasada aunque la tarea nocturna no la haya marcado); Cliente o entidad; Ejecutivo. Busca por código, número o nombre
  de la oportunidad y cliente. Agrupar: sin agrupar, por cliente o entidad, por oportunidad. Ordenar: más recientes,
  mayor monto, vencen antes. Tarjeta: «COT-01 · OP-2026-0016», nombre de la oportunidad, cliente, total, chip «v3 ·
  enviada» y la nota: «vence hoy», «vence mañana», «vence en N días» (ámbar con 7 o menos; si no, gris), «venció hace N
  días» (coral), «ganada el dd/mm» (verde), «perdida por <motivo>» (gris, del historial), «sin enviar» (y «· espera
  aprobación» si está por aprobar). Panel: código, nombre, cliente y responsable, total con chip y nota; las versiones
  de la más reciente a la primera, con fecha, total, motivo si lo tiene («se ajustó el metrado»), la vigente marcada y
  su enlace; el recuadro «Sale del presupuesto PRE-xx vN» (enlace) o «Armada con líneas libres, sin presupuesto
  enlazado.»; y «Abrir versión vigente» y «Nueva versión» (solo si la última está emitida, rechazada o vencida; abre la
  acción de siempre con su motivo y lleva a la versión nueva).
- **Presupuestos** `/presupuestos`. Filtros: «Solo los míos» (los que creé); Revisar: «Materiales sin producto» (punto
  ámbar; la regla del aviso de antes: borrador, ofertado o vigente); Estado: Borrador, Ofertado, Vigente, Reemplazado
  (también un aprobado que ya no es vigente), Anulado (antes pestañas); Vínculo: Con proyecto, Solo oportunidad,
  Internos (sin cliente); Cliente o entidad (por su ficha, así una cuenta y un cliente que son la misma entidad van
  juntos); Elaborado por. Busca por número, nombre, oportunidad y proyecto. Agrupar: además por proyecto (los grupos
  «Sin …» al final). Ordenar: más recientes, mayor monto. Tarjeta: «PRE-01 v1 · OP-2026-0003» o «· PRY-2026-0003»,
  nombre, cliente (o «Techquk · interno»), total, chip y la nota, en este orden de prioridad: «N materiales sin
  producto» (ámbar), «meta del proyecto» (verde), «en COT-01 v1» (gris), y si no «ya no manda», «anulado», «aún sin
  cotizar» o «interno». Panel: además, antes de las versiones, «Cómo se forma el total» (costo directo, gastos
  generales %, utilidad %, IGV %, total con IGV; según los permisos de costos y margen); el recuadro «Se ofertó en
  COT-…», «Es la meta de PRY-…», «Del proyecto PRY-…» o «Aún sin cotizar · Crear cotización» (abre Nueva cotización con
  la oportunidad puesta); «Abrir presupuesto» y «Nueva versión» (solo si la vigente está aprobada u ofertada y no hay
  un borrador en curso).
- **Direcciones de antes:** `?aviso=por-vencer` marca «Por vencer»; `?carpeta=cuenta:N` marca ese cliente;
  `?carpeta=oportunidad:N` busca su número y deja la oportunidad puesta en «Nueva cotización»; `?carpeta=numero:X`
  busca; luego se quitan de la URL. En Presupuestos, `?aviso=sin-producto` y `?panel=insumos` siguen igual.

## Datos

Demo: COT-01 · OP-2026-0016 (Videovigilancia de tiendas, segunda fase) con tres versiones: v1 S/ 167,324.00 y v2
S/ 143,960.00 («se ajustó el metrado») reemplazadas; v3 S/ 190,688.00 («el cliente pidió sumar el almacén central»)
enviada y vence en 4 días (ámbar). Los demás casos (vencida, ganada, perdida por precio, 4 materiales sin producto) ya
estaban.

## Supuestos sin confirmar

- «Por vencer» usa 7 días (como el pedido), no el parámetro `crm.cotizacion_dias_por_vencer` (3), que sigue en lo demás.
- Versión vigente: en Cotizaciones, la aceptada; si no, la última no anulada ni reemplazada (una con todas anuladas no
  aparece). En Presupuestos, la marcada como vigente; si no, la última no anulada ni reemplazada; si no, la última.
- «Mías» en Cotizaciones es ser el ejecutivo de su oportunidad; «Míos» en Presupuestos, haberlo creado.
- Un proyecto interno cuenta en «Con proyecto» y en «Internos».
- En la línea de tiempo cada versión muestra su estado guardado («emitida») aunque la tarjeta diga «vencida». Los
  presupuestos no guardan motivo de versión: su línea de tiempo no lo muestra.

## Atajos tomados

- Filtrar y contar se hace en PHP sobre todas las versiones vigentes (`Nucleo/Portada/Facetas`), sin paginar.
- El panel es una vista propia (fija a la derecha), no un panel de acción de Filament.
- Cada pantalla enlaza a las páginas de Filament del otro módulo; la de Presupuestos usa
  `PortadaCotizaciones::dePresupuestos` y `::sinDocumento` del CRM; `ProyectosService::resumen` una vez por proyecto.
- En la demo, los pasos a enviada y reemplazada se escribieron directo, sin historial de estados. La tabla vieja de
  `CotizacionResource` queda sin usar.

## Dónde está en el código

`Crm/Cotizaciones/Services/PortadaCotizaciones.php` y `FiltrosCotizaciones.php`, `ListarCotizaciones` y su
`portada/index.blade.php`; `Erp/Presupuestos/Services/PortadaPresupuestos.php` y `FiltrosPresupuestos.php`,
`ListarPresupuestos` y su `portada/index.blade.php`; compartidos: `Nucleo/Portada/Facetas.php` y la vista
`nucleo::filament.portada-versiones`; demo `database/seeders/Demo/CotizacionesVersionesCasosSeeder.php`.

## Cambios desde la versión anterior

- **v1.1** (observaciones-21, punto 14, MV-191): páginas de 8 tarjetas con el pie común en las dos portadas.
- **v1** (observaciones-20, punto 4, MV-177): primera versión.
