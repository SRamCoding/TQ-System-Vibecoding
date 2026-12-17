# Ficha · El ciclo del dinero: facturación, pagos, caja, rendiciones y resultado real (flujos 4 a 7)

- **Estado:** en curso (v6, observaciones-13; la v3 quedó aprobada)
- **Versión:** v15 (observaciones-26, punto 6: la conciliación bancaria, MV-244; v14: observaciones-26, punto 4: la ficha de la factura, MV-243; v13: observaciones-26, punto 3: Facturas emitidas con «Listo para facturar», estado en SUNAT y Subir XML, MV-242; v12: observaciones-26, punto 5: la barra de antigüedad de Cobranzas mide clientes, MV-240; v11: observaciones-25, punto 9: Cobranzas por cliente con la tira de fases y la ficha del cliente, MV-231 a MV-236; v10: observaciones-25: tipos de gestión y motivos de no pago como listas, MV-227; v9: observaciones-21: tarjetas livianas y el detalle de «Margen por proyecto», MV-190; v8, observaciones-18: «¿Cuánto se ganó?» pasa a ser la sección «Margen por proyecto» de Así va Techquk, MV-162; v7: tarjetas, vistas y su panel, MV-140)
- **Tramo de la ruta:** T5
- **Aprobada (v3):** 2026-11-20 · etiqueta `aprobado/t5-finanzas-v3`
- **Aprobada (v2):** 2026-11-20 · etiqueta `aprobado/t5-finanzas-v2`
- **Aprobada (v1):** 2026-11-20 · etiqueta `aprobado/t5-finanzas-v1`
- **Fuentes del diseño (v6):** lienzo `docs/vibe/pedidos/lienzos/finanzas/finanzas.html` (hecho por el agente y
  aprobado por Sebastián: «así me gusta»).
- **Fuentes del diseño:** `docs/diseno/v4/parte-4-flujo-04.md` a `flujo-07.md`; `docs/vibe/ruta-mvp.md` (tramo 5).

## Qué hace

Cierra el camino del dinero y responde la pregunta del sistema: **¿cuánto se ganó realmente en cada proyecto?** La
valorización aprobada se factura por su neto (bandeja por facturar) y se cobra; la detracción del 4 % de las entidades
públicas entra a su cuenta del Banco de la Nación. La factura del proveedor se registra contra su orden y se cruza con
lo recibido (orden, recepción y factura); Tesorería la programa y la paga en su tablero, y el pago pasa a «pagado» en
las partidas. Los fondos por proyecto (rendiciones y caja chica) se rinden con sus comprobantes, que se aprueban como
costo; lo no gastado vuelve a caja. Todo movimiento queda en caja y bancos, conciliable, y el flujo de caja muestra lo
real y lo proyectado por mes. «¿Cuánto se ganó?» y la tarjeta «Resultado real» del proyecto juntan todo.

## Decisiones de Sebastián

- **MV-244** (ficha) · Conciliación bancaria como el lienzo: cuentas a la izquierda, banco · sistema · diferencia
  (verde en cero), cada movimiento con su pareja en Coinciden, Para revisar y Sin pareja; también los cargos
  (proveedores, planilla, comisiones); lo sin pareja se registra como gasto con centro de costo o saldo a favor, o se
  busca su factura.
- **MV-243** (ficha) · La ficha de la factura como el lienzo: «Corregir o vender ▾» (nota de crédito, nota de débito,
  factoring, Dar de baja), cuatro cifras, de dónde sale, la escalera, su cobranza con la tira de 5 fases, las notas y
  el historial. Conserva lo de MV-110.
- **MV-242** (ficha) · Facturas emitidas: aviso coral de las rechazadas, «Listo para facturar», cuatro cifras, la
  lista en filas con SUNAT y Cobranza, y «Subir XML» con lectura de varios XML, origen sugerido por regla y tres
  opciones si el monto no coincide. Reemplaza «Facturar valorización».
- **MV-240** (cruza módulos) · Toda barra partida que filtra reparte su ancho según cuántas tarjetas o filas abre cada
  parte; el dinero va escrito debajo. En Cobranzas, la barra de antigüedad mide clientes.
- **MV-231 a MV-236** (observaciones-25, punto 9) · Cobranzas por cliente (tarjetas, sin barra en la tarjeta),
  vistas Por cliente · Por etapa en caja vertical con sus filtros, el ámbar solo para «se está demorando» (barra de
  antigüedad en turquesas y coral), la tira de 5 fases con la fase en curso parpadeando, la ficha del cliente y
  Registrar gestión con las dos listas y su «+ Otra».
- **MV-227** (cruza módulos) · Los tipos de gestión de cobranza y los motivos de no pago son listas de Directorio ›
  Listas › Cobranza.
- **MV-190** (ficha) · «Margen por proyecto» con tarjetas livianas en tres columnas (sin barra, sin borde de color, sin la línea vendido/costo) y un detalle que explica dónde se fue el margen: frase, tres cifras y «Del margen presupuestado al real» en puntos de margen, con lo aprendido de casos parecidos y el pie «Abrir proyecto» · «Anotar lo aprendido». Reemplaza las tarjetas y el panel de MV-140.
- **MV-154** (cruza módulos) · Caja y bancos reemplaza el gráfico del flujo con zoom por la curva de caja de la portada
  Techquk (real, esperado, proyectado; mes actual al centro; clic en un mes, su nube). Una sola proyección para toda la
  app (`ProyeccionCaja`): la portada, Caja y bancos, la regla del colchón y las cifras de Mien. Al empezar cada mes se
  guarda la foto de la proyección (lo esperado). Ver la ficha `op-techquk.md`.

- **MV-125** (cruza módulos) · Finanzas cuenta el camino del dinero que sale en cinco cajas con el lenguaje de Gerencia de proyectos (cifras, chips, tarjetas, panel, colores por estado): Por pagar (tablero arrastrable), Caja y bancos (cuentas, gráfico del flujo con zoom para acercar y alejar, movimientos por conciliar), Fondos y rendiciones, Servicios recurrentes y Para el contador. Reemplaza las seis cajas de antes.
- **MV-021** (cruza módulos) · Comprobantes se parte: Facturas emitidas y Cobranzas (Facturación y cobranza) y
  Facturas de proveedor (Finanzas).
- **MV-016** (cruza módulos) · Sus pantallas se reparten entre Techquk, Facturación y cobranza y Finanzas.
- **MV-009** (general) · Aprobada sin revisión, como todas hasta terminar el sistema; los cambios vienen al final.
- **MV-112** (ficha) · Botón «Consultar en el MEF» con año, unidad ejecutora y expediente para copiar; el captcha lo
  resuelve la persona.
- **MV-110** (cruza módulos) · Cobranza: ficha de la factura (SIAF a mano, requisitos, descuentos, gestiones), cifras y
  antigüedad, conciliación bancaria, estado de cuenta en PDF, notas de crédito y débito y factoring.

## Pantallas y navegación

- **Cobranzas** `/cobranzas` (observación 25.9, MV-231 a MV-234; reemplaza la lista de facturas de MV-021). Filtros
  a la izquierda: caja de vistas (Por cliente · Por etapa) y Tipo de cliente, Antigüedad, Gestión, Moneda, con su
  cantidad; arriba buscador (cliente, factura, expediente SIAF), «+ Registrar cobro» (elige la factura, fecha y
  cuenta) y «Enviar estados de cuenta» (el PDF de cada cliente). Franja del dinero: «S/ X nos deben · S/ Y ya
  vencieron», barra de antigüedad por días desde la emisión (0–30, 31–60, 61–90, más de 90; cada tramo filtra y su ancho es cuántos clientes abre, MV-240), y
  Entra esta semana, Cobrado este mes, Tardan en pagar (Estado · privados); cada cifra abre su «De dónde sale». Por
  cliente: tarjetas (3 por fila, 9 por página) con tira de fases (públicos y consorcios), siguiente paso con su tono
  y botones Registrar gestión (abre la ficha en el formulario) y Estado de cuenta. Por etapa: cinco columnas. La
  dirección guarda vista, filtros, búsqueda y página. - **Ficha del cliente** `/cobranzas/cliente/{clave}` (MV-235;
  la clave es el RUC, o RUC-c{contrato} si se factura vía consorcio). Miga a Cobranzas; encabezado con tipo, RUC,
  agente de retención y contacto principal; «Enviar estado de cuenta» y «+ Registrar cobro» (solo sus facturas);
  cuatro cifras; facturas desplegables (la más antigua abierta) con «Abrir la factura» para marcar fase, requisitos,
  notas y factoring; a la derecha Registrar gestión (MV-236) y la línea de tiempo.
