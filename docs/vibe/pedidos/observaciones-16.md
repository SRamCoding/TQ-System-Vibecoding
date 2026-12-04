# Observaciones 16 (decimosexta tanda)

Pedido de Sebastián, desde el 2026-12-03. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. Mien anclada es pantalla compartida, también al cambiar de módulo

Hoy (MV-135): al anclar Mien, en la primera carga la app se acomoda a la izquierda; pero al cambiar de módulo, la
columna queda encima del contenido (se superpone). La columna se conserva entre pantallas (x-persist
«tq-columna-mien»), pero el espacio se reserva con la clase tq-mien-anclado en <html>, que pone un script en el
<head> (columna-mien-arranque.blade.php). Lo más probable: al navegar con wire:navigate, la clase de <html> se pierde
y el script del <head> no vuelve a correr (es el mismo), así que nada reserva el espacio. Confírmalo antes de
arreglar.

Se quiere: que la columna anclada actúe siempre como pantalla compartida, nunca encima:
- La reserva del espacio se vuelve a aplicar después de cada navegación (en livewire:navigated y al montar la
  columna, según sus preferencias guardadas), o mejor, que dependa de algo que la navegación no borra.
- Todo lo que hoy se pega al borde derecho de la ventana respeta el ancho de la columna: la barra de arriba (la
  campana, el buscador, el avatar), los paneles deslizantes de las tarjetas, las ventanas de acciones, los avisos, el
  muelle, el chat del asistente y cualquier position: fixed; right: 0. Los paneles deslizantes salen desde el borde
  izquierdo de la columna, no desde el borde de la ventana.
- Al anclar, desanclar, plegar o ensanchar, el contenido se acomoda con una transición suave, sin saltos, y las
  tablas y tarjetas se reacomodan al nuevo ancho (sin barra de desplazamiento horizontal).
- Prueba obligada: anclar, recorrer al menos cinco módulos distintos (Mien, Oportunidades, Gerencia de proyectos,
  Finanzas, Personas), abrir un panel deslizante y una ventana en cada uno, recargar, plegar y desplegar: en ninguna
  la columna tapa algo.

Alcance: plataforma (núcleo, diseño general) y ficha de Mien.

## 2. Techquk: el proceso de Gerencia, ordenado y con estilo

Hoy: el proceso Techquk tiene cuatro cajas que son tablas planas: ¿Cuánto se ganó? (Finanzas/Resultados: una fila por
proyecto con vendido, facturado, costo real y margen), Presupuesto de la empresa (grilla sede × rubro × 12 meses con
botones arriba), Lo aprendido (Cierre/LoAprendido: proyectos cerrados con margen, dónde se pasó y la lección en texto
libre) y Reglas del negocio (parámetros). No se ve cómo va la empresa ni por qué se gana o se pierde.

Se quiere: que Techquk sea el lugar de Gerencia para ver la empresa entera y decidir (Mien es «lo mío de hoy»;
Techquk es «la empresa»), con el lenguaje visual de la app: cifras arriba, chips con su cantidad, tarjetas, panel
deslizante al clic, colores que dicen bien o mal (coral malo, ámbar de cuidado, verde bueno, el resto en el color
normal del texto; el dorado nunca en cifras), toda cifra con su «De dónde sale» al tocarla. Claro y oscuro. Cinco
cajas: ¿Cuánto se ganó?, Metas del año (nueva), Presupuesto de la empresa, Lo aprendido, Reglas del negocio.

2.1 Portada del proceso «Así va Techquk · 2026»: las cinco cajas arriba, y debajo:
- Cuatro cifras del año, cada una con una barra fina y una nota: Vendido (S/ y % de la meta de ventas), Facturado
  (% de lo vendido), Cobrado (y lo que lleva más de 60 días por cobrar, en ámbar), Margen real (contra la meta de
  margen; ámbar si está bajo la meta, coral si es negativo, con borde de tarjeta del mismo color).
