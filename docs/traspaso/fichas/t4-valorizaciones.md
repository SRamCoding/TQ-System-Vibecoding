# Ficha · Valorizaciones y subcontratos (flujo 10)

- **Estado:** en curso (v3, observaciones-22; la v1 quedó aprobada)
- **Versión:** v3
- **Tramo de la ruta:** T4
- **Aprobada (v1):** 2026-11-20 · etiqueta `aprobado/t4-valorizaciones-v1`
- **Fuentes del diseño:** `docs/diseno/v4/parte-4-flujo-10.md` (pasos 1 a 3); `parte-8-criterios-aceptacion.md` (F10).

## Qué hace

Cada periodo, la valorización del contrato se arma desde el avance por partida: porcentaje del periodo sobre su precio
contractual, más el reajuste por la fórmula polinómica con los índices del mes, menos la amortización del adelanto
directo (en la proporción del avance) y la del de materiales (según consumo), menos la retención si la garantía es por
retención, menos las penalidades del periodo. Al aprobarse queda lista para su comprobante por el neto (tramo 5). El
subcontrato es lo mismo en la dirección contraria: su alcance se asigna a partidas (queda comprometido), el
subcontratista valoriza su avance, se le amortiza el adelanto y se le retiene la garantía; cada valorización aprobada
pasa a ejecutado en las partidas del alcance.

## Decisiones de Sebastián

- **MV-194** (cruza módulos: Contratos, Subcontratos y la pieza de cintas) · Subcontratos como «la hoja engrapada a su contrato»: tres esquinas dobladas, gancho con «Depende de CONTR-… ›», membrete con cintas, recuadro «% PAGADO», barra en capas, filtros a la izquierda y la ficha completa en una ventana al centro (`/subcontratos/{id}`). Reemplaza la tarjeta, el panel deslizante y la ficha aparte de MV-072.
- **MV-196** (ficha; toca Mien y el buscador) · Los subcontratos llevan la sigla SUBCONTR (`SUBCONTR-2026-0001`), con el mismo año y correlativo; los existentes se renumeran.
- **MV-072** (ficha; la alarma lee Valorizaciones y los avisos tocan Mien) · Subcontratos en tarjetas, con la alarma de pagar de más y la liberación de la retención.
- **MV-009** (general) · Aprobada sin revisión, como todas hasta terminar el sistema; los cambios vienen al final.

## Pantallas y navegación

- **Inicio:** cajas «Valorizaciones» y «Subcontratos» (ERP).
- **Valorizaciones** `/valorizaciones?contrato=…`: subtítulo con el contrato, el adelanto directo y lo que falta
  amortizar. Tabla: val. y periodo, avance, reajuste (K debajo), amortización directa, de materiales, retención,
  penalidad, **neto a facturar** y estado («Aprobada · por facturar»). Botones: Contrato, Registrar adelanto, Nueva
  valorización (panel con el porcentaje del periodo de cada partida, su precio contractual y lo ya valorizado); en cada
  borrador, «Aprobar y habilitar factura».
