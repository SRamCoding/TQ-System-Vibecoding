# Ficha · Presupuesto de la empresa por sede y mes (2.13)

- **Estado:** en curso (v3, observaciones-21; la v1 quedó aprobada, MV-009)
- **Versión:** v3 (catálogo de rubros con ícono, MV-186; el gasto entra por donde se mueve la plata, MV-183)
- **Tramo de la ruta:** T2
- **Aprobada:** 2026-11-19 · etiqueta `aprobado/t2-presupuesto-empresa-v1`
- **Fuentes del diseño:** `docs/planes/activos/2026-11-16-presupuesto-empresa.md` (objetivo, alcance y sus D1 a D6,
  decididas por Sebastián en el repo original el 2026-11-16).

## Qué hace

Además del presupuesto de cada proyecto, Techquk presupuesta lo que gasta fuera de los proyectos (oficina, servicios,
movilidad, seguros…) por sede y por mes, y ese presupuesto controla el gasto directo como el árbol controla el de un
proyecto: cada gasto directo lleva su sede (o «Empresa», para lo que es de todas), se compara con el saldo de la sede
en el mes, el exceso exige motivo y el comparativo avisa al 75, 90 y 100 % de consumo. El saldo se puede mover entre
sedes y meses con un traspaso con motivo. Los gastos generales de cada proyecto se quedan en su árbol.

## Cambios desde la versión anterior

- **v3 (observaciones-21):** los rubros dejan de ser texto: catálogo con nombre único, descripción, grupo, ícono, orden y
  activo (MV-186), administrado desde el enlace **Rubros** de la pantalla.
- **v3:** sin **Registrar gasto directo**: la pantalla solo muestra y compara. El gasto directo entra por Compras,
  Fondos, Campañas, Postventa, Almacén y la acción nueva **Registrar gasto** de Finanzas › Por pagar, y queda en la tabla
  definitiva de gastos de la empresa con su origen y su documento (MV-183). Ejecutado = lo pagado.
- **v3:** el subtítulo dice el estado claro: chip «Aprobado» (verde) o «Borrador» (gris) y una línea en palabras con
  la fecha escrita; sin presupuesto, «Aún no hay presupuesto para 2027» y el botón **Formular** (MV-184).
- **v3:** tarjetas centradas sin barra y un panel nuevo (frase de qué pasó, tres cifras, mes a mes en columnas,
  últimos gastos con su origen, traspasos), los dos del núcleo para que los use también la ficha del proyecto (MV-185).
- **v3:** «Traspasar» sale de los botones de arriba y vive en el pie del panel de cada línea (MV-189).

## Decisiones de Sebastián

- **MV-189** (ficha) · «Traspasar» sale de la botonera de arriba. En el panel de una línea que se pasó o va justa (95 % o
  más), **Traspasar a esta línea**: esta línea y el mes en curso como destino, y de dónde sacar (las líneas con más
  saldo libre ese mes, con cuánto tiene cada una; un clic la pone como origen). En una línea con saldo de sobra, **Mover
  saldo a otra línea**, con ella como origen. Por dentro, igual que antes.
- **MV-185** (cruza módulos) · Tarjetas sin barras y un detalle mejor: la tarjeta centrada (ícono del rubro en su
  cuadrito azul suave, rubro, sede, % usado grande —rojo si se pasó— con «usado», y «Quedan S/ …» en azul o «Se pasó
  por S/ …» en rojo o «Llegó al tope», «· de S/ …» en gris; sin borde de color). El panel con la frase, tres cifras, el
  mes a mes en columnas con su nota, los cinco últimos gastos con su origen y documento («Ver los N») y los traspasos;
  pie con «Ver gastos en la lista». Tarjeta y panel son del núcleo, reutilizables (21.10).
- **MV-184** (ficha) · El estado se dice claro: chip «Aprobado» verde · «Presupuesto 2026, aprobado el 5 de enero de
  2026»; chip «Borrador» gris · «Presupuesto 2026, todavía sin aprobar»; sin presupuesto, «Aún no hay presupuesto para
  2026» con **Formular** (antes «Preparar el presupuesto de …»). Sin «(base)».
