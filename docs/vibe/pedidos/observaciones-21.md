# Observaciones 21 (vigésima primera tanda)

Pedido de Sebastián, desde el 2026-12-11. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. Los contratos llevan la sigla CONTR

Hoy: los contratos se numeran con la sigla CT (`siguiente('contrato', new FormatoNumeracion('CT'))`): «CT-2026-0003».

Se quiere: la sigla de los contratos es CONTR: «CONTR-2026-0003», con el mismo año y correlativo de hoy. Los contratos
que ya existen (datos de demostración) se renumeran a CONTR conservando su año y número, y se actualiza todo lo que
muestra o espera «CT-»: textos y avisos (por ejemplo «Penalidad · CT-2026-0003» de «A vigilar» en Mien), búsquedas,
pruebas, sembradores, fichas y documentos. Las demás siglas no cambian.

## 2. El pasado se consulta donde vive el dato: un patrón de periodo para todo el sistema

Hoy: Metas del año muestra solo tres chips calculados con la fecha de hoy (`MetasDelAnio`: año anterior, actual y
siguiente); los años más viejos desaparecen de la pantalla aunque sus datos siguen guardados (solo se llega con
`?anio=` en la URL). Cada pantalla resuelve el periodo a su manera, y en las listas lo cerrado o anulado de años
pasados no siempre tiene cómo encontrarse.

Se quiere (el histórico se queda en la misma base de datos; no se mueve a S3 ni a otro almacén: S3 es para archivos y
respaldos):
1. Pantallas que se miran por año (Metas del año, Así va Techquk, Presupuesto de la empresa, Margen por proyecto y las
   demás de ese tipo; la sesión las lista en la decisión): por defecto los chips «anterior · actual · siguiente», con
   el actual elegido al entrar; al lado, un selector «Años anteriores» con todos los años que tienen datos en esa
   pantalla, del más reciente al más viejo. Elegir uno abre la misma pantalla con los números de ese año, y queda en
   la URL.
2. Listas (Proyectos, Contratos, Cotizaciones, Presupuestos, Compras, Facturación y las demás): por defecto muestran lo
   vivo (abierto, en ejecución, vigente); lo cerrado y lo anulado se alcanza con el filtro de estado, y se suma un
   filtro «Periodo» por año (los años que tienen registros), combinable con los demás.
3. El buscador de arriba (Ctrl K) encuentra cualquier código o nombre de cualquier año.
4. Un año ya cerrado se ve pero no se edita (sus metas y presupuesto de la empresa quedan de solo lectura), como todo
   lo aprobado.
5. Un solo componente de periodo para todas las pantallas por año; regla para `docs/convenciones/interfaz.md`.

## 3. Así va Techquk: sección «Año contra año»

Hoy: Así va Techquk muestra un solo año; para ver si la empresa mejora hay que ir año por año.

Se quiere: una sección «Año contra año» en Así va Techquk (debajo de lo que ya tiene, antes de «Margen por
proyecto»): por cada año con datos, uno al lado del otro, vendido, facturado, cobrado, margen al cierre y cumplimiento
de las metas del año (porcentaje de la meta de ventas y de margen), con el año en curso marcado como «a la fecha».
Arriba, un gráfico simple de barras por año de vendido y cobrado, con el margen como línea, en los tonos de la franja
(estilo de la observación 19.4). Cada número abre su «De dónde sale» (19.3). Si hay más de cinco años, se ven los
últimos cinco y «Ver todos».

## 4. Pantallas de Techquk: «falta para la meta» y lo proyectado en azul, no en ámbar

Hoy: en Metas del año (y las demás pantallas de Techquk) lo que va bajo la meta sale en ámbar: «Ventas del año»
(S/ 2.55 M, la barra y «57 % de la meta · lo esperado a hoy 95 %»), la meta de «Software» (S/ 0, su barra y su
línea). En «Margen al cierre» el proyectado (−15.1 %) va en gris (observación 20.3) y «faltan 30.1 puntos», en gris
o en rojo; en la meta de margen «Videovigilancia», «faltan 26.9 puntos» en gris.

