# Ficha · Valorizaciones y subcontratos (flujo 10)

- **Estado:** en curso (v5, observaciones-26; la v1 quedó aprobada)
- **Versión:** v5 (observaciones-26, punto 7: portada de tarjetas y ficha del contrato mes a mes, MV-245; v4: observaciones-22)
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

- **MV-245** (ficha) · Valorizaciones con portada de tarjetas por contrato (avance frente al plazo, valorización del
  mes con la tira de 5 fases y su siguiente paso) y la ficha del contrato con cifras, curva mes a mes y valorizaciones
  desplegables con su avance por partida y «Del avance al neto». El cálculo no cambia.
- **MV-210** (cruza módulos) · Subcontratos con su ícono propio: la hoja con tres esquinas dobladas y su tachuela (`tq-hoja-tachuela`), en lugar de la llave con el destornillador.

- **MV-194** (cruza módulos: Contratos, Subcontratos y la pieza de cintas) · Subcontratos como «la hoja engrapada a su contrato»: tres esquinas dobladas, gancho con «Depende de CONTR-… ›», membrete con cintas, recuadro «% PAGADO», barra en capas, filtros a la izquierda y la ficha completa en una ventana al centro (`/subcontratos/{id}`). Reemplaza la tarjeta, el panel deslizante y la ficha aparte de MV-072.
- **MV-197** (ficha; toca Presupuestos por lo comprometido) · Un subcontrato se corrige con «Editar» mientras no tenga valorizaciones; con ellas, cambia por adenda; se anula sin valorizaciones y se culmina con el 100 % aprobado. Acciones registradas con su permiso, en el menú ⋯ de la ficha.
- **MV-196** (ficha; toca Mien y el buscador) · Los subcontratos llevan la sigla SUBCONTR (`SUBCONTR-2026-0001`), con el mismo año y correlativo; los existentes se renumeran.
- **MV-072** (ficha; la alarma lee Valorizaciones y los avisos tocan Mien) · Subcontratos en tarjetas, con la alarma de pagar de más y la liberación de la retención.
- **MV-009** (general) · Aprobada sin revisión, como todas hasta terminar el sistema; los cambios vienen al final.

## Pantallas y navegación

- **Inicio:** cajas «Valorizaciones» y «Subcontratos» (ERP).
- **Valorizaciones** (MV-245; Facturación y cobranza › Valorizaciones, `/valorizaciones`): un solo techo (25.4).
  Filtros: Valorización del mes (Todas, Borrador, Presentada, Aprobada por facturar, Facturada), **Avance frente al
  plazo** (Adelantada, A tiempo, Atrasada) y Línea de solución. Arriba el buscador (contrato, entidad u obra) y **+ Nueva
  valorización** (elige el contrato y abre su ficha con la ventana de la valorización). Cuatro cifras: Aprobadas por
  facturar (con IGV, con enlace a Facturas emitidas), Presentadas esperando a la entidad (y el día en que vence su
  plazo), Borradores del mes (se presentan hasta el 5 del mes siguiente) y Adelantos por amortizar (en N contratos).
  - **Una tarjeta por contrato que valoriza** (2 por fila; toda la tarjeta abre su ficha): código, entidad, obra y monto;
    barra de avance con una marca de lo que debería llevar a hoy y «Adelantada / A tiempo / Atrasada N puntos»; la
    valorización del mes (la última) con la tira de 5 fases (Borrador, Presentada, Aprobada, Facturada, Cobrada: lo
    hecho claro, lo en curso parpadea), «En curso: …» y «paso N de 5»; la frase del siguiente paso con su color.