- **MV-183** (cruza módulos) · El gasto directo entra solo por donde se mueve la plata; Presupuesto de la empresa solo
  muestra y compara (presupuestado, comprometido y ejecutado). El control del saldo de la sede en el mes (motivo del
  exceso) vive en el servicio del presupuesto de la empresa, al que llaman todos los caminos. «Registrar gasto» en
  Finanzas con su propio permiso. Ejecutado = lo pagado, nunca tipeado. `gastos_demo` deja de llevar gasto directo.
- **MV-186** (cruza módulos) · Los rubros del presupuesto de la empresa son un catálogo, cada uno con su ícono de un set
  único del sistema (40 dibujos en trazo); la IA sugiere el ícono por el nombre y la persona confirma; sin ícono, la
  billetera. Se administra en el panel **Rubros** (crear, renombrar, cambiar ícono, ordenar, desactivar; con líneas o
  gastos no se borra). Catálogo amplio de entrada, sembrado en todo ambiente; «Otros gastos de la empresa» es el de por
  defecto y lo que cae ahí está por clasificar. Los textos de antes pasan a su equivalente.

- **MV-152** (cruza módulos) · El presupuesto de la empresa del año siguiente es de lo que Gerencia fija cada año: desde
  el 15/11, pendiente en Mien «Aprueba el presupuesto de la empresa de 2027» (acción «Preparar presupuesto») para quien
  lo gestiona; sale cuando el de 2027 está aprobado. La pantalla toma el año de la dirección (`?anio=2027`), con el
  botón «Presupuesto 2027» / «Volver a 2026» y, si ese año no tiene presupuesto, **Preparar el presupuesto de 2027**:
  copia el de 2026 rubro por rubro y mes por mes con el ajuste que se diga (5 % por defecto), en borrador, para revisar
  y aprobar. En un año que no empezó, «lo esperado» es 0 %.

- **MV-143** (ficha) · El presupuesto de la empresa con cifras arriba, chips por sede y «Pasados», una tarjeta por rubro y
  sede con su % usado y su panel (meses, gastos directos y traspasos); la grilla de 12 meses queda como alternativa.
Del plan del repo original (no se vuelven a decidir; se construyen tal cual):

- **D2** · Se presupuesta por sede, no por centro de costo; el gasto directo lleva además su sede.
- **D3** · La sede es siempre obligatoria; lo de toda la empresa va a la línea «Empresa».
- **D4** · Un gasto directo en una sede y mes sin presupuesto no se carga a nada: primero hay que presupuestarlo.
- **D6** · Los gastos generales de un proyecto se quedan en su árbol; a la sede va solo lo que no es de ningún proyecto.
- **MV-009** (general) · Aprobada sin revisión, como todas hasta terminar el sistema; los cambios vienen al final.

## Pantallas y navegación

- **Vista de tarjetas (MV-143, la de siempre al entrar):** en la barra del proceso Techquk, «Presupuesto de la
  empresa». Subtítulo (MV-184): chip **Aprobado** y «Presupuesto 2026, aprobado el 5 de enero de 2026». Botones
  **Traspasar** (y **Aprobar** si está en borrador), cuatro cifras: **Presupuesto del año** «S/ 338.2 k · aprobado ·
  13 rubros»; **Gastado a la fecha** con barra fina y «94 % · lo esperado 94 %» (ámbar si va por encima de lo
  esperado; lo esperado = los meses que pasaron más la parte del mes que va); **el mes actual** «Diciembre S/ 7.5 k
  de S/ 24.4 k presupuestado» (ámbar desde el 95 %, coral si pasa el 100 %); **Rubros pasados** en coral (clic: los
  muestra). Chips: **Todas · 13**, una por ciudad de sede (**Chiclayo · 6**, **Lima · 3**) y **Empresa · 4** (las líneas
  de todas las sedes), y **Pasados · 2** en coral; a la derecha **Ver como grilla de 12 meses** (y desde la grilla, **Ver
  como tarjetas**). Una tarjeta por rubro y sede, en tres columnas: rubro, sede (y ciudad), una etiqueta con el % usado
  (coral si pasó el 100 %, ámbar desde el 95 %, gris si no), una barra y «S/ 30,896.00 de S/ 28,200.00». Clic: panel
  con el total y su %, **Mes a mes** (por mes una barra gris del presupuesto y una del gasto, coral si lo pasa, y
  «2,496 / 2,400»), **Gastos directos** (descripción, fecha, número, proveedor, monto y, si pasó el saldo, el motivo en
  coral) y **Traspasos** (salió hacia / entró desde, mes, motivo y monto, en coral o verde). La vista y el chip quedan en
  la URL.