- «La caja de los próximos 6 meses»: barras de ingresos (verde agua) y egresos (coral suave) por mes, lo proyectado
  más tenue, la línea del saldo, y el mes en que el saldo queda bajo el colchón marcado con un punto coral y una frase
  («En abril el saldo queda bajo el colchón de S/ 50 k»; el colchón es una regla del negocio).
- «Lo que viene»: oportunidades ponderadas por su probabilidad (S/), licitaciones en evaluación, contratos por firmar,
  cartas fianza por vencer (ámbar si hay). Cada línea lleva a su pantalla.

2.2 ¿Cuánto se ganó?
- Arriba: Vendido del año, Costo real, Margen real, Proyectos en pérdida (coral).
- Chips de vista: Por proyecto (por defecto), Por tipo de negocio, Por entidad, Por año. Chips de filtro: Pierde
  dinero (coral, con su cantidad), Bajo la meta, Sobre la meta, En ejecución, Cerrados.
- Por proyecto: tarjetas en dos columnas. Cada una: código y nombre, margen real a la derecha en su color, una barra
  de costo real sobre lo vendido, «Vendido S/ … · costo S/ …» y, si pierde o está bajo la meta, una línea «Se fue en:
  …» con la causa más grande (la partida que más se pasó, la penalidad o los gastos generales). Orden: los que
  pierden primero.
- Por tipo de negocio / entidad / año: una barra por grupo con su margen ponderado por monto (software, obra civil,
  CCTV, redes y cableado…; gobierno regional, municipalidad, privado…), en su color; clic filtra las tarjetas. El
  tipo de negocio sale de la categoría del proyecto u oportunidad (si no existe, agregarla como catálogo con «Otro»).
- Clic en una tarjeta: panel deslizante «Del margen presupuestado al real»: tres cifras (presupuestado, real hoy,
  diferencia en S/), y «Dónde se fue el margen»: cada causa en una fila con su monto (partidas que se pasaron en
  coral, ahorros en verde, penalidad, gastos generales, adendas), con una barra proporcional, ordenadas por tamaño; al
  pie la cuenta completa en una línea. Botones: «Abrir el proyecto» y «Anotar lo aprendido» (abre el formulario de
  lección ya ligado al proyecto y a la causa).

2.3 Metas del año (caja nueva): Gerencia fija por año la meta de ventas (S/), de margen (%), de cobranza (días o % a
tiempo) y, si quiere, por tipo de negocio y por sede. Tarjetas con el avance de cada meta contra lo esperado a la
fecha. Las metas alimentan las barras de la portada y los chips «Bajo/Sobre la meta». Solo Gerencia las edita; queda
el historial de cambios.

2.4 Presupuesto de la empresa:
- Arriba: Presupuesto del año, Gastado a la fecha (con «89 % · lo esperado 92 %»), el mes actual (gastado de su
  presupuesto), Rubros pasados (coral). Botones «Registrar gasto directo» y «Traspasar» arriba a la derecha;
  «Aprobar» donde corresponda.
- Chips por sede (Todas, Chiclayo, Lima…) y «Pasados».
- Una tarjeta por rubro y sede en tres columnas: nombre, sede, una etiqueta con el % usado (coral si pasó el 100 %,
  ámbar desde el 95 %, gris si no), una barra y «S/ gastado de S/ presupuestado». Clic: panel con los meses del rubro
  (barras mensuales de presupuesto contra gasto), sus gastos directos y sus traspasos.
- «Ver como grilla de 12 meses» deja la vista de hoy como alternativa.

2.5 Lo aprendido:
- Cada lección deja de ser texto suelto: tiene título corto, la causa elegida de un catálogo (Metrado, Plazo,
  Compras, Subcontrato, Cliente, Cobranza, Otro con texto), qué hacer la próxima vez, el proyecto y su tipo de negocio
  y entidad. Se crea al cerrar un proyecto o desde el panel de 2.2.
