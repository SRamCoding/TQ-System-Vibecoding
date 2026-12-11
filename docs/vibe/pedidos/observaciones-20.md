# Observaciones 20 (vigésima tanda)

Pedido de Sebastián, desde el 2026-12-11. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. Los avisos de una tarjeta van en una cinta diagonal sobre su portada, en todo el sistema

Hoy: en Proyectos, arriba a la derecha de la portada de cada tarjeta hay una pastilla chica «● Costo» con un punto del
color de su semáforo (`portada/index.blade.php`, `tq-pp-sem`); aunque el proyecto esté mal, casi no se nota. Las
opciones del filtro «Salud» (`RegistroFiltrosSalud`) tienen su punto rojo o naranja: «Costo en riesgo» y «Plazo
vencido» (rojo, `danger`), «Con partidas excedidas» y «Jefe inactivo» (naranja, `warning`).

Se quiere:
1. Cuando una tarjeta cae en una de esas condiciones, su portada lleva una cinta en diagonal que la cruza por el
   medio, como un sello, con el nombre de la condición en mayúsculas y bien legible: «COSTO EN RIESGO», «PLAZO
   VENCIDO», «PARTIDAS EXCEDIDAS», «JEFE INACTIVO». Roja (coral) con texto blanco para las rojas; naranja (el ámbar de
   la observación 19.5) para las naranjas, con el texto en el color que dé contraste AA.
2. Si tiene más de una, aparecen todas: una cinta por condición, paralelas y juntas en diagonal, la más grave arriba
   (rojas antes que naranjas). Hasta tres a la vista; si hay más, la última dice «+N más».
   Con dos o tres, cada cinta usa una frase corta y representativa en lugar del nombre completo, para que alcance en el
   ancho de la portada sin cortarse: «SOBRECOSTO» (costo en riesgo), «VENCIDO» (plazo vencido), «EXCEDIDO»
   (partidas excedidas), «SIN JEFE» (jefe inactivo). Las cintas se hacen más delgadas cuantas más hay, y juntas nunca tapan más
   de la mitad de la portada: el dibujo se sigue viendo. Cada aviso declara sus dos textos (el completo y el corto)
   donde se registra, así uno nuevo trae los dos.
3. La cinta va solo sobre la portada (el dibujo de arriba): no tapa el código, el título, el cliente ni el pie de la
   tarjeta. La etiqueta de estado («En ejecución») sigue en su esquina.
4. Se quita la pastilla «● Costo». Un proyecto sin problemas no lleva cinta ni pastilla.
5. La cinta sale de las mismas reglas del filtro: lo que marca la cinta es exactamente lo que filtra «Salud», así un
   aviso nuevo registrado en `RegistroFiltrosSalud` trae su cinta sin tocar la vista.
6. Mismo patrón en el resto del sistema: toda tarjeta con portada (Contratos, Oportunidades, Subcontratos y las
   demás) muestra sus avisos rojos y naranjas en cintas diagonales iguales, con las reglas de color de la observación
   18.4 (rojo: pérdida clara o algo vencido o bloqueante; naranja: atención), cada aviso con su texto completo y su
   frase corta (la sesión las propone en la decisión, de una o dos palabras). Un solo componente de cinta para todas;
   la sesión lista en la decisión dónde lo aplicó y qué avisos muestra cada pantalla.
7. Regla para `docs/convenciones/interfaz.md`: los avisos de una tarjeta con portada van en cinta diagonal, no en
   pastillas ni puntos.

## 2. Proyectos: filtrar por línea de solución y por origen

Hoy: los filtros de Proyectos son Salud, Estado y Jefe de proyecto; no se puede ver solo los de una línea
(Videovigilancia, Redes, Software…). El proyecto no guarda su línea: la tiene su oportunidad (`linea_solucion_id`).

Se quiere: un grupo nuevo de filtro «Línea de solución» en la columna de filtros de Proyectos, con el mismo formato
que los demás (casillas, con la cantidad de proyectos de cada línea; en gris las que tienen cero), varias a la vez.
La línea de cada proyecto se toma de su oportunidad por el servicio de Oportunidades (regla 2: Proyectos no lee sus
modelos). Se combina con los otros filtros y con la búsqueda, y queda en la URL como los demás.

Además, otro grupo nuevo, «Origen», con dos casillas y su cantidad: «De contrato» (los que nacieron al ganar una
oportunidad, con su contrato) e «Interno» (los creados con `CrearProyectoInterno`, `es_interno`). Como los internos no
tienen línea, al elegir una línea quedan fuera solos; la línea no lleva una opción «Interno».

## 3. Tarjetas que pueden dar negativo: sin barra, con flecha de tendencia

Hoy: la tarjeta «Margen hoy → al cierre» muestra el margen de hoy (−3.8 %) y el proyectado al cierre (−15.1 %), los dos
en rojo, con un ícono «↘» en un cuadrito azul entre ellos, una barra que parte del centro (observaciones 18.3 y 19.6)
y debajo «meta 15.0 % · de dónde sale» también en rojo.

Se quiere, en toda tarjeta cuyo número puede ser negativo (margen hoy → al cierre y las demás del mismo tipo; la
sesión lista en la decisión cuáles):
1. Sin barra. Reemplaza en estas tarjetas la barra de las observaciones 18.3 y 19.6.
2. Entre los dos números, una flecha de tendencia (dibujada, no emoji ni cuadrito): hacia abajo si el proyectado es
   peor que hoy, hacia arriba si es mejor, y una raya horizontal si es igual. La flecha va en rojo cuando baja y en
   verde cuando sube (gris la raya).