Se quiere, solo en las cajas del proceso Techquk (Metas del año, Así va Techquk, Presupuesto de la empresa, Lo
aprendido, Reglas del negocio):
1. Números neutros (montos, porcentajes que no son pérdida) en el color normal del texto (blanco en oscuro): por
   ejemplo «S/ 2.55 M» de Ventas del año.
2. Lo que falta para la meta, en el azul de la franja de Techquk (observación 18.9) y no en ámbar: la barra de avance
   y su línea («57 % de la meta · lo esperado a hoy 95 %», «0 % de la meta…»), «faltan N puntos», y el monto de una
   meta que aún no llega («S/ 0» de Software) por defecto en azul.
3. Lo proyectado, en ese mismo azul: el «−15.1 %» al cierre de «Margen al cierre» (reemplaza aquí el gris de la
   20.3).
4. El rojo queda solo para lo negativo (el «−3.8 %» de hoy con su flecha, el «−8.9 %» de Videovigilancia); verde para
   la meta cumplida.
5. Fuera de Techquk no cambia nada: ahí lo que falta sigue en ámbar (18.4).

## 5. Los paneles deslizantes: el encabezado y el pie no dejan ver lo que pasa por debajo

Hoy: en el panel «Registrar gasto directo» (Presupuesto de la empresa), al bajar, el título y su descripción quedan
encima del campo «Sede» y los textos se mezclan. La causa es general: `nucleo::filament/paneles.blade.php` pone el
encabezado y el pie de todos los paneles y modales en fondo transparente (`.fi-modal-window .fi-modal-header,
.fi-modal-window .fi-modal-footer { background-color: transparent !important; }`), y como quedan fijos arriba y abajo,
el formulario se ve a través de ellos al desplazarse. Pasa en cualquier panel largo.

Se quiere: el encabezado y el pie de todo panel y modal con el mismo fondo opaco del panel (claro y oscuro), y una
línea fina que los separe del contenido cuando hay desplazamiento. El contenido se desplaza por debajo sin que se vea a
través. Una prueba que vigile que el encabezado y el pie no sean transparentes. La sesión revisa los paneles largos
(gasto directo, nuevo presupuesto, nueva cotización, fichas) y confirma en la decisión que ya no se superponen.

## 6. El gasto directo entra solo por donde se mueve la plata; Presupuesto de la empresa solo muestra y compara

Hoy: el gasto directo (de la empresa, sin proyecto) entra por cinco caminos: (1) Techquk › Presupuesto de la empresa,
«Registrar gasto directo» (`PresupuestoDeLaEmpresa`, acción `gasto`), a mano, con sede, rubro, centro de costo,
proveedor y montos comprometido y ejecutado tipeados; (2) Campañas, «Registrar gasto» (centro Comercial, rubro
Publicidad y ferias); (3) Compras: requerimientos y órdenes imputados a un centro de costo; (4) Finanzas › Fondos:
gastos de caja chica y fondos por rendir; (5) Postventa: la visita fuera de garantía, sola, a Operaciones. El camino
1 mezcla planificar con operar, permite contar dos veces un gasto que ya entró por Compras, y su «Ejecutado» es un
número escrito a mano; además se guarda en `gastos_demo`, marcado como «MVP rápido».

Se quiere:
1. Se quita «Registrar gasto directo» de Presupuesto de la empresa. Esa caja (Techquk) solo muestra y compara:
   presupuestado, comprometido y ejecutado por sede, rubro, centro de costo y mes, calculados de los caminos de abajo,
   cada cifra con su «De dónde sale» (observación 19.3) que lista los gastos y lleva a cada uno.
2. El gasto directo entra solo por donde se mueve la plata: Compras (requerimiento y orden imputados a un centro de
   costo: lo comprometido es la orden, lo ejecutado su recepción o pago), Fondos (caja chica y por rendir), Campañas y
   Postventa como hoy, y, para los pagos sueltos sin orden (alquiler, luz, agua, internet, servicios, recibos por
   honorarios), una acción nueva «Registrar gasto» en Finanzas, con sede (o empresa), rubro, centro de costo,
   proveedor, descripción, fecha, monto, su comprobante (PDF o foto, con la lectura de IA que ya usan Fondos) y su pago
   en Tesorería. Ejecutado = lo pagado; nunca un número tipeado.
