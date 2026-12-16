# Ficha · Techquk, el proceso de Gerencia

- **Estado:** en curso
- **Versión:** v4 (2026-12-15, observaciones-23, punto 1; v3 del 2026-12-11, observaciones-21; v2: 2026-12-10, observaciones-18; v1: 2026-12-03, observaciones-16, puntos 2 y 3)
- **Tramo de la ruta:** ronda de cambios (observaciones-16)
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-16.md` (punto 2), validado por Sebastián con una maqueta.
  Cada caja tiene además su ficha: «Margen por proyecto» (lo que era «¿Cuánto se ganó?», MV-162) en `t5-finanzas.md`, «Presupuesto de la empresa» en
  `t2-presupuesto-empresa.md`, «Lo aprendido» en `t9-cierre.md`, «Reglas del negocio» en `r1-inicio-procesos.md`.

## Qué hace

Techquk es el lugar de Gerencia para ver la empresa entera y decidir (Mien es «lo mío de hoy»; Techquk es «la
empresa»). Su portada, «Así va Techquk», muestra en una pantalla cómo va el año, la caja de los próximos meses y lo que
viene; sus cinco cajas responden cuánto se ganó y por qué, las metas del año, el presupuesto de la empresa, lo aprendido
y las reglas del negocio.

## Decisiones de Sebastián

- **MV-188** (cruza módulos) · Así va Techquk suma la cifra «Cobertura de la empresa»: los gastos generales presupuestados (y ejecutados) de los proyectos del año contra lo gastado en el presupuesto de la empresa, en %; verde si cubre el 100 % o más, rojo si no; su «De dónde sale» lista los proyectos con lo que aporta cada uno y los rubros de la empresa; entra también en «Año contra año».
- **MV-180** (ficha) · «Año contra año» en Así va Techquk, antes de «Margen por proyecto»: por año con datos, uno al lado del otro, vendido, facturado, cobrado, margen al cierre y el cumplimiento de las metas de ventas y de margen; el año en curso «a la fecha»; arriba, barras de vendido y cobrado con el margen como línea, en los tonos de la franja; cada número abre su «De dónde sale»; más de cinco años, los últimos cinco y «Ver todos».
- **MV-181** (cruza módulos) · En las cinco cajas de Techquk, lo que falta para la meta (barra de avance y su línea, «faltan N puntos», el monto de una meta que aún no llega) y lo proyectado («al cierre») van en el azul de la franja, no en ámbar ni gris; los números neutros en el color del texto; rojo solo lo negativo, verde la meta cumplida. Fuera de Techquk, igual que antes. Reemplaza aquí el ámbar de MV-158 y el gris del proyectado de MV-176.
- **MV-176** (cruza módulos) · Las tarjetas que pueden dar negativo (margen hoy → al cierre) van sin barra: hoy grande con su color, una flecha de tendencia dibujada y el proyectado chico y gris; la nota de abajo gris con «de dónde sale» como enlace; una sola pieza. Reemplaza en las tarjetas la barra de MV-157 y MV-170.
- **MV-170** (cruza módulos) · La barra del margen que parte del centro (MV-157) en toda tarjeta o meta de margen, sin excepción, con una sola pieza: ahora también en Metas del año (la general y las de tipo de negocio o sede) y en las barras por grupo de «Margen por proyecto».
- **MV-162** (cruza módulos) · «¿Cuánto se ganó?» se fusiona con «Así va Techquk»: sale de las cajas y del mapa; la portada queda con las cuatro cifras del año, la caja de los próximos meses, lo que viene y la sección nueva «Margen por proyecto» (chips de vista y filtro, tarjetas, su panel con «Anotar lo aprendido»), que abre con una línea corta «Costo real S/ X · N proyectos van a perder»; tocar el margen baja a la sección; `/resultados` y los enlaces de antes llevan ahí. Reemplaza en lo que toca MV-140 y la caja de MV-138.
- **MV-161** (cruza módulos) · En todas las cajas de Techquk, las barras sin juicio (antes grises) van en el azul noche de Estratégicos (el acento de la franja, MV-160); solo la barra: números y porcentajes quedan en su color; las barras con juicio siguen verde, ámbar o rojo (MV-158).
- **MV-157** (cruza módulos) · La barra de «Margen hoy → al cierre» parte del centro (0 %): negativo hacia la izquierda en rojo, positivo hacia la derecha en verde, la meta como marca fina; escala simétrica (cada extremo, el mayor entre el doble de la meta y el margen). En Mien, Así va Techquk y Resultados.
- **MV-138** (cruza módulos) · Techquk con portada propia «Así va Techquk · <año>»: las cinco cajas arriba, cuatro
  cifras del año con barra fina y nota, la caja de los próximos 6 meses contra el colchón y «Lo que viene». El
  lenguaje visual de Gerencia: cifras arriba, chips, tarjetas, panel al clic, colores que dicen bien o mal.
- **MV-150** (ficha) · La caja de los próximos 6 meses como una cuenta por mes (entra, sale, queda), con la frase del
  mes corto y una línea de apoyo contra el colchón; clic en un mes, qué entra y qué sale.
- **MV-149** (ficha y Mien) · La nota debajo de cada cifra es una sola idea corta: Vendido «57 % de la meta», Facturado
  «77 % de lo vendido», Cobrado «Falta cobrar S/ 1.14 M», Margen «meta 15.0 %»; la meta en soles, lo esperado a la
  fecha y lo de más de 60 días quedan en la nube.
- **MV-147** y **MV-148** (plataforma) · «Lo que viene» lleva a lo que nombra, filtrado, en otra pestaña.
- **MV-141** (cruza módulos) · Tres cálculos que engañaban: Vendido del año = contratos firmados (o con buena pro) en el
  año, sin IGV; facturado y cobrado en la misma base, sin IGV; el margen en dos tiempos («hoy → al cierre»), en la
  portada, en «¿Cuánto se ganó?» y en Mien.
- **MV-145** (ficha `r1-inicio-procesos.md`) · Reglas del negocio en frases, con «Cambiar» que muestra qué cambia.
- **MV-144** (ficha `t9-cierre.md`) · Lo aprendido como lecciones que aparecen al cotizar algo parecido.
- **MV-143** (ficha `t2-presupuesto-empresa.md`) · Presupuesto de la empresa en tarjetas por rubro y sede.
- **MV-142** (ficha) · «Metas del año», caja nueva: Gerencia fija por año ventas, margen al cierre y días de cobro
  (y si quiere por tipo de negocio o sede), con su avance contra lo esperado a la fecha e historial de cambios.
- **MV-140** (ficha `t5-finanzas.md`) · «¿Cuánto se ganó?» con cifras del año, chips de vista y filtro, tarjetas con
  su margen y su causa, y el panel «Del margen presupuestado al real».
- **MV-154** (ficha y Finanzas) · La caja como una curva: real, esperado (foto del 1 de cada mes) y proyectado desde
  hoy, con el mes actual al centro y la línea de tiempo continua; lo proyectado incluye las valorizaciones que faltan
  cobrar y las órdenes sin factura. Reemplaza MV-150.
- **MV-153** (plataforma) · La nube del margen con dos boletas (hoy y al terminar) y el porqué; ver `op-plataforma.md`.
- **MV-152** (ficha, Mien y Presupuesto de la empresa) · Fin de año: desde el 15/11 Mien le pide a Gerencia «Fija las
  metas de 2027» (y lo demás que se fija cada año); las metas que faltan vienen sugeridas con su «De dónde sale».
- **MV-151** (núcleo) · «Así va Techquk» va en medio de las cajas (tercera de seis) y sigue abriéndose al entrar; si la
  barra se parte en dos filas, queda al centro de la primera. Reemplaza «la primera» de MV-139.
- **MV-139** (núcleo) · «Así va Techquk» es una caja más, la que se abre al entrar a Techquk; un proceso no tiene
  portada con contenido propio. Reemplaza en MV-138 la portada aparte. (Su lugar en la barra lo cambió MV-151.)

## Pantallas y navegación

- **Cobertura de la empresa (v3, MV-188):** quinta cifra de la fila de arriba, con su barra fina: «102 %» y «los
  proyectos cubren lo que cuesta la empresa» (verde), o «los proyectos cubren el 78 % de lo que cuesta la empresa»
  (rojo). Toda la tarjeta abre su «De dónde sale»: la cuenta (gastos generales presupuestados ÷ gasto de la empresa),
  los gastos generales ejecutados aparte, el porqué (cuánto sobra o cuánto falta y el rubro que más pesa) y las filas:
  cada proyecto con su gasto general presupuestado y ejecutado (abre el proyecto en sus partidas de control) y cada
  rubro de la empresa con lo gastado (abre Presupuesto de la empresa). En «Año contra año», la fila «Cobertura de la
  empresa» por año («sin gasto de la empresa» si ese año no tiene presupuesto de la empresa cargado).
- **Año contra año (v3, MV-180), entre «Lo que viene» y «Margen por proyecto»:** el título y, a la derecha, «N años
  con datos» (con más de cinco, «Ver todos» / «Ver los últimos cinco»). Una leyenda (Vendido, Cobrado, Margen al
  cierre) y un gráfico: por año, dos barras juntas (vendido en el acento de la franja, cobrado en su tono claro) con el
  monto vendido encima, y arriba, en su propia banda (sin segundo eje), el margen al cierre como línea con puntos y su
  valor (en rojo si es negativo); al pasar el mouse por un año, sus tres números. Debajo, una tabla con un año por
  columna (el año en curso con fondo suave y «a la fecha»): Vendido, Facturado, Cobrado, Margen al cierre, Meta de
  ventas («93 %» y debajo «de S/ 2.60 M») y Meta de margen («41 %», «de 14.0 %»); sin meta, «sin meta». Cada número abre
  el «De dónde sale» de esa cifra en ese año (el de las cifras de arriba); el cumplimiento de una meta abre el de la
  cifra que mide. Nota al pie: cada año junta los proyectos que empezaron en él; el año en curso, también los que
  siguen en ejecución.
- **Margen por proyecto (v2, MV-162), al final de la portada, después de «Lo que viene»:** todo lo que era la caja
  «¿Cuánto se ganó?» (descrita en `t5-finanzas.md`), sin las cifras de arriba (el margen ya está en la portada). Abre
  con el título y, a la derecha, una línea corta: «Costo real S/ 3.22 M · 3 proyectos van a perder» (el costo abre su
  «De dónde sale», por origen y por proyecto; los que van a perder, en coral, filtran). Después, los chips de vista
  (Por proyecto, Por tipo de negocio, Por entidad, Por año) y de filtro (Van a perder, Bajo la meta, Sobre la meta, En
  ejecución, Cerrados), las tarjetas en dos columnas con «hoy → al terminar» y «Se fue en…», o las barras por grupo; clic
  en una tarjeta, el panel «Del margen presupuestado al real» con «Anotar lo aprendido». La cifra **Margen hoy → al
  cierre** de arriba ahora baja (con desplazamiento suave) a esta sección; su «De dónde sale» se abre con el enlace «de
  dónde sale» de la nota de la tarjeta. `/resultados?vista=…&filtro=…&grupo=…` lleva a `/techquk` con lo mismo y a la
  sección (`#margen-por-proyecto`); las nubes y los enlaces que apuntaban ahí ya van directo.