- **Inicio:** caja «Presupuesto de la empresa» en el área ERP.
- **Presupuesto de la empresa** `/presupuesto-empresa`: subtítulo con el estado («Aprobado (base) el 05/01/2026 · los
  cambios van por traspasos»). Tabla «Presupuesto 2026 por sede y rubro (S/)»: sede (rubro debajo), Ene a Dic y Año.
  Debajo, la sección plegable **«Comparativo por sede y mes»**: sede, mes, presupuestado, comprometido, ejecutado,
  variación (en rojo si es negativa) y consumo con su color (75 % ámbar claro, 90 % ámbar, 100 % rojo; «sin
  presupuesto» en rojo).
- **Botones:** Rubros (enlace), Formular (sin presupuesto), Aprobar (solo en borrador); Traspasar vive en el panel (MV-189). Sin «Registrar gasto directo» (MV-183).

- **Rubros (MV-186):** enlace **Rubros** junto a los botones de arriba (solo con el permiso de formular). Abre el panel
  lateral con los rubros por grupo (Local y sedes, Servicios, Personal administrativo, Movilidad, Oficina, Gestión,
  Comercial, Por defecto; los creados después, en «Creados por la empresa»): ícono en un cuadrito azul suave, nombre,
  descripción y «N usos»; a la derecha ↑ ↓, **Editar**, **Desactivar/Activar** y **Borrar** (solo sin usos). Arriba
  «36 rubros · 36 activos» y **Nuevo rubro**. Nuevo o Editar abre una ventana con Nombre, Descripción e Ícono (lista
  con el dibujo y su nombre); al salir del nombre, si la persona no eligió ícono, se sugiere y debajo dice «La IA
  sugiere …» o «Sugerido por el nombre: … Confírmalo o elige otro.».

- **Tarjetas y panel (MV-185):** cada línea es una tarjeta centrada: ícono del rubro en un cuadrito azul suave, el
  rubro en semibold, la sede (y ciudad) chica en gris, una línea fina, el % usado grande («92 % usado», rojo si pasa
  del 100 %) y «Quedan S/ 6,500.00 · de S/ 78,000.00» (azul la primera parte) o «Se pasó por S/ 2,696.00 · de S/
  28,200.00» (rojo) o «Llegó al tope». Clic: panel lateral «Detalle del rubro»: ícono, sede chica, rubro grande y la
  frase (roja si se pasó: «Se pasó por S/ 2,696.00 (110 %). Desde marzo va por encima de lo previsto y no volvió a
  bajar», o «Se pasó en diciembre.» si fue en el último mes; azul si no: «Va en 92 % con el año casi cerrado: quedan S/
  6,500.00»); tres recuadros: Presupuestado («S/ 2,350.00 al mes» si es parejo, si no «en N meses»), Gastado («12
  gastos») y Quedan / Se pasó por (con el % usado; fondo rojo suave si se pasó); **Mes a mes** en doce columnas con
  leyenda (presupuesto en contorno, gasto relleno azul, rojo con su monto chico encima «2.5k» si pasó su mes, el mes en
  curso más suave) y la nota «3 de 11 meses gastaron más que su mes. El mayor fue julio: S/ 2,592.00 contra S/
  2,400.00. Diciembre va en S/ 5,000.00 y el mes sigue.»; **Últimos gastos** (cinco: descripción, chip de origen —Compra,
  Fondo, Campaña, Postventa, Finanzas, Almacén—, «02/12 · caja chica CCH-2026-0002» con el documento como enlace, y el
  monto) con «Ver los 12» arriba a la derecha; **Traspasos** (entró desde / salió hacia, mes, fecha, motivo, monto) o
  «Sin traspasos este año. Si otra línea tiene saldo, puedes moverlo aquí con «Traspasar».». Pie: **Ver gastos en la
  lista** y Cerrar. «Ver los N» y «Ver gastos en la lista» abren el panel «Gastos de <rubro> · <sede> · <año>» con todos
  (número, documento, proveedor, lo pagado si falta, el motivo del exceso).

