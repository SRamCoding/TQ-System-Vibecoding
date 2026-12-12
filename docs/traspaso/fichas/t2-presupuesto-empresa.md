# Ficha · Presupuesto de la empresa por sede y mes (2.13)

- **Estado:** en curso (v3, observaciones-21; la v1 quedó aprobada, MV-009)
- **Versión:** v3 (catálogo de rubros con ícono, MV-186)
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

## Decisiones de Sebastián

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
  empresa». Debajo del subtítulo («Aprobado (base) el 05/01/2026») y los botones **Registrar gasto directo** y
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
- **Botones:** Registrar gasto directo (panel deslizante), Traspasar, Aprobar (solo en borrador).

- **Rubros (MV-186):** enlace **Rubros** junto a los botones de arriba (solo con el permiso de formular). Abre el panel
  lateral con los rubros por grupo (Local y sedes, Servicios, Personal administrativo, Movilidad, Oficina, Gestión,
  Comercial, Por defecto; los creados después, en «Creados por la empresa»): ícono en un cuadrito azul suave, nombre,
  descripción y «N usos»; a la derecha ↑ ↓, **Editar**, **Desactivar/Activar** y **Borrar** (solo sin usos). Arriba
  «36 rubros · 36 activos» y **Nuevo rubro**. Nuevo o Editar abre una ventana con Nombre, Descripción e Ícono (lista
  con el dibujo y su nombre); al salir del nombre, si la persona no eligió ícono, se sugiere y debajo dice «La IA
  sugiere …» o «Sugerido por el nombre: … Confírmalo o elige otro.».

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Crear / editar rubro (MV-186) | nombre (≤ 120), descripción (≤ 200), ícono (del set) | nombre no vacío y único sin importar tildes ni mayúsculas | rubro activo al final de la lista |
| Subir / bajar rubro | — | — | intercambia su orden con el vecino |
| Desactivar / activar rubro | — | «Otros gastos de la empresa» no se desactiva | deja de ofrecerse en las listas (los registros que lo tienen lo conservan) |
| Borrar rubro | — | sin líneas ni gastos, y no es el de por defecto | se borra |
| (servicio) Sugerir ícono | nombre | — | ícono de la IA si hay clave configurada; si no, por palabras clave; si nada calza, billetera |

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Registrar gasto directo | sede (o Empresa, obligatoria), rubro (lista), centro de costo, descripción, proveedor, fecha, comprometido (> 0), ejecutado, motivo del exceso | la sede tiene presupuesto aprobado en ese mes; si el comprometido pasa el saldo, exige motivo | gasto `GD-AAAA-NNNN` con su imputación al centro de costo (comprometido y ejecutado) y su sede |
| Traspasar | línea y mes de origen, línea y mes de destino, monto (> 0), motivo | el origen tiene ese saldo presupuestado | baja el origen, sube el destino y queda el traspaso registrado |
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

## Reglas y números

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

- **MV-186:** se sumó «Mermas y ajustes de inventario» (ícono caja) para el gasto que manda Almacén al cerrar un conteo
  con pérdida; los rubros se agrupan como en el pedido y los nuevos van a «Creados por la empresa». La sugerencia sin
  IA es por palabras del nombre (cada ícono tiene las suyas). Un rubro desactivado sigue en los registros que ya lo
  tienen. La sugerencia corre al salir del nombre y solo mientras la persona no haya elegido un ícono a mano.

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

- MV-186: la sugerencia por IA llama al cliente del modelo directo (como la lectura de notas de Fondos), sin el proceso
  registrado ni la cola del núcleo; los íconos que existen en Heroicons salen de ahí y los demás se dibujan a mano en
  la misma vista. El conteo de usos consulta las tablas directo.
- Los doce meses como columnas de la línea.
- Gasto directo por el gasto de demostración (MV-003), no por órdenes ni rendiciones.
- Estado como texto y sin acciones registradas; consultas directas a la base.
- El comparativo consulta una vez por sede y mes.

## Dónde está en el código

`app/Modules/Erp/Presupuestos/Services/PresupuestoEmpresaService.php`, `Filament/PresupuestoDeLaEmpresa.php`,
`Services/RubrosEmpresaService.php`, `resources/views/empresa/comparativo.blade.php` y `empresa/rubros.blade.php`,
el set de íconos `app/Modules/Nucleo/Iconos/` y `nucleo::iconos.rubro`, migración `2026_12_11_100001_rubros_de_la_empresa.php`, migración `2026_11_19_600001_crear_presupuesto_empresa.php` y los
cambios a `crear_gastos_demo`; datos en `DemoSeeder::empresaYSedes()` y `presupuestoEmpresa()`.