- **Entrar (MV-139, MV-151):** la caja Techquk del inicio y de la barra lateral (`/procesos/techquk`) abre la caja
  **Así va Techquk** (`/techquk`, ícono de tablero con gráfico), en medio de la barra del proceso, marcada. Las cajas,
  en este orden (v2, MV-162: sin «¿Cuánto se ganó?», que pasó a ser la sección «Margen por proyecto»): Metas del año,
  Presupuesto de la empresa, Así va Techquk (al medio), Lo aprendido, Reglas del negocio. Si la barra no cabe en una fila (5, 4 o 3 por fila), Así va Techquk se ve al centro de la primera fila (con
  4 por fila, en la tercera; con 3, en la segunda); si la persona la arrastró a otro lugar, se respeta su orden. Desde cualquiera, un clic en «Así va Techquk» vuelve al resumen. Debajo de la barra, la frase «Así va
  Techquk.» y el logo, como en todo proceso.
- **«Año 2026 · los proyectos en ejecución o que empezaron en el año»** y las **cuatro cifras**, cada una con su barra
  fina y una nota; toda la tarjeta se toca y abre su «De dónde sale» (panel deslizante con la fórmula, la cuenta con
  los números de hoy y las filas, cada una con su enlace):
  - **Vendido** «S/ 3.81 M», barra = % de la meta de ventas, nota «85 % de la meta de S/ 4.50 M · lo esperado a hoy
    92 %».
  - **Facturado** «S/ 2.95 M», barra y nota = % de lo vendido.
  - **Cobrado** «S/ 2.12 M», barra = % de lo facturado; si hay facturas emitidas hace más de 60 días por cobrar, la
    nota en ámbar «S/ 615 k lleva más de 60 días por cobrar» y el borde ámbar.
  - **Margen real** «−8.9 %»: coral si es negativo, ámbar si está bajo la meta, verde si la alcanza; la nota «perdiendo
    S/ 262 k · meta 15.0 %» y el borde del mismo color.
  - **v3 (MV-176): sin barra, con flecha de tendencia** (lo que sigue sobre la barra quedó solo para las filas por grupo
    de «Margen por proyecto»). La tarjeta muestra «−3.8 %» grande en coral (hoy), una flecha hacia abajo en coral y
    «−15.1 %» chico en gris (al cierre); debajo, en gris, «meta 15.0 % · de dónde sale». Hoy en coral si es negativo,
    ámbar si es positivo bajo la meta, verde si la cumple; la flecha arriba en verde si el cierre mejora, raya gris si
    queda igual. Pieza `nucleo::filament.gerencia.margen-tendencia`, en: Así va Techquk, Mien («Cómo va lo tuyo»,
    Gerencia), Metas del año («Margen al cierre» general con hoy → al cierre; las de tipo de negocio o sede, solo el
    número con su color) y cada tarjeta de proyecto de «Margen por proyecto» (en marcha: hoy → al terminar; terminado:
    su margen real).
  - **v2 (MV-157): la barra del margen parte del centro.** El punto medio es el 0 %. Negativo: crece desde el centro
    hacia la izquierda, en coral. Positivo: hacia la derecha, en verde (ámbar si está bajo la meta, MV-158). Una raya
    gris fina marca el 0 y otra oscura la meta, en la mitad derecha. Escala simétrica: cada extremo es el mayor entre
    el doble de la meta y el margen (meta 15 % → de −30 % a +30 %; −15.1 % llena la mitad de la mitad izquierda); sin
    meta, ±30 %. Nunca se sale. Es la misma pieza en la tarjeta del margen de Mien («Cómo va lo tuyo», Gerencia), de
    Así va Techquk y de Resultados. v2 (MV-170): también en Metas del año («Margen al cierre» y cada meta de margen por
    tipo de negocio o sede, con su meta como marca) y en las barras por tipo de negocio, entidad o año de «Margen por
    proyecto» (con la meta del año). Toda barra de margen nueva usa esta pieza (`nucleo::filament.gerencia.barra-margen`).
