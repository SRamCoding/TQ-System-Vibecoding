# Observaciones 19 (decimonovena tanda)

Pedido de Sebastián, desde el 2026-12-10. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. El proceso «Personas» pasa a llamarse «Recursos humanos»

Hoy: el proceso se llama «Personas» y se confunde con «Personas y empresas» de Directorio y catálogos.

Se quiere: el proceso se llama «Recursos humanos» (`Proceso::Personas` y su título grande, «RECURSOS HUMANOS»). Solo
cambia el nombre: sus cajas, rutas, permisos, color de franja y lema («La gente correcta en cada obra.») quedan
igual. Nombre completo, sin sigla, como los demás procesos.

## 2. «Fichas laborales» se parte en dos cajas: «Personal» y «Remuneraciones»

Hoy (tras la observación 18.2): una caja «Fichas laborales» con dos pestañas, «Colaboradores» y «Pagos del mes».

Se quiere: cada pestaña pasa a ser una caja propia del proceso, sin pestañas dentro. «Colaboradores» pasa a ser la
caja «Personal» (las tarjetas, sus filtros y su panel, tal como quedaron en la 18.2) y «Pagos del mes» la caja
«Remuneraciones» (la planilla; «planilla» ya es un vínculo de la persona y confundía, y «Pagos del mes» se
confundiría con los pagos de Tesorería). Orden de las cajas, el del flujo: Demanda y selección · Personal ·
Remuneraciones. Remuneraciones se oculta entera a quien no tiene el permiso de planilla. Las rutas de hoy redirigen a
las cajas nuevas; permisos, iguales. El panel de cada persona se sigue llamando ficha laboral, con su sección Pagos.

## 3. Toda tarjeta de cifra abre su detalle, en todo el sistema

Hoy: solo las cifras de «Así va Techquk» (y las metas) abren su «De dónde sale» al presionarlas
(`mountAction('deDondeSale')`). Las de Oportunidades (Embudo abierto, Ponderado, Cierran este mes, Atascadas, Cierre
estimado vencido) y las de otras pantallas no hacen nada.

Se quiere: cada tarjeta que muestra un dato se puede presionar y abre el mismo panel lateral «De dónde sale», con:
1. Cómo se calcula, en palabras simples («Suma del monto de las oportunidades abiertas», «Cada monto por la
   probabilidad de su etapa»).
2. La lista de lo que la compone (por ejemplo, las 9 oportunidades atascadas con su monto, etapa y días que llevan);
   al presionar una, se abre su ficha.
3. «Ver en la lista», cuando la pantalla tiene una lista debajo: aplica el filtro equivalente y cierra el panel.
Alcance: todas las tarjetas de cifras del sistema (Mien, Oportunidades, Contratos, Personal, Presupuesto de la
empresa, Compras…); la sesión hace el barrido y lista en la decisión cuáles cambió. La tarjeta muestra que se puede
presionar (puntero y realce al pasar el mouse). Regla para `docs/convenciones/interfaz.md`: una cifra nueva siempre
trae su detalle.

## 4. Oportunidades › Resultados, más elegante; y el estilo como regla de las pantallas de resultados

Hoy: la pestaña Resultados de Oportunidades muestra bien lo que hace falta, pero se ve pesada: cada tarjeta con borde
y una raya bajo el título; título y número con casi el mismo peso; montos con formatos distintos («S/ 6.4M», «S/
2.85M»); la dona en cuatro colores saturados (rojo, ámbar, azul, verde; el rojo de «Precio» además choca con la
observación 18.4); la tarjeta de metas medio vacía abajo, con una barra de cada color; el pronóstico con barras anchas
y achatadas y las claras casi invisibles; una raya por fila en la tabla de competidores; la mascota encima de
«Cierre estimado vencido» y de una barra de metas.

Se quiere (Sebastián lo validó en una maqueta fuera del repositorio; esta descripción manda):
1. Tarjetas sin borde ni raya interna: fondo blanco (en oscuro, el de las tarjetas), radio 16 px, una sombra muy
   suave, más separación entre ellas (unos 14 px) y más relleno dentro (22–24 px).
2. Cifras: el título chico (12 px) y gris; el número grande (26 px, semibold, cifras tabulares); la nota debajo, chica
   y gris. Todos los montos con el mismo formato: «S/ 6.40 M», «S/ 2.85 M», «S/ 685k». Las de aviso (Atascadas, Cierre
   vencido) solo con el número en ámbar.
3. Periodo: Este mes · Trimestre · Año como un control segmentado (una píldora con fondo suave y la opción elegida en
   blanco con el texto en el color de la franja), con «4.º trimestre 2026» al lado; «Metas» como enlace con su ícono.
4. «¿Por qué perdemos?»: dona de anillo delgado en tonos de un solo color, el de la franja, del más intenso al más
   suave según el peso; el total al centro («7» y debajo «S/ 685k»); leyenda con puntos, motivo, cantidad y monto en
   gris, y el porcentaje a la derecha. Debajo, «Contra quién perdemos» con una sola línea fina bajo el encabezado y sin
   rayas entre filas; la columna se llama «Precio frente al nuestro» y dice en palabras «10.2 % más barato» (ámbar),
   «4.5 % más caro» (gris), «sin dato».