- **De dónde sale (MV-183):** «Gastado a la fecha» y la cifra del mes listan los gastos que las forman (fecha,
  descripción, rubro y ciudad, origen, comprometido y pagado; en rojo los que pasaron el saldo), cada uno con «Ver
  documento» (su orden, fondo, comprobante…) o «Ver rubro» si no tiene documento; la cuenta separa Comprometido y
  Ejecutado (pagado) y avisa cuántos gastos quedan fuera por no tener línea en el presupuesto. «Presupuesto del año»
  sigue por rubro (cada uno abre su panel, que lista sus gastos) y «Rubros pasados», por rubro.
- **Por clasificar (MV-186):** cada gasto en «Otros gastos de la empresa» aparece en **A vigilar** de Mien («Por
  clasificar · <descripción>», «Finanzas · 10/12/2026 · S/ 360.00 en «Otros gastos de la empresa»: pásalo a su rubro.»,
  etiqueta ámbar «por clasificar»); su enlace abre Presupuesto de la empresa con la ventana **Pasar a su rubro**
  (`?clasificar=<id>`): el gasto descrito y el rubro sugerido por sus palabras, para confirmar o cambiar.

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Pasar a su rubro (MV-186) | rubro (activo; viene el sugerido) | permiso de formular; el gasto sigue en «Otros» | el gasto cambia de rubro y sale de «A vigilar» |
| Traspasar a esta línea (pie del panel, línea al 95 % o más; MV-189) | mes de destino (el actual por omisión), sacar de (las 6 líneas con más saldo libre ese mes: presupuestado − gastado del mes, con su monto), monto (por omisión, lo que se pasó), motivo | permiso de formular, año abierto, presupuesto aprobado; el origen tiene ese monto presupuestado en el mes; motivo | baja el origen y sube esta línea en el mismo mes; queda en los traspasos de las dos |
| Mover saldo a otra línea (pie del panel, línea bajo el 95 %; MV-189) | mes de origen (con «Libre ese mes en esta línea: S/ …»), hacia, mes de destino, monto, motivo | lo mismo | lo mismo, con esta línea como origen |
| Registrar gasto (Finanzas › Por pagar, MV-183; permiso `erp.finanzas.registrar-gasto`) | comprobante (PDF o foto; la IA lo lee si está configurada y llena fecha, serie, descripción y monto), sede (o Empresa), rubro, centro de costo, proveedor, tipo (factura, boleta, recibo por honorarios), serie y número, RUC (opcional), fecha, monto (> 0), días para pagar, descripción, motivo del exceso | sede con presupuesto aprobado ese mes (D4); si pasa el saldo de la sede en el mes, motivo | comprobante por pagar en Tesorería (sin IGV aparte) y gasto `GE-AAAA-NNNN` de origen Finanzas, comprometido, con su imputación al centro de costo; al pagarse en Tesorería, ejecutado y pagado |
| (Compras) Aprobar orden con líneas a centro de costo sin producto | — | si lo directo pasa el saldo de la Empresa en el mes, es un exceso más de la orden y exige el motivo de la aprobación | un gasto por centro de costo y rubro (el rubro, por las palabras de la línea), comprometido; ejecutado cuando se paga la factura (o el pago rápido de Compras) |
| (Fondos) Entregar fondo «La empresa (caja chica de la oficina)» | sede, tipo, a quién, monto, fecha | — | fondo sin proyecto, de su sede |
| (Fondos) Registrar / leer gasto de un fondo de la empresa | rubro y centro de costo en vez de partida | — | gasto por aprobar |
| (Fondos) Aprobar gasto de un fondo de la empresa | motivo del exceso (si pasa el saldo) | rubro y centro presentes; motivo si excede | gasto de origen Fondo, comprometido y ejecutado (ya salió del fondo), imputado al centro |
| (Campañas) Registrar gasto | como antes | D4 y motivo | gasto de origen Campaña con su imputación |
| (Postventa) Cerrar visita fuera de garantía | como antes | — | gasto de origen Postventa a Operaciones, rubro Movilidad y viáticos, ejecutado |
| (Almacén) Cerrar conteo con pérdida | como antes | — | gasto de origen Almacén, rubro Mermas y ajustes de inventario |
| Crear / editar rubro (MV-186) | nombre (≤ 120), descripción (≤ 200), ícono (del set) | nombre no vacío y único sin importar tildes ni mayúsculas | rubro activo al final de la lista |
| Subir / bajar rubro | — | — | intercambia su orden con el vecino |
| Desactivar / activar rubro | — | «Otros gastos de la empresa» no se desactiva | deja de ofrecerse en las listas (los registros que lo tienen lo conservan) |
| Borrar rubro | — | sin líneas ni gastos, y no es el de por defecto | se borra |
| (servicio) Sugerir ícono | nombre | — | ícono de la IA si hay clave configurada; si no, por palabras clave; si nada calza, billetera |

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Aprobar | — | borrador | aprobado: es la base; ya no se edita |
| (servicio) Crear el año / copiar el anterior con % de ajuste / guardar una línea | año; presupuesto de origen y %; sede, rubro, 12 montos (≥ 0), nota | borrador | — (sin pantalla en el MVP) |