- **Ficha del contrato** (`/valorizaciones?contrato=…`): «‹ Volver a Valorizaciones»; título de la obra; debajo
  contrato, entidad, firmado el, plazo hasta y «ver el proyecto». Botones **+ Valorización de <mes>** (el siguiente al
  de la última; el panel de siempre con el porcentaje de cada partida) y **Registrar adelanto**.
  - **Cuatro cifras:** Monto del contrato (con IGV); Valorizado (% y cuánto falta); Adelanto directo (por amortizar y
    cuándo vence su carta fianza); Cobrado (N de M valorizaciones).
  - **«Avance frente al plazo»** mes a mes, del mes de inicio al del fin del plazo: barra gris lo que debería llevar a
    fin de mes, barra turquesa lo que lleva (coral suave si quedó más de 2 puntos por debajo); el ritmo al lado del título.
  - **Valorizaciones, mes a mes**, desplegables (la más reciente abierta): nombre y mes, avance del mes y acumulado, tira
    de fases con su frase, **Neto a facturar** (con IGV). Abierta: **Avance por partida** (partida, precio
    contractual, % antes, % este mes, monto) y **«Del avance al neto»** (avance del mes, + reajuste con su K, −
    amortización del adelanto con su %, − de materiales y − retención si las hay, − penalidad, neto sin IGV, + IGV, =
    neto a facturar con IGV). Botón según la fase: **Presentar a la entidad** (borrador), **La entidad la aprobó**
    (presentada), **Ir a facturarla** (aprobada: a Facturas emitidas, donde está en «Listo para facturar») o **Ver la
    factura** (facturada o cobrada).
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
  - **La hoja engrapada** (una por subcontrato, por urgencia; 9 por página con el pie común de MV-191): la hoja de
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

- **Presentar a la entidad (MV-245):** sin campos; solo un borrador. Queda presentada con la fecha de hoy.
- **La entidad la aprobó (MV-245):** sin campos; desde presentada (o borrador). Queda aprobada y aparece en «Listo
  para facturar».
- **+ Nueva valorización desde la portada (MV-245):** contrato (vigente); lleva a su ficha con el panel de la
  valorización abierto.
| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Registrar adelanto | tipo (directo o materiales), monto sin IGV, % de amortización, fecha | — | adelanto del contrato |
| Nueva valorización | periodo AAAA-MM, % del periodo por partida, amortización de materiales, retención % | no hay otra en borrador; ninguna partida pasa del 100 % acumulado | borrador con la cuenta completa; base de la fórmula = el mes anterior a la firma |
| Aprobar valorización | — | borrador | aprobada, por facturar |
| Nuevo subcontrato | proyecto, subcontratista, RUC, contacto, objeto, adelanto %, retención %, firmado el, plazo hasta, alcance (partida, descripción, monto; dos líneas pueden ir a la misma partida) | — | `SUBCONTR-AAAA-NNNN`; cada línea del alcance queda comprometida en su partida por su monto |
| Valorización del subcontratista | subcontrato, periodo, avance % (o, por dentro, el monto de cada línea) | en ejecución; lo valorizado no pasa del monto vigente | por aprobar: cada línea valoriza su monto × avance (se guarda por línea); amortización = monto × adelanto %; retención = monto × retención %; neto = monto − ambas |
| Aprobar (subcontrato) | — | por aprobar | aprobada; cada línea del alcance, ejecutado += lo valorizado en ella |
| Editar (v3 · MV-197; acción `erp.valorizaciones.editar-subcontrato`, mismo permiso) | subcontratista, RUC, contacto, objeto, adelanto %, retención %, firmado el, plazo hasta, alcance completo (partida, descripción, monto) | en ejecución y **sin ninguna valorización**; adelanto y retención de 0 a 100 %; al menos una línea; partidas hojas del árbol del proyecto | el monto pasa a la suma del alcance; lo comprometido de cada partida se ajusta (una línea que cambia de partida libera la vieja y compromete la nueva; la que se quita libera lo suyo) |
| Adenda (v3 · MV-197; `erp.valorizaciones.adenda-subcontrato`) | fecha, motivo (Mayor alcance, Menor alcance, Cambio de partida, Otro → «¿Cuál?» obligatorio), por línea del alcance cuánto suma (+) o quita (−), o una partida nueva del árbol con su descripción y monto (> 0) | en ejecución y **con valorizaciones**; ninguna línea queda por debajo de lo ya valorizado en ella (todas las valorizaciones, también por aprobar) | número correlativo por subcontrato; cambia el monto vigente y lo comprometido de cada partida (vía imputaciones; el destino lo da Presupuestos); queda en la lista «Adendas» de la ficha y la hoja dice «con N adendas» |
| Anular (v3 · MV-197; `erp.valorizaciones.anular-subcontrato`) | motivo (Error de registro, El subcontratista desistió, Se hará con personal propio, Otro → detalle), fecha | en ejecución y **sin valorizaciones** | lo comprometido de sus partidas queda en cero; estado «Anulado» con motivo y fecha; se ve marcando «Anulados» en el filtro de estado |
| Culminar (v3 · MV-197; `erp.valorizaciones.culminar-subcontrato`) | fecha de culminación (no futura) | en ejecución, nada por aprobar, **100 % aprobado** | estado «Terminado»; si queda retención, la hoja dice «retención por devolver» y «Liberar retención» sigue activo hasta liberarla |
| Liberar retención (v2; acción registrada, permiso `erp.valorizaciones.liberar-retencion`) | fecha de conformidad, nota | 100 % aprobado; retención sin liberar todavía (desde v3 también si ya está culminado); no anulado | la retención acumulada queda por pagar al subcontratista (`retencion_liberada`); el subcontrato pasa a «terminado» con su conformidad |