- **Subcontratos** `/subcontratos` (v3, MV-194). Botones: Nuevo subcontrato (proyecto, subcontratista, RUC, contacto,
  objeto, adelanto %, retención %, firmado el, plazo hasta, alcance: partida, descripción propia opcional y monto),
  Valorización del subcontratista.
  - **Cinco cifras:** subcontratos vigentes (en ejecución); comprometido; por aprobar (cantidad · monto); por pagar
    (neto aprobado sin pagar + retención liberada sin pagar); retenciones por devolver. Cada una abre «De dónde sale».
  - **Bandeja «Por aprobar · N»** (no aparece si no hay), igual que en v2.
  - **Filtros en una columna a la izquierda**, con casillas y la cantidad de cada opción (contada con los demás grupos
    aplicados) y «Limpiar» arriba: Estado (En ejecución, Terminados, Anulados; por defecto los dos primeros), Avisos (Le
    pagas de más con punto coral; Por aprobar, Por pagar y Retención por devolver con punto ámbar), Proyecto (código,
    nombre al pasar el puntero), Contrato, Subcontratista y Año (el de la firma). A la derecha, arriba de las hojas, el
    buscador (subcontratista, objeto, código, contrato o proyecto) y el orden (Urgencia por defecto, Monto, Código,
    Subcontratista). «N de M subcontratos» debajo. Reemplazan a los chips y al selector de proyecto.
  - **La hoja engrapada** (una por subcontrato, por urgencia; 6 por página con el pie común de MV-191): la hoja de
    Núcleo (la del contrato) con tres esquinas dobladas (arriba a la derecha y las dos de abajo). Arriba, un gancho y la
    etiqueta turquesa oscura «Depende de **CONTR-2026-0001** ›», que abre la hoja de ese contrato. Membrete con el código
    en letra de documento y el estado en su color (En ejecución verde, Terminado gris, Anulado coral); las **cintas**
    cruzan su mitad derecha: LE PAGAS DE MÁS / PAGAS DE MÁS en coral; POR APROBAR en ámbar; POR PAGAR en ámbar solo si
    nada espera aprobación. Debajo: el recuadro **«45 % PAGADO»** (pagado ÷ monto) en lugar del avatar, el
    subcontratista y el objeto; el monto vigente («· con 1 adenda» si tiene) con el proyecto en gris; la **barra en
    capas** (atrás lo presentado, encima lo aprobado en turquesa oscuro, encima de todo lo pagado en turquesa claro);
    la leyenda «Pagado 45 % · por pagar 10 % · por aprobar 20 %» y la alarma «le pagas 75 %, cobraste 59 %» en coral
    (gris sin alarma o «sin valorizar al cliente»); al pie, «Adelanto por amortizar S/ … · retenido S/ …» («retención
    por devolver» si está terminado; «Anulado el … · motivo» si está anulado).
  - **Un clic** en la hoja abre su **ficha completa en una ventana al centro** (lo de atrás desenfocado); la dirección
    pasa a `/subcontratos/{id}` (se comparte y se vuelve con «atrás»); «×» o Esc la cierran. Sin panel deslizante ni
    doble clic.
- **Ficha del subcontrato** (la hoja grande en la ventana al centro, `/subcontratos/{id}`). Arriba de la hoja: el
  camino, **Valorización del subcontratista** (en ejecución), **Liberar retención** (apagado «· al 100 %» hasta tener el
  100 % aprobado), el menú **⋯** (Editar, Adenda, Culminar, Anular según el estado; v3 · MV-197) y «×». La hoja: el
  gancho con «Depende de CONTR-… · objeto del contrato ›»; membrete con el código grande, estado, «Firmado el … · plazo
  hasta el …» y las cintas; el recuadro «% PAGADO» con el subcontratista (RUC y contacto), el objeto, el proyecto, el
  adelanto y la retención pactados y el monto a la derecha (con «original … · N adendas» si tiene); la barra en capas y
  **seis cifras** (Pagado, Por pagar, Por aprobar, Por ejecutar, Adelanto por amortizar, Retenido por devolver), cada
  una con su «De dónde sale»; la **alarma en caja coral** que dice en qué partidas está la diferencia («Canalizaciones
  (+30 puntos) y Tendido de cable UTP Cat 6 (+10 puntos)»); **Valorizaciones** como línea de pasos (V-01…: periodo,
  avance, valorizado, neto y estado: pagada el dd/mm en turquesa, aprobada por pagar en turquesa oscuro, por aprobar
  hace N días en ámbar con su botón Aprobar); **Adendas** (si hay); y **Alcance por partida**: cada línea con su
  descripción, código de la partida y monto, la barra de lo que se le pagó (presentado) y una rayita coral de lo cobrado
  al cliente en esa partida, con «le pagas 100 %, cobraste 70 %» a la derecha (coral si va adelante; «sin avance»).