- **«La caja mes a mes» (MV-154, reemplaza las seis columnas de MV-150), a todo lo ancho:** arriba «hoy en el banco
  S/ 256 k · colchón S/ 50 k», la leyenda (Real: línea continua; Esperado: azul punteada; Proyectado desde hoy: de
  puntos) y el botón **Hoy**. Si algún mes que viene queda corto, la alerta en coral, sin signos menos: «En febrero te
  quedarías con S/ 33 k, S/ 17 k menos que el colchón.» (o, si falta plata: «En febrero te faltan S/ X: tienes que
  pagar S/ Y y vas a tener S/ Z. Para no bajar del colchón, consigue S/ W antes.»).
  - **La curva:** el saldo en el banco al cierre de cada mes. Real hasta hoy (los cierres pasados y el punto dorado de
    hoy, con su marca vertical dorada «hoy»); desde hoy, el proyectado. El esperado, en azul, de la foto del 1 de cada
    mes. Abajo, el colchón como franja coral suave con su línea punteada («bajo el colchón · S/ 50 k»); el punto de un
    mes que cae ahí, más grande y en coral.
  - **La línea de tiempo** es continua entre años: debajo, el nombre corto de cada mes (el actual en negrita) y, al
    cambiar de año, una marca vertical tenue con «2026 | 2027». Se ven 11 meses (7 en pantallas angostas) con el actual
    al centro. Se navega de a un mes con transición suave: flechas ‹ › a los costados, arrastrando o deslizando, la
    rueda en horizontal (o Shift + rueda) y las flechas del teclado. Hacia atrás hasta el primer mes con datos (la
    primera foto guardada); hacia adelante, 12 meses. Las líneas siguen fuera de la vista.
  - **Al pasar por un mes:** una guía vertical y, debajo de la curva, cuatro datos: el saldo (Real al cierre, Hoy o
    Proyectado; coral si queda bajo el colchón), Esperado, Diferencia (verde si fue mejor, coral si peor) y Entra · sale
    (verde si entró más de lo que salió); y la frase: «En octubre terminaste con S/ 231 k, S/ 40 k menos de lo que se
    esperaba.» / «Hoy tienes S/ 256 k. Si todo sigue como va, al cierre de diciembre tendrías S/ 821 k, lo que se
    esperaba.» / «Si todo sigue como va, en febrero tendrías S/ 33 k, S/ 346 k menos de lo que se esperaba; S/ 17 k
    menos que el colchón.» Sin pasar por ninguno, los del mes actual.
  - **Clic en un mes:** su nube (boleta, MV-153): «Al empezar el mes», + lo que entra y − lo que sale agrupado
    (Facturas por cobrar, Valorizaciones por cobrar, Facturas por pagar, Órdenes sin factura, Planilla, Servicios; en un
    mes pasado, Cobros y Pagos), «= Te quedan S/ …» (o «Te faltan», en coral; «Terminaste con» en uno pasado), «Se
    esperaba S/ … · diferencia …», el porqué (la frase del mes y qué pesa más en lo que sale) y cada renglón con su
    «proyectado» si no tiene factura.