3. Como hoy, si el gasto pasa el saldo de la sede en el mes, pide el motivo del exceso; ese control vive en el servicio
   del presupuesto de la empresa, que los cinco caminos llaman (regla 2: ningún módulo toca los modelos de otro).
4. `gastos_demo` deja de ser provisional: el gasto directo queda en una tabla definitiva con el origen de cada uno
   (compra, fondo, campaña, postventa, registro en Finanzas) y su enlace al documento que lo originó. Lo que hoy está en
   `gastos_demo` (datos de demostración) se pasa a esa tabla.
5. Permisos: registrar un gasto en Finanzas lleva su propio permiso (de Finanzas), separado del de formular el
   presupuesto de la empresa, que sigue en Techquk.

## 7. Presupuesto de la empresa: el estado se dice claro, no «Aprobado (base) el 05/01/2026»

Hoy: el subtítulo de la caja (`PresupuestoDeLaEmpresa::getSubheading`) dice «Aprobado (base) el 05/01/2026», «En
borrador» o «Sin presupuesto para 2026.»: texto gris suelto, con la palabra técnica «(base)» y la fecha en números.

Se quiere: un chip de estado con su color más una línea en palabras, con la fecha escrita:
- aprobado: chip «Aprobado» (verde) · «Presupuesto 2026, aprobado el 5 de enero de 2026»;
- borrador: chip «Borrador» (gris) · «Presupuesto 2026, todavía sin aprobar»;
- sin presupuesto: «Aún no hay presupuesto para 2026» con el botón «Formular» si tiene el permiso.
Sin «(base)». Si más adelante el presupuesto se reformula, la línea lo dice en palabras («reformulado el …; el original
se aprobó el …»). Mismo criterio para cualquier subtítulo de estado con fecha en Techquk.

## 8. Presupuesto de la empresa: tarjetas sin barras, y un detalle mejor

Hoy: cada línea (sede · rubro) es una tarjeta con su barra de color, el nombre del rubro, la sede y «S/ 71,500.00 de
S/ 78,000.00»; se ve muy cargado. Al presionarla, el panel (`empresa/panel-linea.blade.php`) muestra dos barras
horizontales por mes, la lista de gastos y la de traspasos.

Se quiere (Sebastián lo validó en una maqueta fuera del repositorio; esta descripción manda). Lo único que cambia de
la pantalla son las tarjetas y su panel: el resto queda como está hoy (las cuatro cifras de arriba, los botones, los
chips «Todas · Chiclayo · Lima · Empresa | Pasados», «Ver como grilla de 12 meses» y la cuadrícula de tres columnas),
salvo lo que piden los puntos 6 (sin «Registrar gasto directo»), 7 (el subtítulo de estado) y 12 (sin «Traspasar»
arriba).
1. Cada tarjeta, sin barra, con todo centrado: arriba el ícono del rubro (punto 9) en un cuadrito redondeado de fondo
   azul suave; el nombre del rubro en semibold y, debajo, la sede chica en gris, con una línea fina que los separa de
   los números; el porcentaje usado grande (blanco, o rojo si se pasó) con «usado» chico al lado; y una línea:
   «Quedan S/ 6,500.00» (azul de la franja) o «Se pasó por S/ 2,696.00» (rojo), o «Llegó al tope», seguida de «· de S/
   78,000.00» en gris. La tarjeta que se pasó no lleva borde de color: basta el rojo del número y de la línea.
