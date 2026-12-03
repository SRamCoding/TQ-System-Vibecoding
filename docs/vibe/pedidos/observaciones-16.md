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