- **Mien (v2):** «La valorización de [subcontratista] espera aprobación hace N días» (desde 3 días) y «A
  [subcontratista] le pagas más avance del que cobraste en [proyecto]». Desde v3 llevan a la lista con el aviso «Por
  aprobar» marcado y a `/subcontratos/{id}`; el buscador de arriba también abre `/subcontratos/{id}`.

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Registrar adelanto | tipo (directo o materiales), monto sin IGV, % de amortización, fecha | — | adelanto del contrato |
| Nueva valorización | periodo AAAA-MM, % del periodo por partida, amortización de materiales, retención % | no hay otra en borrador; ninguna partida pasa del 100 % acumulado | borrador con la cuenta completa; base de la fórmula = el mes anterior a la firma |
| Aprobar valorización | — | borrador | aprobada, por facturar |
| Nuevo subcontrato | proyecto, subcontratista, RUC, contacto, objeto, adelanto %, retención %, firmado el, plazo hasta, alcance (partida, descripción, monto; dos líneas pueden ir a la misma partida) | — | `SUBCONTR-AAAA-NNNN`; cada línea del alcance queda comprometida en su partida por su monto |
| Valorización del subcontratista | subcontrato, periodo, avance % (o, por dentro, el monto de cada línea) | en ejecución; lo valorizado no pasa del monto vigente | por aprobar: cada línea valoriza su monto × avance (se guarda por línea); amortización = monto × adelanto %; retención = monto × retención %; neto = monto − ambas |
| Aprobar (subcontrato) | — | por aprobar | aprobada; cada línea del alcance, ejecutado += lo valorizado en ella |
| Liberar retención (v2; acción registrada, permiso `erp.valorizaciones.liberar-retencion`) | fecha de conformidad, nota | 100 % aprobado; retención acumulada por devolver | la retención acumulada queda por pagar al subcontratista (`retencion_liberada`); el subcontrato pasa a «terminado» con su conformidad |

## Datos

Tablas nuevas `contrato_adelantos`, `valorizaciones` (contrato, número, periodo, periodo base, avance, factor K,
reajuste, amortizaciones, retención, penalidad, neto, estado), `valorizacion_lineas` (código y descripción de la
partida del presupuesto, total contractual, % y monto), `subcontratos`, `subcontrato_alcance` (origen de su
imputación) y `subcontrato_valorizaciones`. Permisos `erp.valorizaciones.ver` y `.gestionar`.

v3 (MV-194): el subcontrato guarda RUC y contacto del subcontratista, fecha de firma y plazo; cada línea del alcance
su descripción propia (la partida es a dónde se imputa); cada valorización lo valorizado por línea y su fecha de pago.
El contrato del que depende es el del proyecto.

## Reglas y números

- Precio contractual de una partida = su parcial del presupuesto vigente × (monto vigente del contrato ÷ 1.18 ÷ costo
  directo). Reajuste = avance × (K − 1) (ficha `t2-formula-polinomica`).
- P8 (CONTR-2026-0001), adelanto directo 100,064.00 al 10 %: val. 1 (jul) avance 94,206.86, K 1.0092, reajuste 866.70,
  amortización 9,420.69, neto 85,652.87; val. 2 (ago) neto 182,095.27; val. 3 (set) neto 191,491.49; val. 4 (oct) en
  borrador, neto 178,095.76.
- Subcontrato SUBCONTR-2026-0001 (Obras Civiles Norte E.I.R.L., 70,000.00, adelanto 20 %, retención 5 %): val. 1 (ago, 35 %)
  24,500.00 − 4,900.00 − 1,225.00 = **18,375.00**, pagada; val. 2 (set, 40 %) 28,000.00 − 5,600.00 − 1,400.00 =
  **21,000.00**, por aprobar; al aprobarla, **retención acumulada 2,625.00** y ejecutado +28,000.00 en el alcance.