2. El panel al presionar (lateral derecho):
   - Arriba: el ícono del rubro en su cuadrito, la sede chica en gris, el rubro grande y una frase que explica qué
     pasó, en rojo si se pasó o en azul si no: «Se pasó por S/ 2,696.00 (110 %). Desde marzo va por encima de lo
     previsto y no volvió a bajar» (el mes desde el que el gasto acumulado supera al presupuesto acumulado) o «Va en
     92 % con el año casi cerrado: quedan S/ 6,500.00».
   - Tres cifras en recuadros: Presupuestado (con «S/ 2,350 al mes» debajo), Gastado (con «46 gastos») y Quedan o Se
     pasó por (con el porcentaje usado); la de «Se pasó por» con fondo rojo suave y su número en rojo.
   - «Mes a mes» en columnas, con su leyenda (Presupuesto · Gasto · Se pasó): el presupuesto de cada mes como contorno
     y el gasto relleno en azul; el mes que se pasó, relleno en rojo con su monto chico encima («3.5k»); el mes en
     curso más suave. Debajo, una nota que lo resume: «7 de 11 meses gastaron más que su mes. El mayor fue marzo: S/
     3,540.00 contra S/ 2,350.00. Diciembre va en S/ 1,260.00 y el mes sigue.»
   - «Últimos gastos»: los cinco más recientes, cada uno con su descripción, su origen como chip (Fondo, Compra,
     Campaña, Postventa, Finanzas; punto 6), su fecha y documento («05/12 · caja chica CCH-2026-0003», «14/11 ·
     OS-2026-0041») y su monto a la derecha; arriba a la derecha «Ver los 46», que abre la lista filtrada.
   - «Traspasos»: los de la línea (entró desde / salió hacia, mes, motivo, monto); si no hay, «Sin traspasos este año.
     Si otra línea tiene saldo, puedes moverlo aquí con «Traspasar».».
   - Pie fijo (con fondo opaco, punto 5): «Traspasar a esta línea» o «Mover saldo a otra línea» (punto 12) y «Ver gastos
     en la lista». Sin botón para registrar gastos (punto 6).

## 9. Los rubros del presupuesto de la empresa son un catálogo, cada uno con su ícono

Hoy: el rubro es texto libre (`presupuesto_empresa_lineas.rubro`, `gastos_demo.rubro`, `string(60)`): se escribe en
cada línea, puede escribirse distinto en cada sede o cada año, y no tiene dónde guardar un ícono.

Se quiere:
1. Un catálogo de rubros: nombre (único), descripción, ícono y activo. Las líneas del presupuesto de la empresa y los
   gastos directos (21.6) eligen el rubro de la lista (llave foránea con índice, regla 4), no lo escriben.
2. El ícono se elige de un set dibujado de unos 30 (edificio, auto, rayo, lápiz, escudo, birrete, megáfono, laptop,
   herramienta, persona, camión, teléfono…; trazo, del mismo estilo que los demás del sistema). Al crear un rubro, la
   IA sugiere el ícono por su nombre y la persona lo confirma o elige otro (regla 9; sin llamar al servicio real en las
   pruebas). Sin ícono elegido, uno genérico de gasto (billetera): nunca vacío.
3. Se administra dentro de Presupuesto de la empresa, con un enlace «Rubros» que abre la lista en el panel lateral
   (crear, renombrar, cambiar ícono, ordenar, desactivar; un rubro con líneas o gastos no se borra, se desactiva). Solo
   quien tiene el permiso de formular el presupuesto de la empresa.
4. Los rubros que hoy existen como texto pasan al catálogo, unificando los que son el mismo escrito distinto.
5. El set de íconos es uno solo para todo el sistema (lo usa también el punto 10).
6. El catálogo viene amplio de entrada (un sembrador que corre en todo ambiente, también en producción), para que
   casi nunca haga falta crear uno. Lista inicial, con su ícono:
   - Local y sedes: Alquiler de local (edificio); Mantenimiento y reparación de local (herramienta); Limpieza y
     conserjería (escoba); Vigilancia y seguridad del local (escudo con candado); Arbitrios e impuesto predial
     (documento con sello).
   - Servicios: Luz y agua (rayo); Internet y telefonía (antena); Servicios en la nube y dominios (nube); Software y
     licencias (código).
   - Personal administrativo: Remuneraciones del personal administrativo (personas; se alimenta de Remuneraciones,
     no se registra a mano); Capacitación (birrete); Certificaciones de la empresa y del personal (medalla); Seguridad
     y salud en el trabajo (casco); Bienestar del personal (corazón).
   - Movilidad: Movilidad y viáticos (maleta); Combustible (surtidor); Mantenimiento de vehículos (auto con
     herramienta); Peajes y estacionamiento (señal).
   - Oficina: Útiles y suministros de oficina (lápiz); Útiles de limpieza (gota); Equipos de cómputo menores y
     periféricos (laptop); Mobiliario (silla); Impresiones y fotocopias (impresora); Mensajería y courier (paquete).
   - Gestión: Honorarios profesionales (contabilidad, legal, consultoría) (maletín); Notaría, trámites y registros
     (sello); Tasas, licencias y registros oficiales (RNP, licencia de funcionamiento) (documento); Seguros generales
     (escudo); Gastos bancarios y comisiones (banco); Gastos financieros (porcentaje).
   - Comercial: Publicidad y ferias (megáfono); Marketing digital (pantalla con flecha); Atenciones a clientes y
     representación (taza); Preparación de propuestas y licitaciones (carpeta).
   - Por defecto: «Otros gastos de la empresa» (billetera): el que se elige cuando no se sabe cuál va. Un gasto en
     ese rubro aparece en «A vigilar» como «por clasificar», para que alguien lo pase después al rubro que
     corresponde.
   Los rubros de hoy pasan a su equivalente («Servicios (luz, agua, internet, telefonía)» se reparte en «Luz y agua» e
   «Internet y telefonía»; si no se puede saber la parte de cada uno, va entero a «Luz y agua» y se avisa). Cada rubro
   se puede desactivar si la empresa no lo usa; ninguno se borra si tiene líneas o gastos.