- **Inicio (MV-016, MV-021, MV-139):** v8 (MV-162): «¿Cuánto se ganó?» ya no es caja de Techquk: es la sección
  «Margen por proyecto» al final de «Así va Techquk» (ver `op-techquk.md`); «Facturas emitidas» y «Cobranzas» en Facturación y
  cobranza; v6 (MV-125): en Finanzas, cinco cajas: «Por pagar», «Caja y bancos», «Fondos y rendiciones», «Servicios
  recurrentes» y «Para el contador» (la portada del proceso con su barra y sus cinco cajas). Las direcciones de las
  cajas de antes (`/facturas-proveedor`, `/tablero-pagos`, `/flujo-caja`, `/rendiciones`, `/servicios-vigencia`)
  llevan a las nuevas.
- **Lenguaje de las cinco cajas (v6):** cuatro cifras arriba donde aplica, chips de filtro con su cantidad, tarjetas
  con borde del color de su estado (coral vencido, ámbar por vencer, azul programado o abierto, verde pagado,
  conciliado o rendido), panel deslizante al clic, montos «S/ 1,234.56» con cifras alineadas. Sin tablas sueltas salvo
  la lista de movimientos. Claro y oscuro, con estilos propios (ninguna clase que la app no carga).
- **Por pagar** `/por-pagar` (v6): cifras **Vencido** (saldo y cuántas facturas abiertas con vencimiento pasado),
  **Vence esta semana** (próximos 7 días), **Programado** y **Pagado este mes** (egresos del mes con factura de compra).
  Chips Todas · Vencidas · Por vencer · No cuadra y buscador por proveedor, número o proyecto. Tablero de tres columnas
  con su cantidad y total: **Por programar** (en el orden que dejó Tesorería; si no, por vencimiento), **Programado**
  (por fecha) y **Pagado · últimos 30 días**. Cada tarjeta: proveedor, número · proyecto (o «Gasto directo»), monto y
  «venció hace 4 días» (coral), «vence en 3 días» (ámbar hasta 7 días) o «vence en 16 días»; en Programado «Pago 04/12 ·
  Banco Norte» (y «venció hace…» si ya venció); en Pagado «Op. 0048213 · 01/12». Si el cruce de tres vías no cuadra, el
  aviso coral «El cruce de tres vías no cuadra · …. No se paga hasta resolverlo.». **Arrastrar**: a Programado pide
  fecha de pago (el viernes siguiente propuesto) y cuenta; a Pagado, número de operación y fecha; de Programado a Por
  programar vuelve sin fecha ni cuenta; dentro de Por programar se ordena y el orden se guarda; una pagada no vuelve.
  **Clic**: panel con la factura (proveedor, RUC, origen, proyecto, orden, emisión, vencimiento, subtotal, IGV, total,
  detracción, pago programado, operación; **cruce de tres vías** por línea con pedido, recibido —coral si falta— e
  importe; guías de remisión; notas de crédito; pago). Botones arriba: **Leer factura por XML**, **Registrar factura**
  y **Notas de crédito por recibir (N)**.
- **Caja y bancos** `/caja-bancos` (v6): una tarjeta por cuenta (Banco Norte, Banco del Pacífico, Banco de la Nación ·
  detracciones, Caja) con su saldo de hoy (entradas menos salidas; negativo en coral) y «N movimientos por conciliar» o
  «Todo conciliado»; la elegida resaltada. **Gráfico de barras del flujo por mes**: ingresos (verde) y egresos (coral),
  lo proyectado en tono suave y con «*», la línea azul del saldo acumulado de todas las cuentas; el primer mes
  proyectado con saldo negativo, sombreado y en coral con «El saldo se vuelve negativo en feb. 27: − S/ 139,205.07».
  **Zoom** (pedido de Sebastián): botones +, − y Todo, rueda del ratón (acerca o aleja alrededor del puntero), pellizco
  en pantallas táctiles y arrastrar para moverse por los meses; de 3 meses a los 19 que hay (12 atrás y 6 adelante);
  abre en 12 meses (5 atrás, el actual y 6 adelante). Al pasar el puntero, cada barra y punto dice su monto. Debajo, los
  movimientos de la cuenta elegida con chips **Por conciliar N** y **Conciliados N**: fecha, movimiento, con qué
  cuadra (comprobante y si es cobro o pago, el fondo, o «Sin documento»), monto con signo; un clic en la fila concilia
  (en Conciliados, la devuelve a por conciliar).
- **Fondos y rendiciones** `/fondos` (v6): cifras Entregado y abierto, Por rendir (con cuántos gastos por aprobar),
  Abiertos hace más de 15 días (y el primero) y Rendido este mes. Chips Todos · Abiertos · Por rendir · Rendidos. Una
  tarjeta por fondo: a quién, código · proyecto (y «caja chica»), barra de lo gastado, «Gastado S/ … de S/ …», «Saldo
  S/ …», «Abierto hace N días» (coral si pasa de 15) o «Rendido en N días», y «N gastos por aprobar». **Clic**: panel
  con cifras (entregado, gastado, saldo), **Registrar gasto** (fecha, gasto, comprobante, monto, partida, foto),
  **Leer nota por foto** (partida y foto: la IA llena el resto, queda por aprobar) y **Rendir fondo** (sin gastos por
  aprobar); la lista de gastos con su foto (o un ícono de comprobante), fecha, comprobante, «leído de la foto por IA,
  revisar», monto y **Observar** / **Aprobar** o su estado. Arriba, **Entregar fondo**.
- **Servicios recurrentes** `/servicios-recurrentes` (v6, antes «Servicios con vigencia»): chips Todos · Vencen en 30
  días · Pago este mes; una tarjeta por servicio: descripción, tipo · proveedor · proyecto o «Empresa», «S/ 850.00 /
  mes» (o «/ año», «/ una vez»), «Próximo pago dd/mm/aaaa» (azul si es este mes) o «Sin pagos pendientes», «Contrato
  hasta el …» (coral e insignia «Vence en N días» si faltan menos de 30) y **Orden del periodo** (confirma y emite la
  orden aprobada y conforme). Arriba, **Nuevo servicio**.
- **Para el contador** `/exportar-contador` (v6): una tarjeta por mes (los seis anteriores al actual) con ventas,
  compras y movimientos (cuántos y total), insignia **Exportado** (verde, «Exportado el 05/11 por …») o **Pendiente**
  (ámbar; «Bajado: ventas; faltan los demás» si se bajó alguno), el aviso «Antes de exportar: 3 movimientos sin
  conciliar · 1 factura de compra sin XML» y los botones **Ventas**, **Compras** y **Movimientos** (CSV, como antes).