- Pantalla: buscador grande, chips por causa con su cantidad, tarjetas en dos columnas (causa, «usada N veces»,
  título en negrita, qué hacer, proyectos de origen).
- Lo importante: aparece cuando hace falta. Al presupuestar o cotizar algo parecido (mismo tipo de negocio y tipo de
  entidad, o partidas parecidas), un aviso con borde dorado y foco: «Lo aprendido en 2 obras parecidas» con la lección
  más útil en una frase y los botones «Ver» y «No aplica». La IA sugiere cuáles se parecen; la persona decide. Cada vez
  que alguien la abre, sube su «usada N veces»; «No aplica» se guarda para mejorar la sugerencia.

2.6 Reglas del negocio:
- Cada regla escrita como una frase en lenguaje humano, con sus valores resaltados en azul: «Una cotización con margen
  menor a 12 % necesita la aprobación de Gerencia.» «Una orden de compra mayor a S/ 20,000 la aprueba el jefe de
  proyecto; mayor a S/ 80,000, también Gerencia.» «Avisar a Tesorería cuando el saldo proyectado de un mes baje de
  S/ 50,000.»
- Chips por tema (Aprobaciones, Márgenes, Caja, Alertas, Personal…). Debajo de cada regla: quién la cambió, cuándo, el
  valor anterior y a cuántas cosas abiertas afecta hoy. Botón «Cambiar»: muestra antes de guardar qué va a cambiar
  («2 cotizaciones abiertas pasarían a necesitar aprobación»). Historial completo.

Datos de demo: dos proyectos en pérdida con sus causas (una partida que se pasó mucho, gastos generales), varios con
márgenes distintos en al menos cuatro tipos de negocio, metas del año cargadas, un mes de caja bajo el colchón, dos
rubros del presupuesto pasados y uno por llegar, seis lecciones en al menos cuatro causas con una que aparezca al
cotizar algo parecido, y tres reglas con historial de cambios.

Alcance: fichas de Resultados, Presupuesto de la empresa, Cierre (lo aprendido), Reglas del negocio; navegación
(Proceso::cajas() de Techquk, caja nueva Metas del año); IA (sugerencia de lecciones, con el patrón «la IA sugiere +
una persona decide»).

## 3. «Así va Techquk» es una caja más, la primera

Hoy: el resumen «Así va Techquk» (cifras del año, la caja de los próximos meses, lo que viene) vive en la portada del
proceso; al entrar a cualquier caja (¿Cuánto se ganó?, Metas, Presupuesto, Lo aprendido, Reglas) la barra del proceso
solo muestra esas cinco y no hay cómo volver al resumen sin salir del proceso.
Se quiere: «Así va Techquk» como caja propia, la primera de la barra del proceso (ícono de pulso o de tablero), con su
ruta; se marca cuando se está en ella y siempre se puede volver con un clic desde cualquier caja del proceso. Al entrar
al proceso Techquk se abre esa caja por defecto. La portada deja de tener un contenido distinto al de las cajas.
Regla: todo proceso cuya portada tenga contenido propio lo pasa a una caja, para que nunca se pierda al navegar
(revisar los demás procesos).
Alcance: navegación (Proceso::cajas() de Techquk) y ficha de Resultados.

## 4. Regla de todo el sistema: cada número importante dice de dónde sale, con números

Se quiere (regla permanente de Sebastián): en todo el sistema, cada número importante (cifras de arriba de cada
pantalla, totales, porcentajes, márgenes, saldos, avances, contadores de Mien, del globo, de las portadas, de las
tarjetas) se puede tocar y abre una nube «De dónde sale» que lo explica con números y datos, no con texto:
1. La cuenta con los valores de hoy, en una línea, como ecuación: «( 2,410,300 − 2,170,900 − 3,800 ) ÷ 2,410,300 =
   9.8 %».