- Caja y bancos (Finanzas) muestra la misma curva, con el mismo cálculo (ficha `t5-finanzas.md`).
- **«Lo que viene»** va debajo, en dos columnas.
- **Las líneas de «Lo que viene» (MV-147, MV-148):** cada línea lleva a lo que nombra, en otra pestaña: Oportunidades ponderadas →
  Oportunidades filtradas por las etapas abiertas; Contratos por firmar → Contratos con el filtro «Por completar» (si es
  uno, su ficha); Licitaciones en evaluación (estado presentada) y Cartas fianza por vencer en 30 días (en ámbar si hay)
  abren su «De dónde sale» con cada registro (si es uno solo, van directo a él). Cada carta: contrato y entidad, tipo y
  banco, monto, «en N días» (coral si faltan 7 o menos) y su acción («Renovar» si faltan 15 días o menos, si no «Ver»),
  que abre el contrato en su pestaña Garantías con esa carta resaltada en dorado suave.

- **Metas del año (MV-142)** `/metas`, tercera caja del proceso (ícono de bandera). Chips de año (el anterior, el
  actual y el siguiente; queda en la URL). Una tarjeta por meta general, en tres columnas:
  - **Ventas del año** «Toda la empresa · meta S/ 4.50 M», grande lo vendido a hoy (contratos firmados en el año, sin
    IGV) en su color, una barra del avance con una rayita en lo esperado a hoy, y «23 % de la meta · lo esperado a hoy
    93 %». Verde si va igual o sobre lo esperado; ámbar si llega al 85 % de lo esperado; coral si menos.
  - **Margen al cierre** «meta 15.0 %», grande el margen del año al cierre (MV-141) y «faltan N puntos» o «meta
    alcanzada»; coral si es negativo, ámbar bajo la meta, verde si la alcanza.
  - **Días de cobro** «meta 45 días», grande el promedio real (de la emisión al cobro, 12 meses) y «se cobra a
    tiempo» o «se cobra N días tarde»; verde si no pasa la meta, ámbar hasta 15 días más, coral más.
  - **Sin meta (MV-152):** una tarjeta punteada «Sin meta para 2027» con la **sugerida** en grande («S/ 2.70 M
    sugerida · de dónde sale»), por qué en una línea («lo vendido en 2026 y lo que hay en camino») y **Aceptar** (la
    guarda tal cual) o **Cambiar** (la ventana de siempre con la sugerida ya puesta y el motivo «Metas del año»). Si
    faltan varias, «Aceptar las 3 sugeridas». Clic en la sugerida: su nube «De dónde sale» (la cuenta, sus términos y
    las filas: contratos y oportunidades, o facturas con sus días). Arriba, «Todavía no hay metas para 2027. Cada una
    viene con su sugerencia: acéptala o cámbiala». Se llega desde el pendiente de Mien (`/metas?anio=2027`, otra
    pestaña).
  - **Las sugerencias** (con lo del año anterior al de la meta): **ventas** = (vendido del año + oportunidades
    abiertas ponderadas por la probabilidad de su etapa) ÷ 2, redondeado a S/ 10,000 (demo: (2,546,516 + 2,851,825) ÷
    2 ≈ 2,700,000); **margen** = el mayor entre el margen real del año al terminar y la meta del año (demo: el mayor
    entre −15.1 % y 15.0 % = 15.0 %); **días de cobro** = el promedio real de los últimos 12 meses (demo: 38). Todo
    lo guardado así queda en el historial con el motivo «Metas del año».
  - **Por tipo de negocio o sede:** las demás metas en tarjetas iguales («Software · Ventas del año · meta S/ 1.80
    M»). Una meta por sede se guarda pero se muestra «Sin medir: los proyectos todavía no tienen sede».
  - Arriba a la derecha: **Historial de cambios** (panel: cada cambio con meta, antes → después, cuándo, quién y el
    motivo) y, para Gerencia, **+ Meta por tipo de negocio o sede**. En cada tarjeta, **Cambiar** (solo Gerencia).

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Fijar o cambiar una meta (`erp.metas.fijar`) | Meta (ventas, margen o días de cobro), tipo de negocio o sede (opcional, uno solo), valor (> 0), ¿por qué? (obligatorio, 300) | Solo Gerencia; una meta por año + clave + tipo + sede | Guarda el valor (versión + 1) y su cambio en el historial con antes, después, motivo y quién |