- *(Lo que sigue hasta «Proyecto → Resumen» describe las pantallas de Finanzas de la v5, reemplazadas por la v6.)*
- **¿Cuánto se ganó?** `/resultados` (MV-140, margen en dos tiempos MV-141; la tabla plana de antes salió). **v8
  (MV-162): ahora es la sección «Margen por proyecto» de «Así va Techquk»; las cifras de arriba que se describen aquí
  salieron (el margen está en la portada; costo real y «van a perder», en la línea corta del título). Lo demás, igual:**
  - **Arriba, año en curso:** Vendido del año (contratos firmados o con buena pro en el año, sin IGV: «S/ 2.55 M · 3
    contratos firmados o con buena pro en 2026»; MV-141), Costo real (de los proyectos del año), **Margen hoy → al cierre** («−3.9 % ↘ −14.9 %», color
    por el valor al cierre, nota «meta 15.0 %») y **Van a perder** (coral; «2 en marcha · 1 cerrado»; clic filtra).
    Toda cifra abre su «De dónde sale».
  - **Chips de vista:** Por proyecto (por omisión), Por tipo de negocio, Por entidad, Por año. **Chips de filtro** con
    su cantidad: Van a perder (coral: al terminar negativo, o real final negativo si está cerrado), Bajo la meta, Sobre
    la meta, En ejecución, Cerrados (un clic lo pone, otro lo quita). La vista, el filtro y el grupo quedan en la URL.
  - **Por proyecto (v9, MV-190):** tarjetas en tres columnas, los que van peor primero, sin barra, sin borde de color
    y sin la línea vendido/costo. Cada una: arriba el código chico en gris y, a la derecha, el estado como chip («En
    ejecución», azul suave; «Cerrado», gris); el nombre en semibold, dos líneas como máximo; «línea de solución ·
    cliente» en gris; separado por una línea fina, el margen de hoy grande (rojo si es negativo, azul de la franja si es
    positivo bajo la meta, verde si la cumple; en los cerrados, el real final) y, en los que están en ejecución, la
    flecha (verde si el cierre mejora, roja si empeora), el proyectado chico en azul y «al cierre»; abajo, en gris, «Se
    fue en <la causa más grande> · S/ 721 k», o «Cerró / Va sobre la meta», o «Cerró / Va como se presupuestó».
    Si no cabe, se acorta el nombre de la partida y el monto queda siempre a la vista (la línea completa, al pasar el
    ratón).
  - **Por tipo de negocio / entidad / año:** una fila por grupo con su barra y su margen al terminar ponderado por la
    venta, en su color, y «N proyectos · S/ …». Clic: vuelve a «Por proyecto» con solo ese grupo («Solo tipo de
    negocio: Software · Quitar»).
  - **Clic en una tarjeta (v9, MV-190):** panel lateral derecho. Encabezado: el código y, debajo, el nombre. Arriba:
    el estado como chip con «línea · cliente»; el margen de hoy grande con su color, la flecha y el proyectado al cierre
    en azul («hoy → al cierre»; cerrado: «margen real final»); una frase que explica, en azul si cierra positivo y en
    rojo si cierra negativo: cómo va hoy («Hoy va bien», «Hoy va bajo la meta», «Hoy pierde» o «Cerró»), cuántos puntos
    por debajo o por encima de lo presupuestado va a cerrar (con el % presupuestado) y en qué se va («Casi todo se va
    en …» si la mayor resta es más del 60 % de lo que resta; si no, «Lo que más se lleva: …»). Ejemplo PRY-2025-0003:
    «Hoy va bien, pero va a cerrar 2.0 puntos por debajo de lo presupuestado (6.0 %). Casi todo se va en no
    presupuestados.» Tres recuadros: Vendido (sin IGV), Costo a hoy (con «N % de avance» = costo a hoy ÷ costo al
    cierre) y Costo al cierre (proyectado, en azul). «Del margen presupuestado al cierre · en puntos de margen»: una fila
    por paso con su nombre, debajo en gris su motivo y monto («gastó de más · −S/ 720,594»), una barra y su valor a la
    derecha; primero el margen presupuestado, luego cada causa de la que más resta a la que más suma, al final el margen
    al cierre (real si está cerrado). Todas las barras del mismo alto y la misma escala (largo proporcional a los
    puntos); lo que resta en rojo, llenándose de derecha a izquierda; lo que suma y los dos totales en azul, de izquierda
    a derecha; el valor en el color de su barra. Debajo, «Ver todas las partidas de control ↗» (el proyecto en esa
    pestaña). «Lo aprendido · de casos parecidos»: hasta cuatro lecciones (título, causa y por qué se parece) con «Ver»
    (Lo aprendido buscando esa lección, otra pestaña). Pie fijo y opaco: «Abrir proyecto» y «Anotar lo aprendido» (otra
    pestaña; la lección llega con el proyecto y su causa más grande).
- **Proyecto → Resumen:** tarjeta **«Resultado real»** (facturado, por cobrar, costo real, por pagar a proveedores,
  margen real con su % y caja neta).
- **Facturas emitidas** `/facturas-emitidas` (MV-242, reemplaza MV-021): un solo techo con los filtros a la izquierda
  (Estado en SUNAT, De dónde sale, Cobranza, Emitida en), buscador, **Subir XML** (principal) y **Nota de crédito**. Debajo:
  un aviso en coral por cada factura rechazada por SUNAT («Corregir» abre su ficha), **Listo para facturar** (tarjetas
  de 4 por fila con origen, cliente, monto, desde cuándo y «Subir su XML» o «Programada»), cuatro cifras y la lista en
  filas de 20 (Factura, Cliente, De dónde sale, Emisión, Total, SUNAT, Cobranza); la fila abre la ficha de la factura.
  **Subir XML** abre una ventana al centro (X, Esc o clic afuera) con la zona para arrastrar, un bloque por XML y
  «Cancelar» · «Confirmar N facturas».
- **Cobranzas** `/cobranzas` (MV-021): las ventas por cobrar, lo vencido primero, y las cobradas en los últimos 60
  días. Columna **Plazo**: «Vencida hace N d» (rojo), «Vence hoy» o «Vence en N d» (ámbar si faltan 7 días o menos),
  «Cobrada» (verde). Subtítulo: «Por cobrar S/ … · vencido S/ … (N facturas)». En cada una, **Cobrar**.
- **Facturas de proveedor** `/facturas-proveedor` (MV-021): las compras con su columna de cruce y SUNAT («Orden ✓
  recepción ✓ factura ✓» o «Diferencia con la recepción») y su estado (por programar, programado, pagado, anulado).
  Botones **Subir XML de factura** y **Registrar factura de proveedor** (orden recibida, serie y número, RUC, emisión,
  días de crédito, subtotal si difiere). `/comprobantes` lleva a Facturas emitidas.
- **Tablero de pagos** `/tablero-pagos`: tres columnas (Por programar, Programado, Pagado de los últimos 15 días) con
  tarjetas: proveedor, total, comprobante, proyecto, vencimiento (rojo si venció) o fecha programada, aviso de
  diferencia en el cruce; botones Programar (al viernes siguiente) y Pagar.
- **Flujo de caja y bancos** `/flujo-caja`: por mes, ingresos, egresos, neto y acumulado (los meses desde el actual en
  cursiva, «proyectado»); debajo, los movimientos (fecha, cuenta, concepto, monto con signo, conciliado) con filtro por
  cuenta y conciliado, y «Conciliar».
- **Fondos y rendiciones** `/rendiciones`: subtítulo con cada fondo abierto (entregado, rendido, saldo); tabla de
  gastos (fondo y responsable, fecha, gasto con comprobante y «leído de la foto por IA, revisar», imputación, monto,
  estado) con Aprobar y Observar. Botones: Entregar fondo, Registrar gasto, Rendir fondo.