## 10. Las partidas de control de un proyecto, con el mismo estilo de tarjeta

Hoy: la pestaña de partidas de control de un proyecto muestra presupuesto contra gasto con su propio formato.

Se quiere: las partidas de control (las del primer nivel del árbol del proyecto) en las mismas tarjetas del punto 8:
centradas, con un ícono según el tipo de partida (materiales y equipos, mano de obra, subcontratos, gastos generales
del proyecto, otros; del set del punto 9), el nombre con su código chico («PC-02 · Cableado»), el porcentaje usado y
«Quedan / Se pasó por / de S/ …»; al presionar, el mismo panel con su mes a mes, sus imputaciones (con su origen) y sus
hijas (PC-02.01…) como lista. Las partidas siguen siendo un árbol propio de cada proyecto: no comparten catálogo con
los rubros de la empresa, solo el estilo y los íconos.

## 11. Así va Techquk: ¿los gastos generales de los proyectos alcanzan para cubrir la empresa?

Hoy: nadie compara lo que los proyectos cobran como gastos generales con lo que cuesta mantener la empresa (el
presupuesto de la empresa). Un año puede tener proyectos rentables y aun así perder plata como empresa.

Se quiere: en Así va Techquk, una cifra «Cobertura de la empresa»: suma de los gastos generales presupuestados (y los
ejecutados) de los proyectos del año contra lo gastado en el presupuesto de la empresa, en porcentaje («los proyectos
cubren el 78 % de lo que cuesta la empresa»), verde si cubre el 100 % o más, rojo si no cubre (es pérdida, 18.4); con
su «De dónde sale» (19.3) que lista los proyectos y lo que aporta cada uno, y los rubros de la empresa. Entra también
en «Año contra año» (21.3).

## 12. «Traspasar» sale de la botonera de arriba y queda dentro del panel de cada línea

Hoy: Presupuesto de la empresa tiene arriba un botón «Traspasar» que abre un formulario para elegir a ciegas la línea
y el mes de origen, la línea y el mes de destino y el monto, sin ver qué línea necesita plata ni cuál tiene saldo.

Se quiere:
1. Se quita «Traspasar» de la botonera de arriba.
2. En el panel de una línea que se pasó o va justa (95 % o más): «Traspasar a esta línea» (el del punto 8). Abre el
   traspaso con esta línea y el mes en curso ya como destino, y sugiere de dónde sacar: las líneas con más saldo libre
   ese mes, con cuánto tiene cada una; un clic en una la pone como origen.
3. En el panel de una línea con saldo de sobra: «Mover saldo a otra línea», con esta línea como origen.
4. Por dentro, igual que hoy: monto, motivo obligatorio, no saca más de lo que hay en el origen, el total del año no
   cambia, y queda en el historial de las dos líneas (sección «Traspasos» del panel).

## 13. Margen por proyecto: tarjetas livianas y un detalle que explica dónde se fue el margen

Hoy: en «Margen por proyecto» (Así va Techquk, observación 18.6) cada tarjeta lleva barra, borde rojo a la izquierda
en las que pierden, la línea «Vendido S/ … · costo S/ …», el margen en cuatro colores distintos (rojo, ámbar, verde y
la barra azul) y «Se fue en…» en ámbar o rojo; se ve muy cargado. Al presionar, el panel «Del margen presupuestado al
real».