La portada solo lee.

## Datos

- `metas_empresa` (anio, clave `ventas` | `margen` | `cobranza`, valor decimal(14,2), linea_solucion_id y sede_id
  opcionales, versión, auditoría; única por año + clave + línea + sede) y `metas_empresa_cambios` (meta, antes,
  después, motivo, quién, cuándo). Las metas por vendedor y trimestre siguen en `metas_comerciales`.
- Permiso `erp.metas.fijar` («Fijar las metas del año»); ver las metas pide `erp.finanzas.ver`. La meta de días de cobro
  que muestra Cobranzas sale de aquí (si no hay, del parámetro `cobranza.meta_dias`).
- Parámetro `finanzas.colchon_caja` (decimal, S/ 50,000.00): el colchón de caja (regla del negocio).
- Demo (MV-141): una valorización aprobada sin facturar de S/ 52,000.00 en CONTR-2025-0002 y S/ 8,200.00 de trabajo de
  noviembre en PRY-2025-0002 (sano que antes salía en rojo); PRY-2026-0001 va a perder de verdad; CONTR-2025-0002 y
  CONTR-2025-0003 (firmados en 2025, en ejecución) ya no suman en Vendido 2026.
- Demo (`TechqukCasosSeeder`): metas 2026 de ventas S/ 4,500,000.00 (antes 4,000,000.00), margen 15 % (antes 12 %) y
  cobranza 45 días, con su historial; por tipo de negocio: Software ventas S/ 1,800,000.00 y Videovigilancia margen 18 %.