- **Ficha de la factura** (MV-243 sobre MV-110; `/factura/{id}`; clic en una fila de Facturas emitidas, en una factura
  de Cobranzas o de la ficha del cliente). Arriba «‹ Volver a …»; título «Factura F001-…» con sus etiquetas (SUNAT:
  aceptada/con observaciones/rechazada/anulada y la de cobranza); debajo el cliente (enlace a su ficha de Cobranzas si
  está por cobrar), RUC, «emitida el …» y «crédito a N días». Botones: **PDF** (representación impresa, otra pestaña),
  **XML y CDR** (descarga el XML), **«Corregir o vender ▾»** (Nota de crédito, Nota de débito, Vender la factura
  (factoring), **Dar de baja** en coral, con motivo), **+ Registrar cobro** (el principal) y «⋯» (La entidad pagó al
  banco, cobrar la garantía retenida, estado de cuenta del cliente, responsable).
  - **Cuatro cifras:** Total facturado (base + IGV), Llegará a la cuenta («ya sin la retención del 3 %» o la detracción),
    Cobrado («sin cobros todavía»), Vence (fecha y «en N días» o «venció hace N días», en coral).
  - **Izquierda:** **De dónde sale** (la valorización con su mes, su aprobación, contrato, proyecto, avance acumulado y
    «Ver la valorización»; o el hito, servicio o venta con «Ver el contrato»); **Lo que dice la factura** (en una
    valorización, sus partidas del mes y el reajuste y amortizaciones; si no, su línea) y la escalera Base · IGV ·
    Total facturado · − notas, detracción, retención, penalidad, garantía · Llega a la cuenta, con «Descuentos de la
    entidad»; **Requisitos para cobrar** y **Gestión de cobranza** (como en MV-110).
  - **Derecha:** **Su cobranza** con la tira de 5 fases de 25.9 (lo hecho claro, lo en curso parpadea; clic en una fase
    la marca), la frase del siguiente paso con su color (la misma de Cobranzas) y «Ver en Cobranzas ›»; desplegable
    «Dónde está el pago en la entidad (SIAF)» con el MEF y «Marcar fase». **Notas de crédito y débito** (o «Ninguna…»).
    **Historial**, lo último arriba: XML subido o emitida, aceptada/observada/rechazada por SUNAT, las fases del SIAF,
    las gestiones, los cobros y las notas.
- **Cobranzas** (MV-110): cifras (por cobrar, vencido, garantías retenidas, cobrarás este mes con el siguiente, días
  promedio de cobro contra la meta); barra de antigüedad por tramos (al día, 1–30, 31–60, 61–90, +90) y tabla por
  cliente (te debe, vencido, tarda en pagar); clic en un tramo o cliente filtra la tabla («ver todas»). La tabla suma la
  columna SIAF (fase actual).
- **Conciliación bancaria** (MV-244 sobre MV-110; Facturación y cobranza › Conciliación bancaria, `/conciliacion`).
  A la izquierda las **cuentas** (Banco Norte, Banco del Pacífico, Banco de la Nación de detracciones), cada una con
  «N por conciliar» o «al día»; debajo los filtros Movimientos (Coinciden · Para revisar · Sin pareja, con su punto y
  cantidad) y Tipo (Entradas (abonos) · Salidas (cargos)). Arriba el buscador (glosa, monto, cliente o proveedor) y
  **Subir estado de cuenta** (el principal: archivo, banco, cuenta, saldo final según el banco y su fecha).
  - **Franja:** según el banco (con su fecha), según el sistema y la **Diferencia**: ámbar con «N movimientos por
    conciliar» y verde con «Cuadrado: el banco y el sistema dicen lo mismo» al llegar a cero; debajo, cuándo se subió
    el estado de cuenta y cuántos movimientos trae.
  - **Cada movimiento, de dos lados:** lo que dice el banco (fecha, glosa en letra de máquina, monto: entradas en verde,
    salidas en rojo con «−»), una flecha y su pareja en el sistema con el porqué.
  - **Coinciden** (verde): cobros, detracciones, pagos a proveedores y planilla, con **Confirmar** y **Cambiar**, y
    arriba **«Confirmar los N»**. **Para revisar** (ámbar): «Es este cobro parcial» (o «Es este») y **Elegir otro**.
    **Sin pareja** (coral): un cargo se **Registra** como gasto o «Es un pago» (elige la factura por pagar); un abono,
    **Buscar factura** o **Saldo a favor**. Lo conciliado queda «✓ Conciliado» en verde y los contadores bajan.
- **Estado de cuenta en PDF** (`/estado-cuenta/{ruc}`): comprobantes del cliente con emisión, vencimiento, importe,
  saldo y estado (pagada, vencida hace N d, en trámite, cedida, aplicada), saldo pendiente, garantías retenidas y la
  cuenta y el CCI para depósito (parámetro).
- **Mien (globo):** giradas (confirmar el abono), compromisos vencidos, requisitos que faltan (al responsable), facturas
  por vencer en 5 días y garantías por reclamar de contratos culminados.

## Operaciones

- **Subir estado de cuenta (MV-244):** archivo (Excel o CSV), banco, cuenta, saldo final según el banco (opcional) y
  su fecha. Lee abonos y cargos.
- **Confirmar / Confirmar los N (MV-244):** según la pareja: cobra la factura (o baja su saldo si es parcial), marca
  la detracción, paga la factura por pagar o registra la salida de la planilla.
- **Cambiar / Elegir otro / Buscar factura / Es un pago (MV-244):** la factura por cobrar (y si es cobro o su
  detracción) o la factura por pagar; pasa a Coinciden para confirmarla.
- **Registrar como gasto (MV-244):** qué es (obligatorio, hasta 120), centro de costo (por defecto Administración) y
  rubro (por defecto «Gastos bancarios y comisiones»). Solo un cargo por conciliar.
- **Saldo a favor (MV-244):** cliente (sugerido por el RUC de la glosa). Solo un abono por conciliar.
- **Dar de baja (MV-243):** motivo (obligatorio, hasta 200). Solo una factura no anulada y sin cobros ni notas (si los
  tiene: «corrígela con una nota de crédito»). Queda «Anulada» en SUNAT y en cobranza, saldo cero, con el motivo; su
  origen vuelve a «Listo para facturar» (la valorización a «aprobada»; el hito, adicional o servicio a «listo»,
  restando lo facturado).
- **PDF y XML (MV-243):** el PDF es la representación impresa armada con los datos de la factura; «XML y CDR» descarga
  el XML armado con sus datos.
- **Subir XML (MV-242):** archivos XML (uno o varios, arrastrados o elegidos; PDF opcional). Por cada uno se lee
  número, cliente (RUC y razón social del adquiriente), emisión, moneda, base, IGV y total, y se consulta su estado en
  SUNAT. No se acepta un número ya registrado. De dónde sale: sugerido por regla; si el monto difiere, la persona
  elige «una parte» (solo hitos, adicionales, adelantos y servicios: queda el resto por facturar), «el completo con
  descuento» (motivo obligatorio) u «otro origen» (lo listo para facturar, o sin origen). «Confirmar N facturas»: cada
  una queda por cobrar (pasa a Cobranzas) con la detracción, la retención, el responsable y los requisitos de siempre;
  su origen queda facturado (la valorización «facturada», la venta de material «facturada», lo demás «facturado» o con
  lo facturado sumado si fue una parte).
- **Nota de crédito (portada, MV-242):** factura aceptada por cobrar + el mismo formulario de la ficha de la factura
  (tipo, motivo, XML opcional, número, monto sin IGV, emisión, detalle).
- **Registrar gestión (ficha del cliente, MV-236):** factura (si tiene varias), tipo (lista, un toque), motivo
  (lista, opcional, un toque lo quita), qué pasó (obligatorio), fecha: si es promesa «Prometió pagar el»
  (obligatoria; la promesa es por el saldo de la factura), si no «Próximo paso el» (se guarda como próximo paso). «+
  Otra» / «+ Otro motivo»: nombre (hasta 60); si ya existe uno igual (sin tildes ni mayúsculas) lo reactiva y lo
  elige; si no, lo crea con un código hecho del nombre y lo deja elegido.
- **Registrar gestión** (v10, MV-227): gestión (de la lista, solo las activas), fecha, **por qué no pagan**
  (opcional, de la lista), qué pasó y, si es compromiso, fecha y monto. El motivo se lee junto a la gestión: «No
  paga por: falta la conformidad».
| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Facturar valorización | valorización aprobada, emisión | aprobada y sin facturar | factura F001-NNNNNNNN por el neto + IGV 18 %, vence a 30 días, detracción 4 % si el contrato es público; la valorización queda «facturada» |
| (demo/servicio) Facturar contra el contrato | contrato, subtotal, emisión | — | igual, sin valorización |
| Cobrar | fecha, cuenta | por cobrar | ingreso al banco por el total menos la detracción, y la detracción al Banco de la Nación; cobrado |
| Registrar factura de proveedor | orden recibida, serie y número, RUC, emisión, días de crédito, subtotal | hay algo recibido | comprobante de compra; cruce «ok» si el subtotal es lo recibido a precio de la orden (±0.10), si no «diferencia»; por programar |
| Programar | (fecha: el viernes siguiente) | por programar | programado |
| Pagar | fecha, cuenta | por pagar y cruce sin diferencia | egreso del banco por el total; cada línea de la orden, pagado += hasta su ejecutado; pagado |
| Entregar fondo | proyecto, tipo (rendición o caja chica), responsable, monto, fecha | — | `REN-` o `CCH-AAAA-NNNN`; egreso de caja |
| Registrar gasto | fondo, fecha, gasto, comprobante, monto, partida, leído por IA | fondo abierto | por aprobar |
| Aprobar gasto | — | por aprobar | comprometido, ejecutado y pagado en su partida |
| Rendir fondo | fondo | sin gastos por aprobar | rendido; lo no gastado vuelve a caja |
| Conciliar | — | — | conciliado o pendiente |

## Datos

- **MV-244:** el estado de cuenta guarda su saldo final según el banco y la fecha de ese saldo; cada línea, la
  planilla que paga, su pareja y su porqué en texto, y cuándo se concilió. Demo: estado de cuenta del Banco Norte del
  16 y 17 de diciembre (el depósito de la F001-00000016, un abono de Agroexportadora, el pago programado a
  Importaciones Andinas, la planilla de noviembre, el cobro parcial de Supermercados La Canasta, ITF, comisión y la
  transferencia del Hotel Mirador por su factura rechazada) y dos detracciones en el Banco de la Nación; las líneas de
  noviembre siguen por conciliar.
- `comprobantes.estado_sunat` (aceptada, observada, rechazada, anulada; por defecto aceptada), `sunat_motivo` (lo que
  devolvió SUNAT), `origen_tipo` (valorizacion, hito, servicio, venta_directa, adicional, adelanto), `origen_detalle`
  («Valorización 1 · CONTR-2025-0003») y `facturable_id`. Una factura vieja sin origen se lee: con valorización,
  «Valorización N · contrato»; con contrato, «Entrega con conformidad · contrato» (hito); sin contrato, venta directa.
- Tabla `facturables`: lo facturable que no es una valorización ni una venta de material (tipo hito, adicional,
  adelanto o servicio), con cliente y RUC, contrato y proyecto, nombre («Hito 2»), desde cuándo y su frase («Acta de
  conformidad del 12 de diciembre»), programada para (servicio que aún no toca), total con IGV, lo ya facturado y
  estado (listo, programada, facturado).
- `cobranza_gestiones.proximo_fecha` (fecha, opcional): el próximo paso de una gestión que no es promesa. Las listas
  `tipos_gestion` y `motivos_no_pago` nacen con los nombres del lienzo («Nota» y «Reclamo por el trabajo» quedan
  inactivos).
- **Listas nuevas** (MV-227): `tipos_gestion` (Llamada, Correo, Visita, Nota, Compromiso de pago) y
  `motivos_no_pago` (6). «Compromiso de pago» y «Llamada» son del sistema: no se desactivan ni se borran. La gestión
  guarda el código de su tipo y, si lo tiene, el motivo.
- v6: `comprobantes.orden_pago` (orden en «Por programar»), `.cuenta_pago`, `.operacion`; `fondo_gastos.foto_ruta`;
  tabla `exportaciones_contador` (mes, libro, usuario, cuándo).
Tablas nuevas `comprobantes` (clase venta o compra, tipo, serie y número, RUC, razón social, emisión, vencimiento,
subtotal, IGV, total, detracción, proyecto, contrato, valorización, orden, origen, SUNAT, cruce, estado, pago
programado, saldo; único por clase, RUC y número), `movimientos_caja` (fecha, ingreso o egreso, cuenta, monto,
concepto, comprobante, fondo, proyecto, conciliado), `fondos` y `fondo_gastos` (origen de su imputación). Permisos
`erp.finanzas.ver`, `.facturar`, `.pagar`.

## Reglas y números

- **Listo para facturar (MV-242):** valorizaciones aprobadas (monto = neto + IGV 18 %, «Aprobada hace N días»), ventas
  de material por facturar (cantidad × precio + IGV, «Entregado el … · código») y `facturables` listos (total −
  facturado) o programados (van al final, sin botón). «N por facturar · S/ X ya ganados que todavía no se piden» suma
  solo lo listo.
- **Origen sugerido (MV-242):** entre lo listo del mismo RUC que el cliente del XML: el de monto igual (verde); si no
  hay, el primero, en ámbar con la diferencia (faltan o sobran). «Una parte» solo se ofrece si faltan y el origen es
  de `facturables`. Sin nada del mismo RUC: gris, «Sin origen sugerido».
- **Cuánto llega (MV-242):** contrato público en soles → detracción 4 % al Banco de la Nación; si no, cliente agente
  de retención → retiene 3 %; si no, llega todo.
- **Cifras (MV-242):** facturado del mes = facturas aceptadas emitidas en el mes (dólares × tipo de cambio de la
  emisión); notas de crédito del mes (y cuántas el mes anterior); detracción por llegar = detracción de las facturas
  por cobrar no rechazadas; con problemas = rechazadas + observadas. Cobranza de una fila: rechazada → «No se cobra»;
  anulada → «Anulada»; nota de crédito → «Aplicada»; cobrada → «Cobrada»; si no, «Por cobrar».
- **Barra de antigüedad de Cobranzas** (MV-240): el ancho de cada tramo es su número de clientes entre la suma de los
  números de los cuatro tramos (un cliente con deuda en dos tramos suma en los dos, como en el filtro). Un tramo sin
  clientes no se dibuja. Debajo: «<tramo> · N clientes» y el monto del tramo.
- **Siguiente paso (MV-233):** público con requisito que falta y sin girar → coral «Trabada: falta …»; promesa
  vencida sin cobro → coral «Promesa incumplida: dijo que pagaba el …»; girado → verde «Girado … el depósito llega
  en 1 a 3 días»; promesa vigente → turquesa «Prometió pagar el …»; en la entidad, ámbar si la fase pasa su
  tolerancia: sin conformidad 15 días desde la emisión, conformidad sin entregar 5 días, entregada sin devengar 20
  días, devengada sin girar 5 días; privado vencido → ámbar «Venció hace N días · última gestión …»; privado al día
  → gris «Todavía no vence». El cliente toma el paso de su factura más antigua. - **Etapa:** coral → Vencido o
  trabado; promesa vigente → Con promesa; público sin factura entregada → Por entregar la factura; público entregada
  → En trámite en la entidad; privado vencido → Vencido o trabado; privado al día → Por vencer. - **Entra esta
  semana:** lo girado por el Estado (saldo) más las promesas con fecha hasta el domingo (monto prometido). **Cobrado
  este mes:** abonos de facturas de venta desde el día 1 (cuenta facturas, no movimientos). **Tardan en pagar:** el
  promedio de siempre (emisión al primer cobro, 12 meses), y por separado el Estado (contrato público) y los
  privados. Lo que está en dólares cuenta en soles al tipo de cambio de la factura. - **Llegará a la cuenta:** por
  factura, lo que llega (total + notas − detracción − retención − penalidad − garantía) menos lo ya cobrado.
- **Del margen presupuestado al real en puntos (v9, MV-190):** cada causa (de `causas()`: partidas que se pasaron o
  ahorraron, gastos generales, penalidad, adendas, costo fuera de partidas) vale −monto ÷ venta presupuestada × 100
  puntos. Como el margen al cierre se mide sobre la venta vigente (o lo facturado), lo que no cuadra por el cambio de
  base se suma a la fila de la venta (o a una fila «Venta distinta de la presupuestada»): así presupuestado + causas =
  al cierre exacto, al décimo. Ejemplo PRY-2026-0001: 8.2 % − 72.1 (PC-01.01 Punto de red Cat 6A, −S/ 720,594) − 4.6
  − 0.2 (penalidad proyectada) + 0.4 (adendas) = −68.3 %. Costo al cierre = costo real + lo que falta gastar.