## Datos

- **MV-245:** la valorización guarda cuándo se presentó; su estado puede ser borrador, presentada, aprobada o
  facturada («cobrada» sale de su factura).
Tablas nuevas `contrato_adelantos`, `valorizaciones` (contrato, número, periodo, periodo base, avance, factor K,
reajuste, amortizaciones, retención, penalidad, neto, estado), `valorizacion_lineas` (código y descripción de la
partida del presupuesto, total contractual, % y monto), `subcontratos`, `subcontrato_alcance` (origen de su
imputación) y `subcontrato_valorizaciones`. Permisos `erp.valorizaciones.ver` y `.gestionar`.

v3 (MV-194): el subcontrato guarda RUC y contacto del subcontratista, fecha de firma y plazo; cada línea del alcance
su descripción propia (la partida es a dónde se imputa); cada valorización lo valorizado por línea y su fecha de pago.
El contrato del que depende es el del proyecto.

v3 (MV-197): `subcontrato_adendas` (subcontrato, número, fecha, motivo, detalle, monto con signo) y
`subcontrato_adenda_lineas` (línea del alcance, monto con signo, si nació con la adenda); el subcontrato guarda motivo,
detalle y fecha de anulación y la fecha de culminación. `subcontratos.monto` es el vigente (original + adendas).
Estado `en_ejecucion` | `terminado` | `anulado`.

## Reglas y números

- **MV-245 · Fases:** borrador → presentada (al presentarla; desde ese día la entidad tiene 15 días para aprobarla)
  → aprobada → facturada (al emitir su factura) → cobrada (su factura quedó cobrada; no es un estado guardado). La
  presentada, como el borrador, impide liquidar el contrato y cerrar el proyecto.
- **MV-245 · Avance frente al plazo:** avance = suma del avance de sus valorizaciones (todas) ÷ venta sin IGV del
  contrato; debería llevar = días desde el inicio ÷ plazo en días (en línea recta, tope 100 %). Adelantada si va más de
  2 puntos por encima, atrasada si más de 2 por debajo; si va atrasada, la frase del siguiente paso dice «riesgo de
  penalidad» y va en coral. Valorizado (con IGV) = monto del contrato × avance.
- **MV-245 · Por amortizar** (corrección): lo amortizado cuenta desde que la valorización deja el borrador (presentada,
  aprobada y facturada); antes solo contaba las aprobadas y, al facturarse, el adelanto volvía a quedar por amortizar.
- **MV-245 · Demo:** CONTR-2026-0001 con su valorización 4 (oct) presentada el 8 de diciembre (la entidad tiene hasta el
  23), atrasado 13.3 puntos (69.6 % contra 82.9 %), carta fianza del adelanto CF-2026-00312 hasta el 31 de enero; su
  valorización 3 es la F001-00000016 (girada) y la 2 está cobrada. CONTR-2025-0003 con la valorización 3 (nov) en
  borrador que completa el 100 % (a tiempo). CONTR-2025-0002 con su valorización 1 aprobada (en «Listo para facturar»).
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

- **MV-245:** la entidad tiene 15 días calendario para aprobar una valorización presentada; lo programado es en línea
  recta sobre el plazo (no hay cronograma valorizado); una tarjeta solo aparece cuando el contrato ya tiene una
  valorización (los contratos por hitos, como CONTR-2026-0003, no salen); los borradores se presentan hasta el 5 del
  mes siguiente; la carta fianza que se muestra es la garantía de tipo «adelanto» del contrato; «La entidad la aprobó»
  la marca quien gestiona valorizaciones; se dejó de ofrecer el botón «Contrato» (se elige desde la portada).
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
- (v3 · MV-197) Los motivos iniciales: adenda (mayor alcance, menor alcance, cambio de partida, otro) y anular (error
  de registro, el subcontratista desistió, se hará con personal propio, otro).
