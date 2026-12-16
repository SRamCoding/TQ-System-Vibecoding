# Observaciones 25 (vigésima quinta tanda)

Pedido de Sebastián, desde el 2026-12-16, en una conversación de diseño en claude.ai. Cada punto se registra como
decisión en docs/traspaso/decisiones.md y actualiza su ficha. Lo marcado **por confirmar** se pregunta antes de
construir (una pregunta, con la recomendada).

## 1. La barra del proceso, al bajar, se encoge: las mismas cajas, solo con el nombre

Sebastián: «quiero que, por ejemplo, estoy en un módulo, cuando baje y se oculten los íconos de los submódulos de la
parte superior, quiero que se quede un remanente, pero solo el nombre». Ante una primera propuesta de una tira de
pestañas distinta, aclaró: «pero que tenga ese resaltado, o sea, es eso: que cuando baje, la caja solo muestre los
nombres y todo lo demás sigue». Vista la propuesta: «anótalo para la siguiente tanda». Lienzo:
`lienzos/barra-proceso/BarraProceso.dc.html` (panel 2; datos inventados). Ficha: `r1-inicio-procesos` (la barra del
proceso; convive con el gesto de dos dedos de MV-198).

1. **En toda pantalla de un proceso** (todos los módulos, no solo Abastecer), cuando al bajar la barra del proceso
   —las cajas de los submódulos con su ícono y nombre— sale de la vista, **las mismas cajas se encogen y quedan pegadas
   arriba**, bajo la barra superior.
2. **Encogidas pierden solo el ícono:** conservan su orden, su nombre, su borde y **el resaltado de la caja actual**
   (el mismo azul de hoy, texto blanco). Si un nombre no cabe, pasa a dos líneas; no se corta con «…».
3. **Todo lo demás sigue igual:** el contenido de la pantalla no se mueve ni cambia; la barra encogida va encima, con
   una sombra suave para separarla. Al volver arriba, las cajas recuperan su tamaño con ícono (sin salto: el cambio
   es suave).
4. **Clic en una caja encogida** va a ese submódulo, igual que la caja grande. El gesto de dos dedos entre submódulos
   (MV-198) sigue funcionando.
5. En el celular, la barra encogida se desplaza de lado si no caben todas (declara `overflow-x: auto`, para que el
   gesto la respete).