- **Flujo (v6):** lo vencido sin cobrar ni pagar cae en el mes actual; en los meses siguientes al actual se suman a
  los egresos los servicios recurrentes vigentes (los mensuales cada mes; los anuales en el mes en que empezaron) y el
  costo empresa de la última planilla calculada. El saldo acumulado parte de todos los movimientos anteriores al primer
  mes del gráfico. Es el mismo cálculo que usa el tablero (`FinanzasService::flujo`).
- **Saldo de una cuenta (v6):** ingresos menos egresos hasta hoy en esa cuenta.
- **Próximo pago de un servicio (v6):** el día de su inicio en el mes siguiente a su última orden (al año, si es anual);
  sin orden, este mes (o el de su inicio, si es futuro); ninguno si pasa el fin del contrato.
- **Mes exportado (v6):** cuando se bajaron sus tres libros; se anota quién y cuándo cada vez.
- **Fondo por rendir (v6):** abierto con gastos por aprobar; lo gastado no cuenta los observados.
- **Demo (v6):** F007-00012874 vence en 3 días; F002-00001190 de Importaciones Andinas cobra 20 cámaras y la guía
  recibió 18 (no cuadra); dos facturas pagadas este mes con su operación; la compra F001-00007731 de S/ 896,800.00 vence
  el 16/02/2027 y deja el saldo proyectado de febrero en − S/ 139,205.07; octubre exportado, noviembre pendiente.
- **Margen real** = facturado (sin IGV) − costo ejecutado (órdenes recibidas, horas cerradas, subcontratos y
  rendiciones aprobadas). **Caja neta** = ingresos − egresos del proyecto.
- Demo: P1 vendido = facturado 1,872,370.44 (con la penalidad), costo 1,978,015.94 → **margen real −105,645.50
  (−5.6 %)**; P4 +23,944.00 (26.2 %); P7 +41,034.80 (21.2 %); P6 facturado 1,916,824.75 de 2,738,321.08, margen
  94,040.33 (4.9 %), por cobrar 484,682.83; P8 factura sus 3 valorizaciones aprobadas y cobra 2.
- Plaza de Armas: la factura del cable F001-00004512 por 1,248.00 + IGV = 1,472.64, cruce ok, por programar; la
  rendición de Julio Chávez (800.00) con dos gastos aprobados y el almuerzo «leído por IA» por aprobar.
- 105 facturas de proveedor: 83 pagadas, 6 programadas para el 27/11/2026, el resto por programar. Movimientos hasta
  octubre de 2026 conciliados.
- **SIAF:** fases conformidad, factura entregada, devengado, girado y pagado, una fecha cada una, nunca futura; solo
  para facturas de contratos públicos. Al cobrar una factura pública sin «pagado», se marca con la fecha del cobro.
- **Llega a la cuenta corriente** = total + notas de crédito (negativas) − detracción − retención del IGV − penalidad −
  garantía retenida. El cobro registra ese neto en la cuenta y la detracción en la del Banco de la Nación.
- **Retención del IGV:** 3 % del total, solo si el cliente es agente de retención (`parties.es_agente_retencion`) y la
  factura no lleva detracción. Se calcula al emitir y al registrar descuentos.
- **Penalidad propuesta:** las penalidades del contrato menos lo ya descontado en sus otras facturas. Baja el margen real
  de «¿Cuánto se ganó?» (nuevo dato `penalidades`).
- **Garantía retenida:** 10 % del total; queda «retenida» hasta cobrarla; aviso cuando el contrato está culminado.
- **Compromisos:** vencido si su fecha pasó sin cobro; al cobrar, los pendientes quedan cumplidos (o incumplidos si la
  fecha ya había pasado). Recordatorio desde `cobranza.recordatorio_dias` (5) antes del vencimiento.
- **Cobrarás:** girada = fecha de giro + 3 días; si no, el compromiso; devengada = devengado + 15 días; si no, el
  vencimiento; lo ya pasado se corre a hoy + 7 días (devengada) o + 30.
- **Días promedio de cobro:** primer ingreso de caja menos emisión, de lo cobrado en 12 meses; meta `cobranza.meta_dias`
  (45). Antigüedad por días desde el vencimiento.
- **Conciliación (MV-244):** entran abonos y cargos (columna de monto con signo, o abono y cargo por separado). Abonos:
  coincide = monto igual a lo que llega y RUC (o dos palabras del nombre) en la glosa; para revisar = monto igual sin
  nombre, o nombre con monto menor (cobro parcial: «debe X, quedarían Y»); detracción = la glosa dice «DETRAC» y el
  monto es la detracción de una factura; sin pareja = nada de eso (si la glosa trae el RUC de un cliente se dice quién,
  y si ese cliente tiene una factura rechazada por SUNAT por ese monto, se dice cuál). Cargos: planilla = la glosa dice
  haberes, planilla, remuneración o sueldo y el monto es el neto de una planilla; pago a proveedor = mismo saldo de una
  factura por pagar en soles programada (o con el proveedor en la glosa); para revisar = mismo monto sin glosa, o el
  proveedor con monto menor; sin pareja = gasto (ITF o comisión bancaria si la glosa lo dice) con centro de costo
  Administración por defecto. Huella = fecha, monto, glosa y cuenta: lo ya cargado no se repite. Diferencia = suma de
  los movimientos por conciliar de la cuenta; según el sistema = según el banco − diferencia. Confirmar un cobro
  completo cobra la factura, uno menor baja su saldo; un pago deja pagada la factura por pagar; la planilla registra su
  salida por el neto; Registrar crea el gasto directo de la empresa (rubro y centro de costo, pagado desde esa cuenta;
  si pasa el saldo de la sede, el motivo es «cargo del banco: ya salió de la cuenta»); Saldo a favor registra el ingreso
  a nombre del cliente.
- **Notas:** la de crédito se guarda en negativo (baja lo facturado del proyecto) y baja el saldo de la factura (no más
  que el saldo); si lo deja en cero, la factura queda cobrada (o anulada si el motivo es anulación). La de débito es otro
  documento por cobrar a 30 días.
- **Factoring:** base = lo que llega a la cuenta; adelanto = base × %; costo = adelanto × tasa mensual × días / 30. Al
  ceder entra adelanto − costo; el costo se imputa (comprometido y ejecutado) a la partida de gastos generales del
  proyecto. Al pagar la entidad entra base − adelanto y la detracción; la factura queda cobrada.

## Supuestos sin confirmar

- **MV-244:** las cuentas son las tres del sistema (Banco Norte, Banco del Pacífico y Banco de la Nación de
  detracciones) en vez de los nombres del lienzo; «según el sistema» es el saldo del banco menos lo que falta
  conciliar (no hay saldo contable por cuenta todavía) y aparece solo si se dio el saldo al subir el estado de cuenta;
  los conciliados que siguen a la vista son los del último estado de cuenta; un cargo sin pareja ofrece además «Es un
  pago» para elegir su factura por pagar; el saldo a favor queda como un ingreso a nombre del cliente (todavía no se
  descuenta solo de su siguiente factura); «No es un cobro» de MV-110 ya no se ofrece: lo que no es un cobro se
  registra o queda como saldo a favor.
- **MV-243:** «XML y CDR» descarga un XML armado con los datos guardados (el XML original y la constancia CDR no se
  guardan todavía); el desplegable del SIAF (con el MEF y «Marcar fase») queda bajo la tira, y cada fase de la tira
  también se marca con un clic. «Ver la valorización» lleva a las valorizaciones del contrato.
- **MV-242:** «Emitida en» arranca en «últimos 3 meses» (con «este mes» la lista se ve casi vacía a mitad de mes); los
  nombres del lienzo se cambiaron por los del demo existente para que cuadren con Cobranzas (el hospital es el
  Hospital Regional de Valle Norte; la municipalidad, Los Laureles).