- (v3) Cifras de un subcontrato: pagado %, por pagar % y por aprobar % = su valorizado ÷ monto vigente; avance
  (presentado) = pagado + por pagar + por aprobar; por ejecutar = monto − presentado. Le pagas en una línea = lo
  valorizado en ella (todas las valorizaciones) ÷ su monto; cobraste = el acumulado al cliente de su partida.
- (v3) La demo del pedido, SUBCONTR-2026-0007 (Instalaciones Andinas E.I.R.L., depende de CONTR-2026-0001, firmado el
  22/07/2026, plazo al 30/01/2027): 84,600.00, adelanto 10 % (8,460.00), retención 5 %. V-01 ago 15 % 12,690.00 neto
  11,421.00 pagada el 12/09; V-02 set 30 % 25,380.00 neto 22,842.00 pagada el 14/10; V-03 oct 10 % 8,460.00 neto
  7,614.00 aprobada por pagar; V-04 nov 20 % 16,920.00 neto 15,228.00 por aprobar (hace 4 días). Pagado 38,070.00
  (45 %), por pagar 8,460.00, por aprobar 16,920.00, por ejecutar 21,150.00; adelanto por amortizar 8,460.00 −
  2,326.50 = **6,133.50**; retenido **2,326.50**. Líneas: Canalizaciones 32,400.00 (le pagas 100 %), Tendido de cable
  UTP Cat 6 38,700.00 (80 %), Certificación de puntos 13,500.00 (sin avance). Al cliente: 70 % en PC-01.01 y 0 % en
  PC-03.03 → «le pagas 75 %, cobraste 59 %».
- El ejemplo de la valorización 3 del v4 (CONTR-2026-030, neto 108,776.04) no se reproduce tal cual: su K de 1.0148 no
  sale de sus propios índices (ver `t2-formula-polinomica`).

## Supuestos sin confirmar

- El avance se ingresa como porcentaje por partida (no metrado), sobre el presupuesto vigente.
- La base de la fórmula es el mes anterior a la firma del contrato.
- La amortización del adelanto directo es el % del avance hasta agotarlo; la de materiales se escribe a mano.
- La retención de garantía se escribe por valorización; desde la v2 se devuelve al liberar la retención; no hay
  liquidación del contrato ni del subcontrato todavía; tampoco consorcios.
- (v2) Alarma: avance acumulado del subcontratista contra el avance valorizado al cliente en las mismas partidas del
  alcance (ponderado por el monto de cada partida; aprobadas y facturadas); aviso desde más de 10 puntos.
- (v2) El «logo o avatar» del subcontratista son sus iniciales (no hay ficha de proveedor con logo); desde v3 solo en la
  bandeja «Por aprobar»: la hoja lleva el recuadro «% PAGADO».
- (v3) La demo del pedido va en el proyecto de la red de datos (CONTR-2026-0001), no en un «pabellón de ingeniería»:
  Canalizaciones y Tendido se imputan a PC-01.01 y Certificación a PC-03.03. Por eso lo cobrado sale 70 % / 70 % / 0 %
  (el pedido decía 80 % y 62 %) y la alarma dice «cobraste 59 %» (el pedido, 60 %).
- (v3) En la demo, la amortización es 5 % de cada valorización (no el 10 % del adelanto): así salen los netos y el
  «por amortizar 6,133.50» del pedido. Las valorizaciones nuevas amortizan el adelanto % como siempre.
- (v3) «POR PAGAR» solo cuando nada espera aprobación (como en el lienzo); «Retención por devolver» como aviso del
  filtro para los terminados que aún la tienen.
- (v3) En la ficha, «Por pagar» es lo valorizado aprobado sin pagar (bruto, 8,460.00): las seis cifras suman el monto;
  el neto (7,614.00) está en su «De dónde sale». La cifra de arriba «Por pagar» sigue siendo el neto.