2. Cada término en su fila: el nombre, el monto y de dónde viene (módulo y cuántos registros: «Facturación · 38
   facturas de 9 proyectos», «Compras S/ 1,512,400 · Tareo S/ 381,200 · Subcontratos S/ 277,300»), con enlace a esos
   registros ya filtrados.
3. El desglose que forma el número (por proyecto, por partida, por persona, por mes…, lo que corresponda), los más
   grandes primero, con «+ N más».
4. El alcance en una línea chica: qué entra y qué no (periodo, filtros, «sin internos», «sin IGV»), contra qué se
   compara (la meta y de dónde sale) y a qué hora se calculó.
- Nube pegada a la cifra (o panel al costado si el desglose es largo); Esc cierra. Montos con cifras alineadas.
- Los números de la nube son siempre los valores reales del sistema en ese momento y cuadran siempre con la cifra
  (salen del mismo cálculo, no de otro); si un término es estimado o proyectado, lo dice con una etiqueta
  «proyectado».
- Una pieza de la plataforma: cada cálculo devuelve su cifra y su desglose (términos, origen, filas, alcance), y la
  nube es un solo componente para toda la app. Lo que ya tiene «De dónde sale» en texto (Mien, Así va Techquk) pasa a
  este formato. Regla escrita en ARCHITECTURE.md: ninguna cifra importante nueva se muestra sin su desglose.
Alcance: plataforma (núcleo, componente único) y todas las pantallas con cifras.

## 5. «Así va Techquk» y «¿Cuánto se ganó?»: tres cálculos que hoy engañan

Hoy (MV-138, AsiVaTechquk):
- Vendido suma la venta presupuestada de «los proyectos del año» (en ejecución hoy o iniciados en el año): un contrato
  firmado en 2025 que sigue en ejecución cuenta toda su venta en 2026.
- Facturado va sin IGV y Cobrado con IGV: comparados, parece que se cobró más de lo facturado.
- Margen real = (facturado − penalidades − costo real) ÷ facturado, también en proyectos en marcha: el costo de lo ya
  hecho y aún no facturado (se valoriza el mes siguiente) hace que un proyecto sano salga en rojo.
Se quiere:
1. Vendido del año = contratos firmados en el año (fecha de firma o de buena pro), sin IGV.
2. Facturado y cobrado en la misma base, sin IGV; el IGV se puede ver en la nube de cada uno.
3. Margen en dos tiempos, juntos en una sola cifra (decisión de Sebastián):
   - Proyectos en marcha: «Hoy 6.2 % → al terminar 11.5 %».
     - Hoy = margen real a la fecha sobre lo avanzado: (valorizado a la fecha − costo real − penalidades) ÷ valorizado
       a la fecha. Ya no se compara con lo facturado.
     - Al terminar (proyectado) = (venta vigente − costo real a la fecha − costo por gastar − penalidades
       proyectadas) ÷ venta vigente; el costo por gastar sale de lo presupuestado que falta por ejecutar en cada
       partida (o lo comprometido si ya lo supera). Etiqueta «proyectado».
     - Color por el valor al terminar (coral si negativo, ámbar si bajo la meta, verde si la alcanza) y una flecha que
       dice si va mejorando (al terminar mayor que hoy) o empeorando.
   - Proyectos terminados: un solo número, el margen real final (sobre lo facturado).
   - En el año (Así va Techquk): «Hoy 9.8 % → al cierre del año 12.4 %»; la nube (punto 4) separa cuánto viene de
     proyectos terminados (real) y cuánto de los que están en marcha (hoy y proyectado), con la cuenta de cada uno.
   - Lo mismo en «¿Cuánto se ganó?» (tarjetas, chips «Van a perder» / «Bajo la meta» por el valor al terminar, la
     cifra «Van a perder» arriba, y el panel «Del margen presupuestado al real») y en las cifras de Mien con margen.