- **MV-242:** cada cifra filtra la lista (el mes, por cobrar, rechazadas u observadas) en vez de abrir un «De dónde
  sale»; «Corregir» del aviso abre la ficha de la factura (donde está «Corregir o vender», 26.4). Una factura
  rechazada queda anulada para la cobranza (saldo cero) y solo se ve en esta pantalla.
- **MV-242:** «Probar con dos XML de ejemplo» en la ventana arma dos XML con lo listo (uno exacto y uno de un hito con
  S/ 950.00 menos) para verlo sin el facturador. Si el monto de una valorización o una venta no coincide, solo se
  ofrecen «con descuento» y «otro origen».
- (25.9) La antigüedad de la barra se cuenta desde la emisión (así los cuatro tramos suman toda la deuda); «ya
  vencieron» sí usa el vencimiento. La tolerancia de cada fase antes del ámbar (15, 5, 20 y 5 días) la puse yo.
  «Paga en promedio» se mide desde la emisión, no desde la conformidad como decía el lienzo (no se guarda la fecha
  de conformidad de lo ya cobrado de forma pareja). Una cartera vía consorcio es un cliente aparte («vía el
  consorcio»). «Registrar gestión» en la tarjeta abre la ficha del cliente en el formulario, no una ventana. «Enviar
  estados de cuenta» lista el PDF de cada cliente: el envío por correo no está.
- **MV-227:** los seis motivos de no pago con que nace la lista los puso el agente: sin presupuesto o calendario de
  pagos, falta la conformidad, factura o expediente observado, cambio de autoridades, el cliente no tiene liquidez,
  reclamo por el trabajo. Todavía no hay un resumen de cartera por motivo.
- (v9, MV-190) Las lecciones del detalle salen de los casos parecidos a la oportunidad del proyecto (mismo cliente,
  tipo de negocio o entidad, sin las del propio proyecto); si no hay, de su presupuesto. «Ver» abre Lo aprendido
  buscando el título de la lección (no hay página propia de una lección). El margen al cierre negativo lleva su valor en
  rojo (la regla de 21.4), aunque su barra, como total, vaya en azul. El chip de estado dice «Cerrado» para los
  terminados.

- **MV-154:** cómo se proyectan los cobros sin factura y las órdenes sin factura: ver «Supuestos» de `op-techquk.md`.

- **MV-141:** `FinanzasService::resultado()` devuelve `cobrado` sin IGV (la parte cobrada del subtotal) y `cobrado_igv`
  con IGV.

- **¿Cuánto se ganó? (MV-140):** tipo de negocio = la línea de solución de la oportunidad del proyecto («Otro» si no
  tiene); entidad = el nivel de gobierno de la cuenta del cliente («Privado» si no tiene); año = el de inicio del
  proyecto. Las causas del panel: cada partida contra su presupuesto (en marcha, con lo que le falta por gastar),
  la penalidad, la venta vigente contra la presupuestada y el costo sin partida, para que sumen exacto la diferencia.

- (v6) Lo vencido por cobrar cuenta como ingreso del mes actual en la proyección (puede ser optimista).
- (v6) «Pagado · últimos 30 días» en la tercera columna; «Por rendir» = abierto con gastos por aprobar.
- (v6) El panel de la factura no muestra PDF: el sistema no guarda el PDF ni el XML de las compras (pendiente de
  decidir dónde se guardan).
- (v6) Para el contador muestra los seis meses anteriores al actual.
- La validación con SUNAT es real pero se activa con las credenciales de la empresa (`SUNAT_CLIENT_ID`,
  `SUNAT_CLIENT_SECRET`, `SUNAT_RUC`); sin ellas queda «Simulado». La lectura de notas por foto llama a la IA solo con
  `IA_CLAVE_ANTHROPIC`; sin ella, el gasto se escribe a mano.
- Detracción fija del 4 % para contratos públicos; sin retenciones del IGV ni percepciones.
- El tablero de pagos mueve tarjetas con botones (el v4 pide arrastrarlas).
- No hay notas de crédito ni conciliación contra un extracto importado. La liquidación compara monto final y facturado
  (sin recálculo de mayores gastos generales ni intereses). En consorcio «todo el contrato», no se separan los costos de
  los socios.
- La comisión de la carta fianza (OS) se paga sin factura ni movimiento de banco.
- (MV-110) Las fases del SIAF se marcan a mano: la consulta por expediente del MEF pide captcha (ver MV-110 y MV-112).
- (MV-112) No se comprobó si la consulta del MEF acepta los datos por el enlace: por eso se muestran para copiar. El año
  de la consulta es el de la emisión de la factura.
- (MV-110) La «conformidad» y la «factura entregada» se tratan como fases aunque en el SIAF son documentos del devengado.
- (MV-110) La garantía se retiene sobre el total con IGV de cada factura (10 %).
- (MV-110) El costo del factoring se carga a la partida de gastos generales del proyecto; los intereses se descuentan del
  adelanto el día de la cesión.
- (MV-110) El recordatorio «N días antes» es un aviso de Mien, no una tarea de la agenda.
- (MV-110) Las proyecciones de «Cobrarás» usan plazos fijos (3, 15, 7 y 30 días).
- (MV-110) La penalidad baja el margen por su monto completo (sin separar IGV).

## Atajos tomados

- **MV-244:** la pareja de cada línea y su porqué se guardan como texto; el saldo a favor es un movimiento de caja sin
  tabla propia; la planilla se reconoce por la suma de netos de sus líneas; el gasto del banco crea un comprobante de
  compra «BCO-<línea>» para pasar por el presupuesto de la empresa y quedar pagado.
- **MV-243:** la ficha arma sus cifras, líneas, escalera e historial en `FacturasEmitidasService::ficha` leyendo
  varias tablas por vista; el historial se reconstruye de las fechas (no hay bitácora propia de la factura); el
  siguiente paso reutiliza el cálculo de Cobranzas (`CarteraClientesService::deFactura`).
- **MV-242:** la sugerencia de origen y lo listo para facturar se recalculan leyendo las tablas en cada vista (sin
  índice ni caché); el XML se lee en memoria y lo leído vive en la página hasta confirmar (no hay borrador guardado);
  el estado SUNAT es una cadena, no un catálogo; el validador sin credenciales responde «aceptada» simulada.
- (25.9) La cartera por cliente se arma en memoria leyendo cada factura por cobrar (fases, requisitos y gestiones
  por factura): sin consultas agrupadas. Los privados de la demo usan la serie F002 insertada directo (sin
  contrato). «+ Otra» crea el elemento de la lista con el servicio de edición de catálogos sin bloqueo de versión ni
  permiso propio de listas (basta el de facturar). Faltaba registrar las listas de Cobranza en el mapa de modelos:
  por eso no se podían agregar desde Listas (corregido).
- **MV-227:** la gestión guarda el código del tipo como texto, sin llave a su lista; borrar un tipo usado no lo
  impide la base (se lee con su código).
- **MV-154:** la curva se dibuja en el navegador con SVG hecho a mano (sin librería de gráficos); la proyección se
  calcula al abrir la pantalla, contrato por contrato y orden por orden.

- (v6) Las cifras y filtros de las cajas se calculan en PHP sobre las tarjetas ya armadas (no en la base).
- (v6) La vista de «Por pagar» guarda el orden mandando la lista completa de la columna en cada arrastre.
- (v6) El gráfico se dibuja en el navegador con SVG propio, sin librería.
- Estados como texto, sin acciones registradas; consultas directas en las pantallas.
- El flujo de caja y los resultados se calculan al abrir la página.
- «Programar» siempre al viernes siguiente.
- (MV-110) Requisitos, gestiones, fases y líneas del banco con estados como texto; la conciliación vuelve a calcular lo
  que llega de cada factura abierta por cada abono.
- (MV-110) El Excel del banco se lee a mano (primera hoja, sin librería); los formatos de cada banco no se probaron con
  archivos reales: se reconocen por encabezados.