Se quiere (Sebastián lo validó en una maqueta fuera del repositorio; esta descripción manda). La cabecera de la
sección y sus chips quedan como hoy («Costo real S/ … · N proyectos van a perder»; Por proyecto · Por tipo de negocio
· Por entidad · Por año | Van a perder · Bajo la meta · Sobre la meta · En ejecución · Cerrados, con su cantidad).
1. Tarjetas en tres columnas, sin barra, sin borde de color y sin la línea vendido/costo (pasa al detalle):
   - arriba, el código chico en gris y, a la derecha, el estado como chip («En ejecución», azul suave; «Cerrado», gris);
   - el nombre del proyecto en semibold, dos líneas como máximo;
   - la línea de solución y el cliente en una línea gris («Software · Hospital Regional de Valle Norte»);
   - separado por una línea fina, el margen de hoy grande: rojo si es negativo, azul si es positivo pero bajo la meta,
     verde si cumple la meta (observación 21.4); en los que están en ejecución, al lado la flecha (verde si el cierre
     mejora, roja si empeora) y el proyectado chico en azul con «al cierre» (observación 20.3);
   - abajo, «Se fue en PC-01.01 Punto de red Cat 6A certificado · S/ 721k» en una línea gris (o «Cerró sobre la meta»).
2. Al presionar, el panel lateral derecho:
   - Arriba: el código con su estado, el nombre, la línea de solución y el cliente; el margen de hoy grande (con su
     color), la flecha y el proyectado al cierre en azul; y una frase que explica: «Hoy va bien, pero va a cerrar 18
     puntos por debajo de lo presupuestado (22.0 %). Casi todo se va en horas de desarrollo.» (azul si sigue positivo,
     rojo si cierra en negativo).
   - Tres cifras en recuadros: Vendido (sin IGV) · Costo a hoy (con el % de avance) · Costo al cierre (proyectado, en
     azul).
   - «Del margen presupuestado al real», en puntos de margen: una fila por paso, con su nombre, su motivo y monto
     debajo en gris («horas de más · −S/ 248,300»), una barra y su valor a la derecha. La primera fila es el margen
     presupuestado y la última el margen al cierre; en medio, cada partida de control que lo movió, de la que más
     resta a la que más suma. Todas las barras del mismo alto y en la misma escala (el largo, proporcional a los
     puntos): lo que resta, en rojo, se llena de derecha a izquierda; lo que suma y los dos totales, en azul, se llenan
     de izquierda a derecha. El valor de la derecha, en el color de su barra («−10.7», «+0.3», «4.0 %»). Debajo, «Ver
     todas las partidas de control».
   - «Lo aprendido»: las lecciones de casos parecidos que aplican a este proyecto (observación 18.7), con «Ver».
   - Pie fijo (opaco, punto 5): «Abrir proyecto» y «Anotar lo aprendido».

## 14. Lo aprendido: el origen como eje y las causas debajo, según el origen

Hoy: la pantalla Lo aprendido (Techquk) tiene el buscador, dos filas de chips iguales (origen: «Todo el ciclo ·
Proyectos · Oportunidades · Licitaciones · Compras · Postventa»; y causa: las catorce mezcladas en dos líneas) y el
botón «+ Anotar una lección» suelto debajo de los filtros. No se nota cuál filtro manda.

Se quiere (Sebastián lo validó en una maqueta fuera del repositorio; esta descripción manda):
1. Arriba, en una línea: el buscador (ancho) y, a su derecha, el botón «Anotar una lección» (azul de la franja).
2. El origen como control segmentado: una barra de todo el ancho, con fondo de tarjeta, y las seis opciones pegadas,
   cada una con su cantidad («Todo el ciclo 14», «Proyectos 8»…); la elegida, rellena en el azul de la franja con
   texto blanco. Es el filtro principal (observación 18.7).