3. Color solo en el número de hoy: rojo si es negativo (pérdida clara, 18.4), ámbar si es positivo pero bajo la meta,
   verde si cumple la meta. El proyectado va siempre en gris, sea positivo o negativo.
4. Tamaños invertidos respecto de hoy: el número de hoy es el grande y el proyectado el chico. El orden no cambia: hoy
   a la izquierda, la flecha en medio y el proyectado siempre a la derecha («−3.8 %  ↓  −15.1 %»).
5. La línea de abajo («meta 15.0 % · de dónde sale») en gris, con «de dónde sale» como enlace.
6. Un solo componente para todas, como pidió la 19.6, ahora con flecha en lugar de barra.

## 4. Cotizaciones y Presupuestos: filtros a la izquierda y tarjetas, como Proyectos

Hoy: Cotizaciones (`ListarCotizaciones`) muestra a la izquierda una columna angosta «Carpetas» con un árbol de cuatro
niveles (Cuenta › Oportunidad › Cotización › Versión, `portada/carpetas.blade.php`) donde todo se parte en varias
líneas, se repiten los códigos en cada nivel y se mezclan los presupuestos; y a la derecha la pantalla queda vacía (la
tabla termina debajo del árbol). Presupuestos (`ListarPresupuestos`) es una tabla con pestañas por estado. Ninguna
sigue el patrón de Proyectos y Oportunidades.

Se quiere (Sebastián lo validó en una maqueta fuera del repositorio; esta descripción manda), en las dos pantallas,
con el patrón de la portada de Proyectos y el acento de su franja (observación 18.9):
1. Columna de filtros a la izquierda, con casillas y su cantidad (en gris las que tienen cero), varias a la vez:
   - Cotizaciones: «Solo mías» arriba; Revisar (Por vencer en 7 días, punto ámbar; Vencidas, punto rojo); Estado
     (Borrador, Enviada, Aceptada, Rechazada, Vencida); Cliente o entidad (las 4 con más cotizaciones y «Ver los N»);
     Ejecutivo.
   - Presupuestos: «Solo los míos»; Revisar (Materiales sin producto, punto ámbar: el aviso de hoy); Estado
     (Borrador, Ofertado, Vigente, Reemplazado, Anulado: las pestañas de hoy pasan a casillas); Vínculo (Con proyecto,
     Solo oportunidad, Internos); Cliente o entidad; Elaborado por.
2. Arriba de las tarjetas, en una línea: el buscador (Cotizaciones: por código, oportunidad o cliente; Presupuestos:
   por número, nombre, oportunidad o proyecto), «Agrupar» (sin agrupar, por cliente o entidad, por oportunidad; en
   Presupuestos además por proyecto) y «Ordenar» (más recientes, mayor monto; en Cotizaciones además «vencen antes»).
   Debajo, una línea gris: «8 cotizaciones · la versión vigente de cada una».
3. Tarjetas en dos columnas, sin borde, una por cotización o presupuesto, con su versión vigente:
   - Cotizaciones: el código chico y gris («COT-02 · OP-2026-0024»); el nombre de la oportunidad en negrita; el
     cliente; el monto total grande; a la derecha el estado de la versión como chip («v3 · enviada») y debajo la
     validez con su color (ámbar «vence en 4 días» si vence en 7 días o menos, rojo «venció hace 3 días», verde
     «ganada el 02/12», gris en lo demás: «vence en 20 días», «sin enviar», «perdida por precio»).
   - Presupuestos: el número y a qué pertenece («PRE-02 v3 · OP-2026-0024» o «PRE-03 v2 · PRY-2026-0003»); el nombre;
     el cliente (o «Techquk · interno»); el total grande; el estado como chip y debajo dónde está: «en COT-02 v3»
     (gris), «meta del proyecto» (verde), «3 materiales sin producto» (ámbar).
4. Clic en una tarjeta: el panel lateral derecho (no la página aparte) con el código, el nombre, el cliente y su
   responsable, el monto y su estado arriba; las versiones como línea de tiempo, de la más reciente a la primera, con
   la vigente marcada, su fecha y el monto de cada una (y el motivo si lo tiene: «se ajustó el metrado»); un recuadro
   de vínculo (en Cotizaciones «Sale del presupuesto PRE-02 v3»; en Presupuestos «Se ofertó en COT-02 v3», «Es la
   meta de PRY-2026-0003» o «Aún sin cotizar · Crear cotización»), como enlace; y los botones «Abrir versión vigente»
   (o «Abrir presupuesto») y «Nueva versión». En Presupuestos, antes de las versiones, «Cómo se forma el total»:
   costo directo, gastos generales, utilidad y total con IGV.
5. Se quitan el árbol de carpetas de Cotizaciones (la agrupación queda en «Agrupar») y las pestañas por estado de las
   dos pantallas. Lo que hoy guarda la URL (`?carpeta=`, `?aviso=`, `?panel=insumos`) sigue funcionando: la carpeta
   pasa a ser el filtro equivalente. «Nueva cotización», «Nuevo presupuesto» e «Insumos» quedan arriba a la derecha.