## Reglas y números

- **Cobertura de la empresa (v3, MV-188)** = Σ partida «Gastos generales» presupuestada de los proyectos del año (los
  mismos del margen del año) ÷ lo gastado en el año en las líneas del presupuesto de la empresa × 100. Verde desde
  100 %, rojo debajo (no cubrir es pérdida para la empresa). Demo 2026: S/ 322,742 (4 proyectos; ejecutados
  S/ 232,410) ÷ S/ 317,832 (8 rubros; el que más pesa, Alquiler de local, S/ 159,500) = 101.5 %. 2024 y 2025: sin
  presupuesto de la empresa cargado.

- **Año contra año (v3, MV-180):** años con datos = los que tienen un contrato firmado, una factura de venta o un
  proyecto (no interno) que empezó, hasta el año en curso; se omite el año pasado que no tenga venta, facturación ni
  margen. Cada cifra es la de arriba calculada para ese año: vendido = contratos firmados (o con buena pro) en el año;
  facturado y cobrado = de los proyectos del año; margen al cierre = el del año (terminados reales y en marcha
  proyectados). Un año ya pasado junta solo los proyectos que empezaron en él; el año en curso y los siguientes suman
  además los que siguen en ejecución (antes, un año pasado también los sumaba: se corrigió aquí para todas las cifras y
  Metas del año). Cumplimiento = vendido ÷ meta de ventas y margen al cierre ÷ meta de margen, en %; verde desde 100 %,
  en el color de lo que falta (azul en Techquk) debajo, rojo si el margen es negativo. Datos de demo: 2024 vendido
  S/ 2.42 M, margen −3.7 %, 93 % de la meta de ventas (S/ 2.60 M), −26 % de la de margen (14.0 %); 2025 S/ 3.08 M,
  5.8 %, 96 % y 41 %; 2026 a la fecha S/ 2.55 M, −15.1 %, 57 % y −101 %.

- **Colores de Techquk (v3, MV-181):** dentro del proceso Techquk (la pantalla lo marca en la raíz de la página con su
  proceso), «bajo la meta» y «proyectado» toman el acento de la franja (azul noche en claro, el azul claro de
  Estratégicos en oscuro). Ejemplos en Metas del año 2026: Ventas del año S/ 2.55 M en el color del texto, su barra y
  «57 % de la meta · lo esperado a hoy 95 %» en azul; Margen al cierre −3.8 % en rojo con su flecha, «−15.1 %» al cierre
  y «faltan 30.1 puntos» en azul; Software S/ 0 y su línea en azul; Videovigilancia −8.9 % en rojo y «faltan 26.9
  puntos» en azul; Días de cobro 38 días, «se cobra a tiempo» en verde. En Mien, la misma pieza del margen sigue con el
  ámbar y el gris.

- **Barras neutras (v2, MV-161):** en las cinco cajas y la portada (el estilo compartido de Gerencia), la barra fina de
  las cifras, la barra de cada tarjeta (por ejemplo, «Alquiler y mantenimiento de local · Sede principal Valle Norte ·
  92 %», S/ 71,500.00 de S/ 78,000.00) y la barra de lo gastado por mes del panel de un rubro van en el acento de la
  franja: azul noche en claro, el azul claro de Estratégicos en oscuro, sobre la pista gris (contraste de sobra en los
  dos). Con juicio, verde, ámbar o coral. La etiqueta del porcentaje y los montos no cambian de color. De paso, la barra
  de cada rubro del Presupuesto de la empresa no se veía (le faltaba alto): ahora se ve.