- (v3 · MV-197) «Ya valorizado» en una línea cuenta todas sus valorizaciones, también las por aprobar.
- (v3 · MV-197) El adelanto se calcula sobre el monto firmado: una adenda no lo cambia.
- (v3 · MV-197) Culminar pide fecha y no pide conformidad (la conformidad queda en «Liberar retención»).
- (v3 · MV-197) Demo: SUBCONTR-2026-0008 sin valorizaciones (Editar y Anular en ⋯); SUBCONTR-2026-0003 con la
  adenda 1 (10/11/2026, mayor alcance, partida nueva «Supresión de incendios del centro de datos» +9,800.00 en
  PC-03.03: 36,000.00 → 45,800.00); SUBCONTR-2026-0009 anulado el 20/10/2026 (se hará con personal propio).
- «Habilitar factura» solo marca la valorización (el comprobante llega en el tramo 5).

## Atajos tomados

- **MV-245:** el avance, el ritmo, la curva y la frase del siguiente paso se calculan al pintar
  (`ValorizacionesService::tablero` y `ficha`), una consulta por contrato y por valorización; «cobrada» se deduce de
  la factura; el siguiente paso de una facturada reutiliza el de Cobranzas.
- Estados como texto; sin acciones registradas; consultas directas en las pantallas.
- El subcontratista va por nombre (sin ficha de proveedor).
- «Pagada» del subcontrato se pone a mano en la demo (Tesorería, tramo 5); también `retencion_pagada` del terminado.
- (v2) Tarjetas, cifras y alarma se calculan en cada carga (`SubcontratosService::estados()`), sin guardarse.
- (v3) Los filtros, sus cantidades y el orden se calculan en la página sobre la lista completa (sin consulta por filtro).
- (v3) El contrato del que depende un subcontrato se lee del proyecto (primer contrato), sin columna propia.
- (v3 · MV-197) Editar y Adenda llevan su lista de líneas como texto JSON dentro de la acción registrada (en el
  original, una lista de líneas con su validación); los motivos son una lista en el código, no el catálogo de motivos
  de Núcleo. Al quitar una línea, su imputación en cero se borra directo en la tabla (en el original, el servicio de
  imputaciones).

## Dónde está en el código

- **MV-245:** `ValorizacionesService` (FASES, HECHAS, tablero, ficha, presentar, conIgv), la página
  `ValorizacionesDeContrato` con su vista `valorizaciones::valorizaciones`, demo en
  `Demo/ValorizacionesTableroSeeder`; migración `2026_12_17_700001_valorizacion_presentada`.
`app/Modules/Erp/Valorizaciones/` (provider, migración, `Services/ValorizacionesService.php`,
`Filament/Pages/ValorizacionesDeContrato.php` y `Subcontratos.php`); datos en `DemoSeeder::tramo4()`. v2:
`Services/SubcontratosService.php`, `Acciones/LiberarRetencion.php`, `AccionesDeSubcontrato.php`, vistas
`resources/views/subcontratos/`; demo `Demo\SubcontratosCasosSeeder`. v3: `Filament/Pages/Subcontratos.php` (con
`AbreHojaEnVentana` y `PaginaDeTarjetas` de Núcleo) y `HojaSubcontrato.php` (`/subcontratos/{id}`); vistas
`tarjeta`, `hoja`, `clip`, `barra`; la pieza de hoja `nucleo::filament.hoja.*`; migración
`2026_12_15_110001_subcontratos_hoja_y_adendas`. Se quitaron `FichaSubcontrato` y el panel.

## Cambios desde la versión anterior

- **v5** (2026-12-17): observaciones-26, punto 7: portada de tarjetas y ficha del contrato mes a mes, MV-245.
- **v4** (MV-210): ícono propio de Subcontratos en su caja, su pantalla y el buscador.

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
- **v3 · MV-197** (observaciones-22, punto 5): nuevas operaciones Editar, Adenda, Anular y Culminar (acciones
  registradas con su permiso, sembrado al rol `desarrollo`), en el menú ⋯ de la ficha según el estado; estado
  «Anulado»; lista «Adendas» en la ficha; lo valorizado se guarda por línea (la regla de la adenda lo necesita). Liberar
  retención acepta un subcontrato ya culminado. Sin prueba automática (no hay `tests/`): se revisó corriendo cada
  operación con el ejecutor de acciones dentro de una transacción deshecha (editar, adenda por debajo de lo valorizado
  rechazada, culminar con retención pendiente, anular liberando lo comprometido) y con capturas.
