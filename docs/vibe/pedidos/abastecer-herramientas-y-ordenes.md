# Pedido · Abastecer: Herramientas en tarjetas y órdenes de compra con versiones

Pedido de Sebastián, 2026-12-15, desde una conversación de diseño en claude.ai. Lienzos aprobados («me gustan»):
`lienzos/abastecer-herramientas-ordenes/` (`Herramientas.dc.html`, `OrdenesCompra.dc.html`, `OrdenFicha.dc.html`;
datos inventados). Cada punto se registra como decisión en `docs/traspaso/decisiones.md` y actualiza su ficha
(`t3-compras`). Lo marcado **por confirmar** se pregunta antes de construir (una pregunta, con la recomendada).

## 1. Herramientas: portada de tarjetas con filtros a la izquierda

Hoy (vibecoding, MV-028 y `t3-compras` v2): `/herramientas` en Abastecer, con «Nueva herramienta», «Enviar a obra» y
«Volvió»; el tipo es una lista fija en el código (eléctrica, trabajo en altura, vehículo, medición, manual) y el estado
es texto.

Se quiere, con el patrón de las portadas que ya existen (Proyectos, Oportunidades):

1. **Filtros en una columna a la izquierda:** estado (Todas, Disponible, En obra, En mantenimiento, De baja, con su
   cantidad), dónde está (almacén, cada obra, taller), categoría y avisos (calibración vencida o por vencer, atrasadas).
   Arriba, buscador (nombre, código, marca, serie) y orden.
2. **Tarjetas.** Arriba el estado y el código; el **nombre bien puesto, para identificarla rápido**; categoría y marca;
   al pie dónde está y, si está en obra, quién la tiene y cuántos días lleva fuera (atrasada en ámbar).
3. **Qué muestra la tarjeta, en este orden:** si tiene **foto**, la foto arriba y la tarjeta crece («si suben fotos
   pues que se acomode la tarjeta»); si no, el **ícono de su categoría** en un recuadro al lado del nombre; si la
   categoría no tiene ícono, **solo el nombre**, más grande. La cuadrícula admite tarjetas de distinto alto.
4. **Subir la foto** desde la misma tarjeta (botón con cámara) o la ficha.

## 2. Categorías de herramienta: una lista nueva con su ícono

«La categoría es una lista nueva»: deja de ser la lista fija del código. Va en **Listas**, como Líneas de solución.

- **Ícono: se sube como SVG, igual que en Líneas de solución.** Sebastián: «que se pueda subir SVG para los iconos»;
  y, confirmado el mismo día, «sí, obvio la 1» (subir el SVG, no una galería fija). Mismo comportamiento que MV-195:
  hasta 100 KB, pintado como máscara en un solo color, vista previa al instante y aviso si trae colores; mismo
  componente. (Por un momento eligió una galería porque se le dijo que el SVG estaba prohibido: eso vale para el repo
  original, no aquí. Lo que vale es lo que se confirmó.)
- Las categorías de la demo salen de los tipos de hoy (eléctrica, trabajo en altura, vehículo, medición, manual), más
  fibra óptica; una sin ícono para que se vea el caso «solo nombre».

## 3. Órdenes de compra con versiones

Hoy: la orden pasa de borrador a aprobada, recibida parcial y recibida; «anulada» existe sin botón. No tiene versiones.

Sebastián: «se tiene que editar y esperar aprobación, o sea el cambio se debe hacer rápido pero la aprobación debe
hacerse».

1. **Modificar una orden aprobada crea la versión siguiente** en borrador, con los datos de la anterior. El número no
   cambia (OC-2026-0031, versión 2). La anterior no se edita.
2. **La versión anterior sigue vigente hasta que la nueva se apruebe:** recepciones, comprometido y lo que tiene el
   proveedor salen de ella. Al aprobarse, la nueva queda vigente y la anterior «reemplazada»; el comprometido de cada
   partida pasa al monto de la nueva.
3. **La aprobación es obligatoria** para cada versión, con sus propias firmas.
4. **Por confirmar** (propuestas del diseño, no dichas por Sebastián): que la versión nueva no pueda bajar de lo ya
   recibido en ninguna línea; una aprobación más liviana cuando solo cambia la fecha de entrega; avisar al proveedor
   con la versión aprobada.

## 4. Órdenes de compra: el mismo concepto visual de cotizaciones y presupuestos

«Sobre el concepto visual también me refería el mismo.» Ver los lienzos:

1. **Portada:** cajas por estado arriba (Por aprobar, Enviada, Recibida en parte, Recibida, Anulada, con cantidad y
   monto; filtran), buscador, «Solo mías», **carpetas a la izquierda Proyecto › Requerimiento › Orden › Versión** (la
   más reciente primero; sin proyecto, «Sin proyecto» o «Gasto directo») y la lista a la derecha (orden y versión,
   proveedor y proyecto, estado, total, entrega, cuánto se recibió).
2. **Ficha de la versión:** aviso de que la anterior sigue vigente; **«Comparar con la versión anterior»** (cantidades,
   precios y fechas tachados y resaltados, líneas nuevas en verde y quitadas tachadas, «N cambios», cuánto sube o baja
   el total); las firmas de esa versión; «Observar» y «Aprobar versión N».

Regla que salió de la conversación: **cosas físicas** (herramientas, equipos) con tarjetas y foto; **documentos con
versiones** (cotización, presupuesto, orden) con carpetas y versiones.