## Datos

Tablas nuevas `presupuestos_empresa` (año único, estado borrador o aprobado, aprobado el), `presupuesto_empresa_lineas`
(presupuesto, sede o nula = Empresa, rubro, nota, `m01` a `m12`; única por presupuesto, sede y rubro) y
`presupuesto_empresa_traspasos`. `gastos_demo` suma sede, rubro, centro de costo, es gasto directo y motivo del exceso
(y su proyecto y partida pasan a opcionales). La ficha de Techquk queda en el parámetro `empresa.ficha`, con tres sedes.
Permisos `erp.presupuesto-empresa.ver` y `erp.presupuesto-empresa.gestionar`.

Desde MV-186: tabla `rubros_empresa` (nombre único, grupo, descripción, ícono —clave del set—, orden, activo, por
defecto). `presupuesto_empresa_lineas.rubro` y `gastos_demo.rubro` (texto) pasan a `rubro_id` con llave foránea e
índice; la línea es única por presupuesto, sede y rubro. El set de íconos es del núcleo (40 claves: edificio,
herramienta, escoba, escudo con candado, documento con sello, rayo, antena, nube, código, personas, persona, birrete,
medalla, casco, corazón, maleta, surtidor, auto con herramienta, señal, camión, lápiz, gota, laptop, silla, impresora,
paquete, caja, maletín, sello, documento, contrato, escudo, banco, porcentaje, megáfono, pantalla con flecha, taza,
carpeta, teléfono, billetera).

Desde MV-183: tabla `gastos_empresa` (número `GE-AAAA-NNNN`, origen —compra, fondo, campaña, postventa, finanzas,
almacén—, tipo, id, código y dirección del documento que lo originó, sede o nula = Empresa, rubro, centro de costo,
descripción, proveedor, fecha, comprometido, ejecutado ≤ comprometido, motivo del exceso, comprobante y si lo leyó la
IA). Lo de `gastos_demo` que era gasto directo pasó aquí con su imputación (campañas como Campaña, el ajuste de
inventario como Almacén y lo escrito a mano como Finanzas sin documento) y `gastos_demo` pierde sede, rubro, centro,
«es gasto directo» y motivo. `campania_gastos` apunta a la tabla nueva. `fondos` admite proyecto nulo con `sede_id`;
`fondo_gastos` admite partida nula con rubro y centro de costo. Permiso nuevo `erp.finanzas.registrar-gasto`.

## Reglas y números