3. Debajo, las causas, más chicas y discretas (chips con solo borde; el elegido, con fondo azul suave), y solo las del
   origen elegido. Con «Todo el ciclo», agrupadas por tipo en filas, cada una con su etiqueta chica a la izquierda:
   OBRA (Metrado, Plazo, Compras, Subcontrato, Cliente, Cobranza, Otro), COMERCIAL (Precio, Relación con el cliente,
   Requisitos de las bases), COMPRAS (Calidad del material, Entrega atrasada) y POSTVENTA (Falla del equipo). Al
   cambiar de origen, la causa elegida se limpia. Cada causa con su cantidad.
4. Una línea gris: «14 lecciones · las más usadas primero» (o «· causa: Precio» si hay una elegida); las tarjetas,
   ordenadas de la más usada a la menos usada.
5. Tarjetas en dos columnas, como hoy, sin borde: la causa como chip arriba a la izquierda y «usada N veces» a la
   derecha; el título en negrita; qué hacer la próxima vez; y abajo, separado por una línea fina, el origen y de dónde
   salió en una línea gris («Proyecto · PRY-2024-0001 · Videovigilancia y centro de monitoreo de Valle Norte»).
6. Con páginas, no una lista que crece sin fin: 8 tarjetas por página (cuatro filas de dos). Abajo, a la izquierda
   «Mostrando 1–8 de 14» y a la derecha «‹ Anterior · 1 · 2 · Siguiente ›» (la página actual rellena en azul;
   Anterior y Siguiente apagados en la primera y la última). Cambiar el origen, la causa o la búsqueda vuelve a la
   página 1. La página queda en la URL (`?pagina=`).
7. Regla para `docs/convenciones/interfaz.md`: toda lista de tarjetas del sistema se pagina igual (mismo componente,
   mismo pie), con un tamaño de página que llene la pantalla sin pasar de unas cuatro filas; nunca una lista
   infinita. La sesión aplica el componente donde hoy hay tarjetas sin paginar y lo lista en la decisión.

## 15. Reglas del negocio: una sola vista, en frases, con buscador y páginas

Hoy (MV-145): la caja Reglas del negocio tiene un menú a la izquierda («En frases · Aprobaciones · Parámetros del
negocio») y, a la vez, chips por tema arriba (Todas · Aprobaciones · Márgenes · Caja · Alertas · Personal): dos
navegaciones, «Aprobaciones» repetida, y las tablas técnicas repiten lo que ya dicen las frases. Arriba de las reglas
aparece «Lo que Gerencia fija cada año» (presupuesto y metas, «2026: fijado · 2027: falta»), que no es una regla sino
una tarea pendiente. «En frases» nombra la forma, no el contenido, y confunde.

Se quiere (Sebastián lo validó en una maqueta fuera del repositorio; esta descripción manda):
1. Se quita el menú de la izquierda: una sola vista, centrada, con las reglas en frases.
2. «Lo que Gerencia fija cada año» deja de ser un bloque de reglas: arriba, un aviso chico (fondo azul suave, ícono de
   calendario) solo cuando falta algo: «Falta fijar para 2027: el presupuesto de la empresa y las metas del año», cada
   uno como enlace a su caja, y a la derecha «2026: todo fijado». Si no falta nada, no aparece.
3. Un buscador («Buscar una regla: margen, orden de compra, saldo, SCTR…») que busca en el tema, la frase y lo que
   afecta hoy.
4. Los chips por tema, como hoy, con su cantidad; a la derecha, discreto y en gris, «Ver como tabla», que abre las
   tablas técnicas de hoy (aprobaciones y parámetros), solo para quien administra el sistema.
5. Cada regla en su tarjeta: el tema chico en mayúsculas arriba; la frase grande (18 px) con sus valores en azul de la
   franja y negrita («Una cotización con margen menor a 12 % necesita la aprobación de Gerencia.»); debajo, a cuántas
   cosas afecta hoy («Hoy 2 cotizaciones abiertas necesitan aprobación.»; en gris si hoy no afecta a nada); y al pie,
   separado por una línea fina, quién la cambió, cuándo, el valor anterior y el motivo, con «Historial · N» y
   «Cambiar» a la derecha. «Cambiar» sigue mostrando antes de guardar qué va a cambiar.
6. Con páginas (regla del punto 14): 4 reglas por página, «Mostrando 1–4 de 6 reglas» y «‹ Anterior · 1 · 2 ·
   Siguiente ›»; buscar o cambiar de tema vuelve a la página 1.
