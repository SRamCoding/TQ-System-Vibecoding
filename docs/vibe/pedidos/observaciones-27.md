# Observaciones 27 (vigésima séptima tanda)

Pedido de Sebastián, desde el 2026-12-18, en una conversación de diseño en claude.ai: mejorar **Postventa** paso a paso
(«explícame de qué va sus flujos y vamos paso a paso mejorándolo»). Cada punto se registra como decisión en
docs/traspaso/decisiones.md y actualiza la ficha `t6-postventa`. Se construye después de la tanda 26. Lo que hoy hace
Postventa (series, tickets, garantía, RMA, visitas, preventivo, portal, encuestas, suscripciones, indicadores) no
cambia: cambia cómo se ve y se suma lo que diga cada punto.

## 1. Tickets y series: tarjetas por plazo, con la garantía a la vista

Sebastián vio el lienzo y dijo **«me gusta»**. Lienzo: `lienzos/postventa/Tickets.dc.html` (datos inventados). Reemplaza
la tabla de `/postventa`.

1. **Un solo techo (25.4).** Izquierda: caja de **vistas** (Por plazo · Por estado, vertical, como Cobranzas) y
   filtros: **Garantía** (Todas, Vigente, Del fabricante, Vencida, con su punto), **Prioridad** (Alta · 8 h, Media ·
   24 h, Baja · 72 h), **Técnico** (cada uno y «Sin técnico»), **Cómo llegó** (Lo registró Techquk, QR del equipo,
   Portal del cliente). Arriba: buscador (ticket, serie, cliente o equipo), **Rastrear serie** y **+ Nuevo ticket**.
   Sin texto bajo el título.
2. **Franja:** «N abiertos · N ya pasaron su plazo · N vencen en menos de 4 horas»; **barra de plazos** partida según
   cuántos tickets hay en cada tramo (26.5): Pasó su plazo (coral), Menos de 4 h (coral suave), Hoy (turquesa
   oscuro), Más adelante (turquesa claro), En pausa (gris: con fabricante o por cotizar); cada tramo filtra al tocarlo
   y lleva su cantidad debajo. Al lado: **Resueltos a tiempo** (% contra la meta `postventa.meta_plazo_pct`, en ámbar
   si no la cumple, 6 meses), **Primera visita** (tiempo promedio desde la apertura) y **Satisfacción** (promedio del
   trimestre).
3. **Una tarjeta por ticket** (3 por fila, página de 9; toda la tarjeta abre su ficha, 25.11), **ordenadas por el
   plazo que vence primero**: código, prioridad en etiqueta (alta coral, media ámbar, baja gris), etiqueta de canal si
   llegó por QR o portal, y a la derecha el reloj («Vence en 1 h 40 min», «Pasó su plazo hace 25 min» en coral;
   «Plazo en pausa», «Sin plazo», «Resuelto a tiempo» en verde). El ticket vencido lleva el borde coral.
   - El **reclamo** en grande; debajo el equipo con su **serie** (letra de máquina), el cliente y el lugar.
   - **La garantía** en su recuadro con escudo: Vigente (verde) «hasta <fecha>», Del fabricante (turquesa) «hasta
     <fecha>», Vencida (gris) «hace N meses».
   - **Tira de 4 fases:** Abierto · Visita programada · En atención · Resuelto (lo hecho claro, lo en curso parpadea,
     25.9); debajo solo la fase en curso y «paso N de 4». Los tickets **con fabricante** o **por cotizar** no llevan
     tira: su estado lo dice la frase.
   - **El siguiente paso en una frase** con su color (verde, ámbar, coral, turquesa, gris como en Cobranzas): «La
     visita es mañana a las 9:00, después del plazo: adelántala o avisa al cliente» (coral), «Sin visita todavía:
     prográmala», «En reparación con el fabricante desde el 12 dic · equipo de respaldo prestado», «Fuera de garantía:
     no se atiende sin cotización aceptada», «Resuelto ayer en una visita · encuesta: 5 ★».
   - **Pie:** el técnico (sus iniciales en un círculo, «Sin técnico» en gris) y **un botón según el caso**: Programar
     visita, Reprogramar, Ver la visita, Ver el RMA, **Cotizar** (ámbar; abre la oportunidad de reparación, como hoy)
     o Ver la ficha.
4. **Vista Por estado:** columnas Abierto · Visita programada · En atención · Con fabricante · Por cotizar · Resuelto,
   con su cantidad y una tarjeta chica por ticket (código, plazo, reclamo, cliente).

## 27.2 Ficha del ticket: el reloj, la vida del equipo y la visita con su costo

Aprobado por Sebastián («me gusta»). Lienzo: `lienzos/postventa/FichaTicket.dc.html`. Se abre tocando cualquier
tarjeta de Tickets y series (25.11).