5. «Metas del trimestre»: subtítulo «Ganado contra meta · la marca es la meta»; por persona, sus iniciales en un
   círculo suave del color de la franja, el nombre, «S/ 25k de S/ 46k» y una barra delgada (6 px) con una marca fina
   donde está la meta (la escala llega a 120 % de la meta, así quien la pasa se ve); ámbar si falta, verde si cumplió
   (observación 18.4), y debajo «54 % · faltan S/ 21k» o «119 % · meta cumplida». Al pie, el resumen del equipo
   («Equipo comercial · S/ 1.83 M de S/ 1.68 M · 109 % de la meta»), que equilibra la tarjeta con su vecina; las dos
   tarjetas, del mismo alto.
6. «Pronóstico de cierres»: barras angostas (unos 34 px) redondeadas arriba; lo ponderado relleno en el color de la
   franja y «si se ganara todo» como contorno claro del mismo color; encima de cada barra el monto ponderado y debajo,
   en gris, «de <total>»; un mes sin cierres dice «sin cierres»; solo una línea base; la leyenda con un cuadrito
   relleno y uno en contorno.
7. La mascota nunca encima del contenido (regla vigente de `interfaz.md`): un lugar fijo que no tape cifras ni
   gráficos.
8. Regla para `docs/convenciones/interfaz.md`: este estilo (tarjetas sin borde ni raya interna, título chico y
   número grande, gráficos en tonos de la franja y no en colores sueltos, tablas sin rayas entre filas) vale para
   todas las pantallas de resultados y tableros del sistema; la sesión las barre y lista en la decisión cuáles cambió.

## 5. El ámbar se distingue del rojo, en todo el sistema

Hoy: la observación 18.4 ya está construida (en Metas del año, «Ventas del año» con 57 % de la meta cuando lo
esperado es 95 % sale con tono `ambar`, `MetasEmpresa`), pero el ámbar de las pantallas de gerencia es `#B45309`
(`--g-ambar`, `filament/gerencia/estilos.blade.php`), un naranja oscuro casi igual al coral `#C2532F`: en pantalla
se lee como rojo y la regla no se nota. Lo mismo con «Atascadas» y «Cierre estimado vencido» en Oportunidades.

Se quiere: un ámbar que se vea ámbar (dorado oscuro, no naranja) y que se diferencie del coral a simple vista y
también en luminosidad (no solo en tono): texto en modo claro del orden de `#946200` y barra del orden de `#D69A1E`;
en oscuro, un dorado claro del orden de `#F2C25B`; contraste AA del texto contra su fondo. Unificar en un solo lugar
todas las variables de ámbar del sistema (`--g-ambar`, `--fz-ambar`, `--pos-ambar`, `--cc-*` y las demás) para que
no quede ninguna pantalla con el naranja de hoy; una prueba que vigile que ámbar y coral no se acerquen.

## 6. La barra del margen parte del centro también en Metas del año

Hoy: la observación 18.3 (barra que parte del centro, roja a la izquierda del 0 y verde a la derecha) se aplicó en
Mien, Así va Techquk y Margen por proyecto, pero en Metas del año la tarjeta «Margen al cierre» (−15.1 %) y las metas
por tipo de negocio o sede de margen (Videovigilancia, −8.9 %) siguen con la barra que arranca en el extremo izquierdo
(`MetasEmpresa`: `barra = max(0, …)`), y se ven casi vacías.

Se quiere: la misma barra del 18.3 en toda tarjeta o meta de margen del sistema, sin excepción: el 0 en el medio,
negativo hacia la izquierda en rojo, positivo hacia la derecha en verde (o ámbar si está bajo la meta, 18.4), la meta
como marca fina, escala simétrica (el mayor entre el doble de la meta y el valor). Un solo componente para todas, para
que una pantalla nueva no vuelva a la barra de antes; la sesión lista en la decisión dónde la cambió.

## 7. Las familias de producto se ven y se administran en el Catálogo de productos

Hoy: no hay dónde ver ni administrar las familias. Solo aparecen como agrupación de la lista del catálogo (una familia
sin productos no se ve) y en el selector «Familia» del formulario de un ítem (solo las subfamilias). No hay filtro
por familia (el único filtro es «Ver») ni forma de crear, renombrar o desactivar una; las que existen vienen del
`DemoSeeder`.

Se quiere, dentro de la caja Catálogo de productos (no en Listas: la familia es la forma de ordenar el catálogo y la
administra quien administra los productos):
1. Un filtro por familia arriba de la lista, a la vista: un selector en árbol (familia › subfamilia); elegir una
   familia incluye sus subfamilias.
2. Un botón «Familias» (solo con el permiso de gestionar el catálogo) que abre en el panel lateral el árbol completo,
   con cuántos ítems activos tiene cada una, también las que no tienen ninguno. Ahí se crea una familia o una
   subfamilia, se renombra, se ordena y se desactiva. Una familia con ítems no se borra: se desactiva; desactivada ya
   no se ofrece en el selector del formulario y sus ítems la siguen mostrando. Cada acción, registrada como las demás
   (con su permiso y su servicio, regla 7).
3. En el formulario de un ítem, junto al selector «Familia», «Crear subfamilia» para no salir del alta.
