# Ficha · El periodo en todo el sistema (el pasado se consulta donde vive el dato)

- **Estado:** en curso
- **Versión:** v2 (2026-12-12, observaciones-21, punto 2)
- **Tramo de la ruta:** ronda de cambios (observaciones-21)
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-21.md` (punto 2); regla en `docs/convenciones/interfaz.md`
  («Periodo: el pasado se consulta donde vive el dato»).

## Qué hace

Un mismo patrón de periodo para todo el sistema. El histórico se queda en la misma base de datos (no se mueve a otro
almacén) y se consulta en la misma pantalla donde vive el dato:

- las pantallas que se miran por año traen el selector de periodo (chips y «Años anteriores»);
- las listas muestran lo vivo al entrar y suman un filtro «Periodo» por año;
- el buscador de arriba encuentra cualquier código o nombre de cualquier año;
- un año cerrado se ve pero no se edita (metas y presupuesto de la empresa).

## Decisiones de Sebastián

- **MV-179** (cruza módulos) · El pasado se consulta donde vive el dato: selector de periodo único en las pantallas
  por año, listas con lo vivo por defecto y filtro «Periodo», buscador sin límite de año, año cerrado de solo lectura.

## Pantallas y navegación

- **Selector de periodo** (pantallas por año): chips con el año anterior, el actual y el siguiente (el actual elegido
  al entrar; elegido = relleno oscuro) y, a su lado, un desplegable «Años anteriores» con los años más viejos que
  tienen datos en esa pantalla, del más reciente al más viejo (no aparece si no hay). Elegir un chip o un año recarga
  los números de la misma pantalla y deja el año en la URL (`?anio=2023`). Si el año ya pasó y la pantalla edita,
  al lado aparece un candado con «Año cerrado: se ve, no se edita».
  - **Metas del año** (Techquk › Metas del año): años con datos = los que tienen metas (demo: 2024 a 2026); un año
    sin metas no se ofrece, porque la pantalla saldría vacía. En un año cerrado se esconden «+ Meta por tipo de negocio o sede», «Cambiar» y aceptar
    sugerencias; «Historial de cambios» sigue.
  - **Así va Techquk** (con su sección «Margen por proyecto»): el selector va arriba de las cifras; años con datos =
    las columnas de «Año contra año»: los años con venta, facturación, cobro o margen (demo: 2024 a 2026; los años en
    que solo empezó un proyecto sin venta no se ofrecen, porque la pantalla saldría en cero). El año elegido mueve el
    título («Así va Techquk · 2025»), las cifras de arriba con su «De dónde sale», la meta de margen y, en «Margen por
    proyecto», las cifras del año y las tarjetas (con otro año, solo los proyectos de ese año). «La caja mes a mes» y
    «Lo que viene» siguen siendo de hoy. Sin edición: no muestra el candado.
  - **Presupuesto de la empresa**: el selector va arriba de las tarjetas (y de la grilla); reemplaza el botón
    «Presupuesto <año siguiente>» / «Volver a <año>». Años con datos = los que tienen presupuesto. En un año cerrado
    se esconden «Preparar el presupuesto», «Aprobar» y «Traspasar»; «Registrar gasto directo» y «Rubros» siguen (el
    gasto es lo ejecutado, no el presupuesto; los rubros son un catálogo sin año).
- **Listas** (lo vivo al entrar; «Quitar todos los filtros» vuelve a lo vivo):
  - **Proyectos** (columna de filtros): «Estado» entra con En preparación y En ejecución marcados; grupo nuevo
    «Periodo» (año de su inicio; si no tiene, de su alta), con su cantidad. URL `?periodo[0]=2024`.
  - **Cotizaciones**: «Estado» entra con Borrador y Enviada; grupo «Periodo» (año de su alta). Un enlace a un
    cliente, una oportunidad o un número (`?carpeta=`) trae todas sus cotizaciones, no solo las vivas; marcar
    «Revisar › Vencidas» suma el estado Vencida.
  - **Presupuestos**: «Estado» entra con Borrador, Ofertado y Vigente; grupo «Periodo» (año de su alta).
  - **Contratos** (portada con chips): sin chip elegido se ven los por completar y los vigentes; el chip «Culminados»
    pasa a «Cerrados» (culminados, liquidados o resueltos) y se suma el chip «Anulados». Al lado de «Cliente», el
    selector «Todos los años» (año de su firma; si no tiene, de su alta). Las cinco cifras de arriba no cambian.
  - **Órdenes** (Abastecer › Órdenes), **Requerimientos** y **Facturas emitidas** (tablas): el filtro «Estado» pasa a
    ser de varias opciones y entra con lo vivo marcado (órdenes: borrador, aprobada, recibida parcial; requerimientos:
    borrador, por aprobar, aprobado; facturas: por cobrar); filtro nuevo «Periodo» («Todos los años» o un año; año de
    su alta, o de su emisión en las facturas). La lista de Licitaciones lleva lo mismo, aunque hoy su dirección lleva
    a Oportunidades.
- **Buscador de arriba (Ctrl K):** los buscadores de cada módulo no filtran por año ni por estado; se suman los
  **Presupuestos** (número y nombre, todas las versiones y estados; contexto: año · total · estado). Las convocatorias
  del SEACE siguen sin el histórico importado (no son registros de Techquk).

## Operaciones

- **Fijar o cambiar una meta** de un año cerrado: rechazada («El año N ya cerró: sus metas se ven pero no se
  cambian.»).
- **Preparar, editar, aprobar o traspasar** el presupuesto de la empresa de un año cerrado: rechazado («El año N ya
  cerró: su presupuesto se ve pero no se cambia.»).

## Estados

Lo vivo por lista: proyectos en preparación o en ejecución; cotizaciones borrador o enviada; presupuestos borrador,
ofertado o vigente; contratos borrador o vigente; órdenes borrador, aprobada o recibida parcial; requerimientos
borrador, por aprobar o aprobado; facturas por cobrar; licitaciones registrada, en preparación o presentada.

## Datos

Sin tablas nuevas. El año de cada registro sale de una fecha que ya tiene (inicio, firma, emisión o alta).

## Reglas y números

- Año cerrado = año menor que el año de hoy.
- Chips = año de hoy − 1, año de hoy, año de hoy + 1; «Años anteriores» = años con datos menores que año de hoy − 1.

## Supuestos sin confirmar

- Qué es «lo vivo» en cada lista (arriba, en «Estados»): en Cotizaciones la aceptada cuenta como cerrada (ganada).
- El año de cada registro: inicio del proyecto (o su alta), firma del contrato, emisión de la factura y alta en lo
  demás.
- Contratos usa un selector «Todos los años» (no tiene columna de filtros).
- En Presupuesto de la empresa de un año cerrado se puede seguir registrando un gasto directo (es ejecución).
- En Así va Techquk, «La caja mes a mes» y «Lo que viene» no cambian con el año (son de hoy en adelante).

## Atajos tomados

- Las listas de tarjetas filtran el año en memoria (como el resto de `Facetas`); en el repo original, en la base.
- `Periodo::aniosDe` consulta tablas de otros módulos por nombre.
- Sin el patrón todavía: Cobranzas y Por pagar (tableros por columnas), Oportunidades (su propia portada por etapa),
  Subcontratos, Tickets de postventa (ya entra con «Abiertos»), Campañas y Resultados de Oportunidades (periodo
  mes/trimestre/año propio), Agenda (calendario), Histórico SEACE (es la importación por año).

## Dónde está en el código

`Nucleo/Tiempo/Periodo`, vista `nucleo::filament.periodo`, `Nucleo/Filament/FiltrosDePeriodo`, `Facetas::periodos`;
cada lista en su módulo; `Presupuestos/Buscador/BuscablesPresupuestos`.

## Cambios desde la versión anterior

- v2 (auditoría): Así va Techquk ofrece los mismos años que las columnas de «Año contra año» (2021 a 2023 salían en
  cero). Metas del año ya no ofrece en «Años anteriores» los años sin metas (2021 a 2023 salían con la
  pantalla vacía: «Todavía no hay metas para 2023»).
- v1: ficha nueva.