- **Proyectos del año:** no internos, en ejecución hoy o con fecha de inicio en el año, que tengan venta
  presupuestada. Sus cifras salen de `FinanzasService::resultado()` (el mismo cálculo de «¿Cuánto se ganó?»).
- **Vendido (MV-141)** = Σ monto vigente sin IGV de los contratos firmados en el año (si no se firmó, con buena pro de su
  licitación en el año). **Facturado** = Σ facturas de venta no anuladas sin IGV de los proyectos del año. **Cobrado** =
  de cada factura, la parte cobrada de su subtotal (subtotal × (total − saldo) ÷ total): sin IGV, como lo facturado; con
  IGV, en su «De dónde sale». **Falta cobrar** = facturado − cobrado.
- **Margen hoy → al cierre (MV-141):** por proyecto `MargenDelProyecto`. En marcha: hoy = (valorizado a la fecha − costo
  real − penalidades) ÷ valorizado a la fecha (valorizado = lo valorizado aprobado o facturado del contrato, o lo
  facturado si es mayor); al terminar (proyectado) = (venta vigente sin IGV − costo real − costo por gastar −
  penalidades proyectadas) ÷ venta vigente; costo por gastar = en cada partida, lo presupuestado (o lo comprometido si
  ya lo supera) menos lo ejecutado; penalidades proyectadas = las descontadas + la penalidad en riesgo. Terminado: el
  margen real final sobre lo facturado. El color va por el valor al terminar (coral si negativo, ámbar bajo la meta,
  verde si la alcanza; en Mien, sin verde) y la flecha ↗ si al terminar queda mejor que hoy, ↘ si peor. El año junta
  los terminados del año (real) y los que están en marcha. Ejemplo: PRY-2025-0002 con el cálculo de antes
  (facturado − costo) ÷ facturado = −4.4 %; ahora hoy 19.0 % → al terminar 6.6 % (ámbar).
- **Lo esperado a hoy** = día del año ÷ días del año.
- **Colchón:** el primer mes (de este en adelante) con saldo proyectado menor que `finanzas.colchon_caja`.
- **Oportunidades ponderadas** = Σ monto estimado × probabilidad de su etapa (la misma de Mien). **Licitaciones en
  evaluación** = estado «presentada». **Contratos por firmar** = estado «borrador». **Cartas fianza por vencer** =
  vigentes que vencen en los próximos 30 días.

## Supuestos sin confirmar

- (v3, MV-188) La cifra usa los gastos generales presupuestados (lo que los proyectos cobran en su precio); los
  ejecutados van aparte en su «De dónde sale». El gasto de la empresa del año en curso es el de la fecha, mientras los
  gastos generales son los de todo el proyecto. Un gasto general es la partida de control cuyo nombre dice «gastos
  generales».

- (v3, MV-180) Un proyecto que empezó un año y sigue en ejecución cuenta en su año de inicio y también en el año en
  curso (en el año en curso, como siempre). El cumplimiento de la meta de margen se dice en % de la meta («41 % de
  14.0 %»), también si sale negativo. Las metas de 2024 y 2025 son de demo (no había metas anteriores a 2026).
- (v3, MV-180) El gráfico no lleva eje de montos ni de porcentajes: los valores van escritos (vendido sobre su barra, el
  margen junto a su punto) y la tabla de abajo tiene todos los números.

- (v3, MV-181) Dentro de Techquk todo lo que el estilo de Gerencia pintaba en ámbar pasa al azul de la franja, también
  «Cartas fianza por vencer» de «Lo que viene» (una advertencia, no una meta). La curva «La caja mes a mes» es la pieza
  de Finanzas y conserva su ámbar de «bajo el colchón» (advertencia de caja, no una meta).
- (v3, MV-181) El proyectado al cierre va en azul aunque sea negativo («−15.1 %»), como dice el pedido; el rojo lo
  lleva el número de hoy.

- (v2, MV-157) Sin meta de margen, la escala de la barra es ±30 %. El lado positivo bajo la meta va en ámbar (la regla
  de MV-158), aunque el punto 3 dijera verde para todo lo positivo.