- (MV-110) La ruta del PDF y los archivos de requisitos usan el disco local sin revisar virus.

## Dónde está en el código

- **MV-244:** `ConciliacionService` (portada, proponerCargo, registrarGasto, saldoAFavor, confirmar con pagos y
  planilla), la página `Conciliacion` y su vista `conciliacion.blade.php`; demo en `Demo/ConciliacionSeeder`;
  migración `2026_12_17_600002_conciliacion_cargos_y_saldos`.
26.3: `Finanzas/Services/FacturasEmitidasService.php`, `FinanzasService::registrarVentaXml`, `LectorXmlFactura` (lee el adquiriente), página `FacturasEmitidas` y vista `facturas-emitidas.blade.php`, migración `2026_12_17_600001_facturas_emitidas_sunat_y_origen.php`, demo `FacturasEmitidasSeeder`.
v6: `Finanzas/Services/TesoreriaService.php`, páginas `PorPagar`, `CajaBancos`, `Fondos`, `ServiciosRecurrentes` y
`ExportarContador` (reescrita), `Filament/Concerns/AccionesFacturaProveedor.php`, vistas `tesoreria/*` (estilos, por-pagar,
panel-factura, caja-bancos, fondos, panel-fondo, servicios, contador), migración `2026_12_03_200001_finanzas_en_tarjetas.php`,
redirecciones y foto del gasto en `FinanzasServiceProvider`, datos en `Demo/FinanzasCasosSeeder.php`. Se borraron
`FacturasProveedor`, `TableroPagos`, `FlujoCaja`, `Rendiciones`, `ServiciosVigencia` y las vistas `tablero-pagos`, `flujo` y
`exportar`.

Cobranza (MV-110): `Finanzas/Services/{CobranzaService,ConciliacionService}.php`, páginas `FichaFactura` y `Conciliacion`,
vistas `ficha-factura`, `cobranzas`, `conciliacion`, `pdf/estado-cuenta`, ruta `estado-cuenta/{ruc}` en `routes/web.php`.

`app/Modules/Erp/Finanzas/` (provider, migración, `Services/FinanzasService.php`, `Filament/Pages/` con Comprobantes (la base común) y sus tres pantallas FacturasEmitidas, Cobranzas y
FacturasProveedor,
TableroPagos, FlujoCaja, Rendiciones y Resultados, `Resumen/TarjetaResultado.php`, vistas `tablero-pagos` y `flujo`);
datos en `DemoSeeder::compraDemo()` (facturas y pagos) y `tramo5()`.

## Cambios desde la versión anterior

- **v15** (2026-12-17): observaciones-26, punto 6: la conciliación bancaria, MV-244.
- **v14** (2026-12-17): observaciones-26, punto 4: la ficha de la factura, MV-243.
- **v13** (2026-12-17): observaciones-26, punto 3: Facturas emitidas con «Listo para facturar», estado en SUNAT y
  Subir XML, MV-242.
- **v12** (2026-12-17): observaciones-26, punto 5: la barra de antigüedad de Cobranzas mide clientes, MV-240.
- **v11** (2026-12-17, MV-231 a MV-236): Cobranzas por cliente (tarjetas, franja del dinero, Por etapa), la ficha
  del cliente y Registrar gestión con las dos listas y «+ Otra»; las listas toman los nombres del lienzo; la gestión
  guarda el próximo paso.
- **v10** (2026-12-16): listas de cobranza y motivo de no pago en la gestión (MV-227).
- **v9** (observaciones-21, punto 13, MV-190): tarjetas de «Margen por proyecto» en tres columnas y livianas; el panel
  pasa a ser el detalle con frase, tres cifras, la cascada en puntos de margen, lo aprendido y el pie fijo. Auditoría: en
  «Se fue en…» el monto ya no se corta con el nombre largo de la partida.
- **v6** (observaciones-13, punto 7, MV-125): Finanzas de seis cajas a cinco con el estilo de la app; tablero
  arrastrable; Caja y bancos con gráfico con zoom; fondos en tarjetas con panel; servicios recurrentes; Para el contador
  por mes con su estado; la proyección del flujo suma lo vencido, servicios y planilla.
- **v5** (décima tanda, MV-110): ficha de la factura por cobrar, Cobranzas con cifras y antigüedad, conciliación
  bancaria, estado de cuenta en PDF, notas de crédito y débito, factoring. Tablas nuevas `siaf_fases`,
  `requisitos_plantilla`, `factura_requisitos`, `cobranza_gestiones`, `extractos_bancarios`, `extracto_lineas`,
  `factorings`; columnas nuevas en `comprobantes` (`expediente_siaf`, `siaf_consultado_at`, `retencion`, `penalidad`,
  `penalidad_detalle`, `garantia_retenida`, `garantia_estado`, `garantia_cobrada`, `responsable_user_id`,
  `referencia_id`, `motivo_nota`, `cedida`) y `contratos.unidad_ejecutora` (MV-112). Demo en `CobranzaCasosSeeder` y `Demo/archivos/estado-cuenta-banco-norte.csv`.


- **v4** (ronda 1, MV-021): Comprobantes se parte en tres pantallas: Facturas emitidas y Cobranzas (nueva: lo que
  deben los clientes con su plazo) en Facturación y cobranza; Facturas de proveedor en Finanzas. El tablero de
  Tesorería lleva «Qué cobro» a Cobranzas.

v2 (2026-11-20): **Exportar para el contador** (`/exportar-contador`, caja «Para el contador»): por mes, en CSV para
Excel (punto y coma, UTF-8 con BOM), el registro de ventas, el de compras y caja y bancos, cada fila con las cuentas
de su plantilla de asiento (ventas 12121 / 40111 / 70321; compras 60xx-63xx / 40111 / 42121; caja 10411 / 1013). La
plantilla es fija en el código (atajo); el v4 la quiere configurable.

v3 (2026-11-20, MV-014):
- **Subir XML de factura** (`/comprobantes`): se lee número, emisión, RUC, razón social, moneda, base, IGV y total del
  XML UBL 2.1 de SUNAT y se registra contra la orden (cruce de tres vías). La **validación con SUNAT** usa la API de
  consulta integrada (token y `validarcomprobante`) con las credenciales del `.env`; sin ellas, «Simulado». La columna
  Cruce / SUNAT muestra el detalle.
- **Leer nota por foto** (`/rendiciones`): la IA lee fecha, comprobante, descripción y monto, y deja el gasto por
  aprobar marcado para revisar. Atajo: llama al cliente del modelo directo, sin el proceso registrado ni la cola.
- **Moneda extranjera:** el comprobante guarda moneda y tipo de cambio; una factura del extranjero no lleva IGV; el
  cruce compara su equivalente en soles; el pago sale al tipo de cambio del día del pago y guarda la **diferencia de
  cambio**. Demo (v4 F10): USD 6,000.00 a 3.740 = 22,440.00, pagada a 3.752 = 22,512.00 → diferencia **72.00**.
- **Servicios con vigencia** (`/servicios-vigencia`, caja propia): tipo (SCTR, póliza, alquiler, licencia,
  suscripción), proveedor, proyecto o empresa, monto por periodo, vigencia (rojo a 15 días, ámbar a 30, azul a 60) y
  «Orden del periodo» (OS aprobada y conforme, en los gastos generales del proyecto o en un centro de costo). Demo: 5
  servicios; el SCTR de P8 vence el 05/12/2026.
- **Liquidación del contrato** (botón «Liquidar»): monto final (vendido neto + reajustes) − facturado = saldo a favor
  de Techquk o de la entidad; no se liquida con una valorización en borrador; el contrato pasa a «Liquidado». Demo:
  CONTR-2024-0002 y CONTR-2025-0004 liquidados con saldo 0.00.
- **Consorcios** (botón «Consorcio»): nombre, participación de Techquk y modo (solo su participación, o todo el
  contrato). En «participación», lo vendido es su porcentaje. Demo: P9 en el Consorcio Salud Digital Norte al 40 %.