- MV-185: % usado = gastado (comprometido) ÷ presupuestado × 100. «Desde <mes>»: el primer mes desde el que el gasto
  acumulado supera al presupuesto acumulado sin volver a bajar hasta el mes actual. Momento del año: hasta marzo
  «empezando el año», hasta junio «a mitad de año», hasta octubre «con el año avanzado», noviembre y diciembre «con el
  año casi cerrado», año pasado «con el año cerrado». La nota cuenta los meses cerrados (sin el mes en curso).
- MV-183: saldo de una sede en un mes = presupuestado (aprobado) − comprometido de sus gastos directos (todos los
  orígenes). Sin presupuesto aprobado ese año no hay control; con presupuesto, si el gasto pasa el saldo exige motivo.
  Finanzas y Campañas además exigen presupuesto en ese mes (D4). Postventa, Almacén y Fondos (sin pantalla de motivo
  propia en su cierre) dejan su motivo por omisión. Ejecutado = lo pagado: Tesorería al pagar el comprobante (sin orden:
  todo; con orden: el subtotal en soles), el pago rápido de Compras, el fondo al aprobarse el gasto y Postventa,
  Campañas y Almacén en el acto.
- Catálogo inicial (MV-186), 36 rubros en 8 grupos con su ícono: los 35 del pedido más «Mermas y ajustes de
  inventario» (caja). Equivalencias de los textos de antes: «Alquiler y mantenimiento de local» → Alquiler de local;
  «Servicios (luz, agua, internet, telefonía)» → Luz y agua (entero: no se sabe la parte de internet); «Seguros» →
  Seguros generales; «Ajustes de inventario» → Mermas y ajustes de inventario; lo que no calza → Otros gastos de la
  empresa. En la demo nueva, la luz y el internet ya van separados (sede principal 1,150.00 y 700.00 al mes; Lima 600.00
  y 380.00; La Pampa 540.00 de luz).

- Saldo de una sede en un mes = presupuestado (del presupuesto aprobado) − comprometido de sus gastos directos.
- Consumo = comprometido ÷ presupuestado × 100, a un decimal; alerta al pasar 75, 90 y 100 %.
- Demo 2026: sede principal 11,400.00 al mes; Oficina Lima 7,380.00; Almacén La Pampa 3,740.00; Empresa con seguros
  (18,600.00 en marzo), software (2,350.00 al mes), capacitación (6,000.00 en mayo y octubre) y la feria (8,500.00 en
  setiembre). 114 gastos directos de enero a noviembre (noviembre comprometido sin ejecutar).
- Oficina Lima, octubre: presupuestado 7,380.00, comprometido 8,720.40 (la movilidad ×1.85 por el viaje al GORE, con
  motivo) → variación −1,340.40, consumo 118.1 %, en rojo.
- Traspaso del 12/11/2026: 600.00 de la movilidad de diciembre de la sede principal a la de noviembre de la Oficina
  Lima → Lima en noviembre: 7,980.00.

## Supuestos sin confirmar

- **MV-189:** el traspaso desde el panel solo se ofrece con el presupuesto aprobado; al traspasar a una línea, el origen
  sale del mismo mes que se elige como destino; las sugerencias son las seis con más saldo libre.

- **MV-185:** la «lista filtrada» de «Ver los N» es un panel con todos los gastos de la línea (no hay pantalla de lista de
  gastos de la empresa). El título del panel dice «Detalle del rubro» (el nombre va grande adentro). «Al mes» solo si
  los doce meses tienen monto y a lo más tres montos distintos.

- **MV-184:** el presupuesto todavía no se reformula (no hay versiones además de la base); cuando exista, la línea dirá
  «reformulado el …; el original se aprobó el …». Es el único subtítulo de estado con fecha en las cajas de Techquk.