1. **Cabecera:** «‹ Volver a Tickets y series»; el reclamo como título; debajo código, prioridad con su plazo
   («Alta · 8 h»), cliente (enlace a su ficha), lugar y quién lo registró y cuándo. A la derecha, **el reloj del plazo**
   en su recuadro (coral si vence en menos de 4 h o ya pasó: «Vence en 1 h 40 min · hoy 16:20») y los botones
   **Programar visita**, **Enviar al fabricante** y **Resolver** (principal). Un solo techo (25.4).
2. **Tira de 4 fases en grande con la hora de cada paso** (Abierto hoy 08:20 · Visita programada hoy 09:05, para las
   13:00 · En atención desde las 13:10, parpadea · Resuelto falta) y debajo la frase de lo que pasa: «Andrea Paz está
   en sitio desde las 13:10. Lleva 3 de 7 chequeos y 2 fotos; si lo resuelve antes de las 16:20, queda dentro del
   plazo».
3. **Equipo:** nombre, serie (letra de máquina), proyecto donde está instalado (enlace) y la garantía en su recuadro.
   **La vida del equipo** en 5 pasos: Compra (OC y proveedor), Ingreso (almacén y ubicación), Despacho (al proyecto),
   Instalado (lugar), Garantía (la de Techquk y la del fabricante). Enlace «Ver toda la historia de la serie».
4. **Visitas:** una fila por visita (técnico, estado, hora programada y de llegada, chequeos, fotos, materiales) con
   **horas × tarifa = costo**; arriba «costo hasta ahora S/ 67.50 · va a la partida de garantía del proyecto» (si no
   hay garantía, al centro de costo de postventa). Nota: al cerrar la visita el técnico pone horas, movilidad, lo que
   hizo y la firma del cliente desde su celular.
5. **Columna derecha:** **La IA sugiere** (una causa probable a partir de fallas parecidas; «Mandarla al técnico» o
   «Descartar»: la IA sugiere, una persona decide); **Fallas parecidas de este modelo** (código, cliente, mes y cómo
   se resolvió; cada una abre su ticket); **Después de resolver** (encuesta de 1 a 5 estrellas; nota de 2 o menos se
   ve en Gerencia, en Mien).

## 27.3 En campo: la página del técnico, pensada primero para el celular

Aprobado por Sebastián («sí me gusta»). Lienzo: `lienzos/postventa/EnCampo.dc.html`.

**Dónde vive:** es una página más del sistema (Postventa › En campo), diseñada primero para el celular. El técnico la
abre en el navegador del celular y la agrega a su pantalla de inicio: queda un ícono de Techquk como cualquier app,
sin tienda (aplicación web instalable). La primera vez inicia sesión; después abre directo en **Mi día**. En la laptop
es la misma página, más ancha: agenda a la izquierda, la visita al centro, fotos y botón a la derecha.

**Sin señal:** lo que el técnico marca, fotografía, escribe y firma se guarda en el teléfono y se envía solo cuando
vuelve la conexión. Arriba, un aviso ámbar: «Sin señal · N cambios guardados, se envían solos».

1. **Mi día:** saludo y fecha; las visitas de hoy en orden de hora (hora, código, prioridad y plazo, reclamo o tipo de
   trabajo, cliente y lugar) con su estado en etiqueta (la que está en atención parpadea en turquesa, 25.9; los
   mantenimientos preventivos aparecen igual, con su número de chequeos); abajo, las de mañana en una línea. Pestañas
   al pie: **Mi día**, **Anotar** (lugar previsto para Encargos, 25.5), **Stock** (lo que lleva en la camioneta) y
   **Yo**.
2. **La visita abierta:** «‹ Mi día», el reloj del plazo (coral si vence en menos de 4 h), equipo y serie, el reclamo,
   la garantía y «Llegaste 13:10 · en el lugar» (al tocar «Llegué» se guarda la hora y la ubicación). La sugerencia de
   la IA si la hay. **Chequeos** con casillas grandes («3 de 7»); un chequeo puede pedir un valor (consumo PoE en W).
   **Fotos y materiales:** fotos tomadas ahí mismo y materiales usados (de la camioneta; descuentan de su stock). Botón
   fijo abajo: **Cerrar visita**.
3. **Cerrar la visita:** **Tiempo y gastos** (llegada y salida → horas × tarifa del técnico, calculado solo:
   1.5 h × S/ 45.00 = S/ 67.50; movilidad con monto, medio y foto del recibo); **Lo que hice** (escrito o dictado;
   muestra «7 de 7 chequeos»); **¿Quedó resuelto?** («Sí, resuelto» o «Falta otra visita»: el ticket sigue abierto
   para programar la siguiente); **Firma del cliente** con el dedo, con su nombre y cargo. Botón **Cerrar y enviar**.
4. **Lo que mueve:** horas, movilidad y materiales van al costo del ticket (partida de garantía del proyecto, o centro
   de costo de postventa si no hay garantía) y se ven en la ficha del ticket (27.2); si quedó resuelto, el ticket pasa
   a Resuelto y sale la encuesta al cliente.