Datos de demo: un proyecto en marcha con costo adelantado a su facturación que hoy salía en rojo y con esto sale
sano; uno en marcha que de verdad va a perder; un contrato firmado en 2025 en ejecución que ya no suma en «Vendido
2026».
Alcance: fichas de Resultados y de la portada Techquk; Mien (cifras de margen).

## 6. «La caja de los próximos 6 meses» como una cuenta, no como un gráfico mezclado

Hoy (MV-138, portada.blade.php): un solo gráfico mezcla barras verdes (lo que entra), barras rosadas (lo que sale),
una línea con puntos (lo que queda) y una línea punteada (el colchón). No se entiende.
Se quiere:
- Arriba, en una línea: «hoy en el banco S/ 182 k · colchón S/ 50 k» y, si algún mes queda corto, una frase que lo
  dice directo en coral: «En abril te quedarías con S/ 38 k: S/ 12 k menos que el colchón».
- Seis columnas, una por mes (este y los cinco que siguen), cada una como una cuenta: Entra + 240 k (verde oscuro),
  Sale − 190 k (coral oscuro), una rayita, Queda 232 k (más grande). «Queda» = lo del banco al empezar el mes + entra −
  sale. El mes bajo el colchón: tarjeta con fondo y borde coral suave y su «Queda» en coral; el que queda a menos del
  doble del colchón, su «Queda» en ámbar. Montos con cifras alineadas.
- Debajo, una línea delgada de apoyo con lo que queda cada mes contra la línea punteada del colchón (rotulada
  «colchón 50 k»), el punto del mes corto en coral. Sin barras.
- Clic en un mes: la nube «De dónde sale» (punto 4) con las facturas que entran (cliente, número, vencimiento, monto)
  y los pagos que salen (proveedores, planilla, servicios), cada lista con su total, y la cuenta del mes. Nota chica:
  «Toca un mes para ver qué entra y qué sale». Lo que aún no tiene factura se marca «proyectado».
Alcance: ficha de la portada Techquk (y Caja y bancos de Finanzas, si muestra el mismo gráfico).

## 7. Un enlace lleva justo a lo que nombra, no a una lista general

Hoy: en «Así va Techquk · Lo que viene», tocar «Cartas fianza por vencer» lleva a /contratos, la lista general, porque
las cartas fianza viven dentro de cada contrato (GarantiasRelationManager). Hay que buscarlas a mano.
Se quiere:
- Tocar «Cartas fianza por vencer» abre la nube «De dónde sale» (punto 4) con cada carta que vence en 30 días:
  contrato y entidad, tipo (fiel cumplimiento, adelanto…), banco, monto, vence en N días (coral si faltan 7 o menos) y
  su acción («Renovar» o «Ver»). Cada fila lleva al contrato abierto en su sección de garantías con esa carta
  resaltada. Si solo hay una, el clic va directo ahí.
- Lo mismo con las otras líneas de «Lo que viene»: Oportunidades ponderadas → Oportunidades filtradas por las
  abiertas; Licitaciones en evaluación → las presentadas; Contratos por firmar → los contratos en borrador.
- Regla para todo el sistema: todo enlace que sale de una cifra, una alerta o un pendiente lleva a lo que nombra, ya
  filtrado o abierto en su sección, nunca a la lista general del módulo; y la URL guarda ese filtro. Escrito en
  ARCHITECTURE.md. Revisar los enlaces de Mien, del globo, de «A vigilar» y de las portadas.
Alcance: portada Techquk, ficha de Contratos (abrir en garantías con una carta resaltada) y plataforma.

## 8. Lo que sale de una cifra, una nube, una alerta o un pendiente se abre en otra pestaña