- **MV-154, la proyección:** lo que falta valorizar de cada contrato vigente (monto vigente sin IGV − lo valorizado)
  se reparte por igual desde este mes (o el siguiente, si ya se valorizó este) hasta el mes de su fin (inicio + plazo;
  si ya pasó, todo este mes), con IGV, y se cobra con el promedio de días de cobro de esa entidad en los últimos 12
  meses (o 30). Lo valorizado sin factura todavía se cobra a ese plazo desde la última valorización aprobada. No hay
  cuotas pactadas registradas en los contratos (la forma de pago es texto): no entran. Las órdenes recibidas o aprobadas
  de los últimos 120 días sin factura se pagan 30 días después de su entrega, con 18 % de IGV. La proyección no
  inventa ventas nuevas: sin contratos nuevos, la curva baja al final de 2027.
- **MV-154, lo real:** el cierre de cada mes pasado se cuenta hacia atrás desde el saldo de hoy (así siempre cuadra
  con los movimientos); no se guarda aparte.

- **MV-152:** cómo se ajusta la venta por «lo que hay en camino»: el promedio entre lo vendido y el camino ponderado
  (sin historial de cuánto del camino se firma). El margen sugerido no baja de la meta anterior. Los días de cobro son
  de los últimos 12 meses, no del año calendario. El monto estimado de una oportunidad se toma como sin IGV.
- **MV-152:** las fechas del pendiente de fin de año (15/11 y 15/12) y el «Urgente» de todo el año que empezó sin
  fijar son fijas en el código, no parámetros.

- Qué cuenta como «del año» (en ejecución hoy o empezó en el año). Un proyecto que empezó el año pasado y se cerró este
  año no entra.
- La barra de Margen real llega al 100 % cuando el margen alcanza la meta.

## Atajos tomados

- (v3, MV-188) El gasto de la empresa sale de las líneas del presupuesto de la empresa tal como las muestra su pantalla
  (`porLinea`, lo gastado de cada línea), sumadas por rubro en Tableros: el servicio del presupuesto de la empresa
  todavía no tiene un método propio para el total gastado del año y su desglose por rubro. En el repo original, ese
  total va en el servicio del presupuesto de la empresa. La partida de gastos generales se reconoce por su nombre.

- El aviso de la campana del 1 de enero lo da una tarea diaria (`fin-de-anio:avisar`, 07:05); su clave única
  (`anual:<cosa>:<año>`) evita repetirlo.

- Las cifras se calculan al abrir la pantalla, proyecto por proyecto (sin tabla de resumen).

## Cambios desde la versión anterior

- **v4 (observaciones-23, punto 1, MV-200):** Así va Techquk suma, después de «Año contra año», la sección «Por línea
  de producto» (con el selector de año de la página): a la izquierda, el margen por línea de producto (venta sin IGV,
  barra y margen de los renglones de cada línea en las cotizaciones aceptadas del año; las cotizaciones en dólares, al
  tipo de cambio de la cotización); a la derecha, la mezcla de lo vendido por línea de la oportunidad («De cada S/ 100
  vendidos en Videovigilancia, S/ 32 fueron de Redes y cableado y S/ 17 de Energía»), con una barra partida. Cada
  cifra abre su «De dónde sale» con los renglones que la forman. Detalle en `r1-familias-catalogo.md` v3. Supuesto sin
  confirmar: el lugar (dentro de Así va Techquk, sin preguntar) y que cuente la cotización aceptada por su fecha.
- **v3 (observaciones-21):** lo que falta para la meta y lo proyectado en el azul de la franja (MV-181). «Año contra
  año» en Así va Techquk (MV-180); un año ya pasado ya no suma los proyectos que hoy siguen en ejecución. «Cobertura de
  la empresa» (MV-188). Auditoría: en un año ya cerrado, el «De dónde sale» de Vendido compara contra el 100 % de la
  meta («El año cerró en el 93 % de la meta: faltaron S/ 180 k»), no contra lo esperado a la fecha de hoy; el % de la
  meta de margen negativo lleva el signo menos tipográfico («−26 %»).
  En la cifra Vendido de Así va Techquk, la línea de su barra («57 % de la meta») también va en el azul de lo que
  falta mientras no llega a la meta (MV-181), como en Metas del año.

## Dónde está en el código

- `app/Modules/Erp/Tableros/Filament/Pages/AsiVaTechquk.php`, `Services/AsiVaTechquk.php`, `Services/MetasEmpresa.php`,
  `Services/AnioContraAnio.php` (MV-180, con la vista `tableros::techquk.anio-contra-anio`), `Services/CoberturaEmpresa.php` (MV-188),
  la vista `tableros::techquk.portada` y el estilo compartido `nucleo::filament.gerencia.estilos`.
- La caja `asi-va-techquk` la registra `TablerosServiceProvider`; `Proceso::cajaInicial()` dice con qué caja abre el
  proceso (si no, la del medio) y `PortadaProceso` redirige ahí.