- **MV-183:** una orden de Compras no dice su sede: su gasto va a «Empresa». Las líneas con producto del catálogo que
  van a centro de costo entran al almacén (stock, no gasto) y no cuentan. El rubro de una línea de compra sale de sus
  palabras (si no calza, «Otros gastos de la empresa»). La visita de Postventa fuera de garantía va a Movilidad y
  viáticos. «Registrar gasto» vive en Por pagar y su monto es el total del comprobante (sin separar IGV). Lo migrado de
  la demo quedó como origen Finanzas sin documento. Demo nueva: alquiler, luz, internet, seguros, movilidad y
  capacitación registrados en Finanzas (marcados pagados sin mover el banco, como antes); útiles por la caja chica de la
  sede principal; licencias por órdenes de Compras; y en diciembre (`GastosEmpresaCasosSeeder`) la caja chica de la
  Oficina Lima, una orden de licencias, un internet por pagar y la visita del TK-0002.

- **MV-186:** se sumó «Mermas y ajustes de inventario» (ícono caja) para el gasto que manda Almacén al cerrar un conteo
  con pérdida; los rubros se agrupan como en el pedido y los nuevos van a «Creados por la empresa». La sugerencia sin
  IA es por palabras del nombre (cada ícono tiene las suyas). Un rubro desactivado sigue en los registros que ya lo
  tienen. La sugerencia corre al salir del nombre y solo mientras la persona no haya elegido un ícono a mano. «Por
  clasificar» se ve solo para quien tiene el permiso de formular, uno por gasto, de cualquier año.

- **MV-152:** el presupuesto del año siguiente se prepara copiando el anterior con un % de ajuste igual para todo (no
  hay edición línea por línea del borrador en esta pantalla todavía).

- **MV-143:** «gastado» es lo comprometido de los gastos directos (lo mismo que controla el saldo de la sede). Los
  chips agrupan por la ciudad de la sede (dos sedes de Chiclayo van juntas). Demo (`TechqukCasosSeeder`): gastos de
  diciembre que dejan Movilidad y viáticos de Chiclayo en 110 %, Publicidad y ferias en 112 % y Útiles de Chiclayo en
  96 %.

- Las sedes son las de la ficha de Techquk en Personas y empresas; los rubros, una lista fija.
- El control compara el comprometido (no el ejecutado) con el saldo.
- El exceso pide motivo pero no pasa por la aprobación del núcleo (el plan lo pide).
- Las alertas se ven en el comparativo; no se envían avisos.
- Sin pantalla para formular: crear el año, copiarlo del anterior con un porcentaje y editar líneas existen en el
  servicio. Sin versiones de revisión (solo la base) ni importación desde Excel.
- El selector de imputación no muestra todavía el saldo de la sede.

## Atajos tomados

- MV-183: el documento de origen se guarda como tipo, id, código y dirección en el gasto (no hay relación polimórfica);
  los pagos de la demo se marcan pagados directo en la base. Compras, Finanzas, Postventa y Almacén llaman al servicio
  del presupuesto de la empresa dentro de sus transacciones. Campañas sigue leyendo la tabla de gastos con consultas
  directas.
- MV-186: la sugerencia por IA llama al cliente del modelo directo (como la lectura de notas de Fondos), sin el proceso
  registrado ni la cola del núcleo; los íconos que existen en Heroicons salen de ahí y los demás se dibujan a mano en
  la misma vista. El conteo de usos consulta las tablas directo.
- Los doce meses como columnas de la línea.
- Estado como texto y sin acciones registradas; consultas directas a la base.
- El comparativo consulta una vez por sede y mes.

## Dónde está en el código

`app/Modules/Erp/Presupuestos/Services/PresupuestoEmpresaService.php`, `Filament/PresupuestoDeLaEmpresa.php`,
`Services/RubrosEmpresaService.php`, `resources/views/empresa/comparativo.blade.php`, `empresa/rubros.blade.php`, `empresa/gastos.blade.php`, la tarjeta y el
panel de saldo del núcleo (`nucleo::filament.saldo.*`, `Nucleo/Cifras/SaldoEnTarjeta.php`),
el set de íconos `app/Modules/Nucleo/Iconos/` y `nucleo::iconos.rubro`, migración `2026_12_11_100001_rubros_de_la_empresa.php`, migración `2026_11_19_600001_crear_presupuesto_empresa.php` y los
cambios a `crear_gastos_demo`; datos en `DemoSeeder::empresaYSedes()` y `presupuestoEmpresa()`.