- (v3) El año del filtro es el de la firma del subcontrato.
- «Habilitar factura» solo marca la valorización (el comprobante llega en el tramo 5).

## Atajos tomados

- Estados como texto; sin acciones registradas; consultas directas en las pantallas.
- El subcontratista va por nombre (sin ficha de proveedor).
- «Pagada» del subcontrato se pone a mano en la demo (Tesorería, tramo 5); también `retencion_pagada` del terminado.
- (v2) Tarjetas, cifras y alarma se calculan en cada carga (`SubcontratosService::estados()`), sin guardarse.
- (v3) Los filtros, sus cantidades y el orden se calculan en la página sobre la lista completa (sin consulta por filtro).
- (v3) El contrato del que depende un subcontrato se lee del proyecto (primer contrato), sin columna propia.

## Dónde está en el código

`app/Modules/Erp/Valorizaciones/` (provider, migración, `Services/ValorizacionesService.php`,
`Filament/Pages/ValorizacionesDeContrato.php` y `Subcontratos.php`); datos en `DemoSeeder::tramo4()`. v2:
`Services/SubcontratosService.php`, `Acciones/LiberarRetencion.php`, `AccionesDeSubcontrato.php`, vistas
`resources/views/subcontratos/`; demo `Demo\SubcontratosCasosSeeder`. v3: `Filament/Pages/Subcontratos.php` (con
`AbreHojaEnVentana` y `PaginaDeTarjetas` de Núcleo) y `HojaSubcontrato.php` (`/subcontratos/{id}`); vistas
`tarjeta`, `hoja`, `clip`, `barra`; la pieza de hoja `nucleo::filament.hoja.*`; migración
`2026_12_15_110001_subcontratos_hoja_y_adendas`. Se quitaron `FichaSubcontrato` y el panel.

## Cambios desde la versión anterior

- **v2** (observaciones-6, MV-072): `/subcontratos` pasa de tabla a bandeja + tarjetas con barra apilada, alarma de
  pagar de más, cinco cifras, chips, ficha, panel y avisos en Mien; nueva operación Liberar retención. El acumulado al
  cliente cuenta también las valorizaciones facturadas. Demo: SUBCONTR-2026-0001 igual que en el v4 (val. 2 por aprobar,
  «le pagas 75 %, cobraste 41 %»); SUBCONTR-2026-0002 con 11,250.00 por pagar; SUBCONTR-2026-0003 con la alarma (65 % contra
  30 %); SUBCONTR-2026-0004 al 100 %, listo para liberar 160.00, sin valorizar al cliente; SUBCONTR-2026-0005 terminado con
  2,250.00 devueltos.
- **v2 · MV-196** (observaciones-22, punto 4): la sigla de los subcontratos pasa de SC a SUBCONTR. Los existentes se
  renumeran conservando año y correlativo (SC-2026-0003 → SUBCONTR-2026-0003), el contador de la serie sigue donde iba y
  los conceptos de caja que citen un subcontrato se corrigen. Las demás siglas no cambian.
- **v3 · MV-194** (observaciones-22, punto 2.4): Subcontratos como «la hoja engrapada a su contrato» (la «H» del lienzo
  `contratos-cintas/SubEstilos`), filtros en columna a la izquierda, 6 hojas por página y la ficha completa
  (`FichaSub`) en una ventana al centro con dirección propia. Se quitan el panel deslizante, el doble clic, la ficha
  aparte (`/subcontratos/ficha?id=` ya no existe) y los chips. La alarma pasa de ámbar a coral (el pedido lo dice para
  la cinta y la caja). Nuevos datos del subcontrato (RUC, contacto, firma, plazo), descripción por línea del alcance y
  lo valorizado por línea. Demo: SUBCONTR-2026-0007 con los números del pedido.
