# Ficha · Las partidas de control de un proyecto en tarjetas

- **Estado:** en curso
- **Versión:** v1
- **Tramo de la ruta:** Observaciones 21
- **Aprobada:** —
- **Fuentes del diseño:** observaciones-21, punto 10; la tarjeta y el panel de saldo de `t2-presupuesto-empresa` (MV-185);
  el árbol de partidas de control (plan 2.10 del repo original, v4 parte 6).

## Qué hace

En la ficha de un proyecto con su árbol aprobado, la pestaña «Partidas de control» muestra cada partida del primer
nivel como una tarjeta de saldo (como las líneas del presupuesto de la empresa): cuánto se usó de lo presupuestado y
cuánto queda o cuánto se pasó. Al presionarla, su panel explica qué pasó mes a mes, de dónde vino cada gasto y cómo van
sus hijas. El árbol sigue siendo propio de cada proyecto y se edita en la tabla de siempre.

## Decisiones de Sebastián

- **MV-187** (cruza módulos) · Las partidas de control del primer nivel en las mismas tarjetas del presupuesto de la
  empresa (MV-185), con un ícono según el tipo (materiales y equipos, mano de obra, subcontratos, gastos generales,
  otros) del set único (MV-186), «PC-02 · Cableado», el % usado y «Quedan / Se pasó por / de S/ …»; al presionar, el
  mismo panel con su mes a mes, sus imputaciones con su origen y sus hijas como lista. No comparten catálogo con los
  rubros de la empresa: solo el estilo y los íconos.

## Pantallas y navegación

- **Ficha del proyecto → pestaña Partidas de control** (`/proyectos/{id}?pestana=partidas-de-control::tab`): con el
  árbol aprobado y permiso de ver montos, entra en tarjetas: arriba «PARTIDAS DE CONTROL · V1 · 5 PARTIDAS · MES A MES
  DE 2026» y, a la derecha, el chip **Ver el árbol** (lleva a la tabla de siempre, con todas sus acciones; desde la
  tabla, **Ver en tarjetas** vuelve). Con el árbol en borrador, o sin ver montos, la tabla como antes.
- **Tarjeta** (tres columnas): ícono en su cuadrito del color de la franja, «PC-01 · RED DE DATOS» (código chico),
  debajo «2 partidas · <responsable>», línea fina, «307 % usado» (rojo si se pasó) y «Se pasó por S/ 651,473.63 · de
  S/ 315,250.00» o «Quedan S/ 54,061.50 · de S/ 214,200.00».
- **Panel «Detalle de la partida»** (lateral): ícono, «PC-01 · responsable: …», el nombre grande y la frase (roja o
  azul); Presupuestado («S/ 39,406.25 al mes en 8 meses»), Gastado («6 imputaciones») y Quedan / Se pasó por; **Mes a
  mes** del año en columnas con su nota; **Sus partidas** (las hijas: código, nombre, % usado, gastado de presupuestado
  y lo que queda o se pasó; solo si tiene); **Imputaciones** (cinco: descripción, chip de origen —Compra, Fondo, Tareo,
  Subcontrato, Gasto, Postventa, Factoring…—, día, documento enlazado y la partida hoja, monto) con «Ver las N», que abre
  el panel con todas.

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Ver en tarjetas / Ver el árbol | — | árbol aprobado y montos visibles | cambia la vista de la pestaña |
| Abrir el panel de una partida | — | — | (solo lectura) |

## Datos

Sin tablas nuevas. Lee el árbol (presupuestado de las hojas), las imputaciones a las partidas y las fechas del
proyecto.

## Reglas y números

- Presupuestado de una partida del primer nivel = suma de sus hojas activas (como el árbol). Gastado = comprometido de
  las imputaciones a ella o a sus descendientes. % usado y «Quedan / Se pasó por / Llegó al tope»: el cálculo único de
  la tarjeta de saldo (MV-185).
- Mes a mes: el año en curso (o el del fin del proyecto si ya terminó); el presupuesto de cada mes = presupuestado ÷
  meses del plazo (de inicio a fin previsto), solo en los meses del plazo; el gasto del mes por la fecha de cada
  imputación. Ej.: PRY-2026-0001 (junio 2026 a enero 2027, 8 meses), PC-01 con S/ 315,250.00 → S/ 39,406.25 al mes; julio
  gastó S/ 132,034.18 contra S/ 39,406.25 (el mayor). La nota cuenta solo los meses con presupuesto o gasto.
- Ícono por tipo: gastos generales → billetera; no presupuestados → paquete; «mano de obra / personal / instalación» →
  casco; «subcontrat…» → contrato; «material / equipo / suministro» → caja; si no, por las palabras del nombre y, si
  nada calza, paquete («otros»).

## Supuestos sin confirmar

- **MV-187:** las tarjetas reemplazan la tabla solo con el árbol aprobado (en borrador se edita la tabla); la tabla
  queda a un clic con «Ver el árbol». El presupuesto de la partida no tiene meses: se reparte parejo en el plazo del
  proyecto. Las tarjetas muestran el total del proyecto; el mes a mes, solo un año. Las hijas que se listan son las del
  segundo nivel.

## Atajos tomados

- MV-187: el texto de cada imputación (descripción y código del documento) se lee directo de las tablas de Compras,
  Fondos y gastos de demostración; las fechas del proyecto, directo de su tabla.

## Dónde está en el código

`app/Modules/Erp/Presupuestos/Services/TarjetasDePartidas.php`, `Filament/PartidasDeControlDeProyecto.php` (vista,
`partidaAction`, `imputacionesPartidaAction`), `resources/views/partidas-de-control.blade.php` y
`partidas-imputaciones.blade.php`; la tarjeta y el panel del núcleo (`nucleo::filament.saldo.*`,
`Nucleo/Cifras/SaldoEnTarjeta.php`).

## Cambios desde la versión anterior

v1: primera versión.