Se quiere (amplía el punto 15.3, que lo pedía solo para Mien): todo enlace que sale de una cifra, de una nube «De
dónde sale», de una alerta («A vigilar», avisos) o de un pendiente se abre siempre en una pestaña nueva, en Mien, en
«Así va Techquk», en las portadas de los procesos y en cualquier tablero; la pantalla de los números queda abierta.
Junto con el punto 7: la pestaña nueva abre ya filtrada o en su sección.
- No cambia: la navegación normal (barra lateral, cajas de los procesos, pestañas internas, ir de una lista a su
  ficha) sigue en la misma pestaña, con Ctrl + clic para otra pestaña (15.3). Las acciones que se resuelven ahí mismo
  (Aprobar, Programar, abrir una nube o un panel) no abren nada.
- Esos enlaces llevan un ícono chico de «abre aparte» al pasar el mouse, para que no sorprenda.
- Regla de la plataforma, escrita en ARCHITECTURE.md junto a la de 15.3.
Alcance: plataforma y todas las pantallas con cifras, nubes, alertas o pendientes.

## 9. «Así va Techquk»: notas cortas debajo de cada cifra

Hoy: las notas debajo de las cifras mezclan varios datos y no se entienden: «85 % de la meta de S/ 4.50 M · lo
esperado a hoy 93 %», «S/ 615 k lleva más de 60 días por cobrar».
Se quiere (Sebastián): notas de una sola idea:
- Vendido: solo «85 % de la meta». (La meta en soles y lo esperado a la fecha quedan en su nube.)
- Cobrado: solo «Falta cobrar S/ 830 k» (lo facturado que aún no se cobra, sin IGV, punto 5). Lo que lleva más de 60
  días queda en su nube.
- Facturado sigue con «77 % de lo vendido» y Margen con lo del punto 5 («hoy → al terminar»).
- Regla para las cifras de las portadas y de Mien: la nota de abajo es una sola idea corta; el resto, en la nube.
Alcance: ficha de la portada Techquk.

## 10. Fin de año: el sistema le pide a Gerencia fijar las metas del año siguiente

Hoy: las metas del año (ventas, margen, días de cobro) las fija Gerencia en «Metas del año», pero nada se lo
recuerda; si no las fija, las portadas quedan sin meta.
Se quiere: que al acercarse el fin de año el sistema se lo pida como un pendiente de Mien (punto 14.1, registro de
pendientes), a quien tenga el permiso de fijar metas:
- Desde el 15 de noviembre: pendiente «Para saber» en Mien de Gerencia: «Fija las metas de 2027» con su acción
  «Fijar metas». Pasa a «Esta semana» desde el 15 de diciembre y a «Urgente» si llega el 1 de enero sin metas (y
  entonces también un aviso en la campana). Sale solo cuando las metas del año siguiente están fijadas.
- La pantalla para fijarlas (Metas del año, en pestaña nueva, punto 8) viene con una sugerencia para cada meta, que
  el gerente acepta o cambia: ventas = lo vendido este año ajustado por lo que hay en camino; margen = el margen real
  de este año y la meta anterior; días de cobro = el promedio real de este año. Cada sugerencia con su «De dónde
  sale» (punto 4). Al guardar, queda en el historial de cambios con el motivo «Metas del año».
- Lo mismo para lo demás que se fija una vez al año (por ejemplo, el Presupuesto de la empresa del año siguiente):
  cada uno su pendiente de fin de año, en la misma lógica. La lista de «cosas que Gerencia fija cada año» queda en un
  solo lugar (Reglas del negocio) para que no se escape ninguna.
Alcance: ficha de Metas del año y del Presupuesto de la empresa; Mien (pendientes de fin de año).

## 11. «Así va Techquk» en medio de las cajas

Hoy (MV-139): «Así va Techquk» es la primera caja de la barra del proceso.
Se quiere: que vaya en medio, como el centro del proceso. Orden: ¿Cuánto se ganó? · Metas del año · Así va Techquk ·
Presupuesto de la empresa · Lo aprendido · Reglas del negocio. Sigue abriéndose por defecto al entrar al proceso. Si
la barra se parte en dos filas en pantallas angostas, «Así va Techquk» queda al centro de la primera.
Alcance: navegación (Proceso::cajas() de Techquk).
