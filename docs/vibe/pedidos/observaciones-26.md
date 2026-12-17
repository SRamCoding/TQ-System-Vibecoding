# Observaciones 26 (vigésima sexta tanda)

Pedido de Sebastián, desde el 2026-12-17, en una conversación de diseño en claude.ai. Cada punto se registra como
decisión en docs/traspaso/decisiones.md y actualiza su ficha. Lo marcado **por confirmar** se pregunta antes de
construir (una pregunta, con la recomendada). Se construye después de la tanda 25.

## 1. El clic normal de un filtro sigue sumando y quitando; Ctrl + clic es el atajo de 25.12

Al cerrar 25.12 (Ctrl + clic como en los segmentadores de Excel y Power BI) quedó una pregunta: en Excel y Power BI el
clic normal marca **solo** esa opción. Sebastián: «hazlo como veas conveniente». Se eligió:

1. **El clic normal no cambia:** marca o desmarca esa opción y suma a las que ya estén (la casilla de siempre). Es lo
   que la gente ya conoce del sistema y no obliga a aprender un atajo para elegir dos opciones.
2. **Ctrl + clic** es el atajo de 25.12: con nada marcado, «todas menos esta»; con algo marcado, alterna solo esa.
3. Para «solo esta» sin atajos: al pasar el mouse por una opción aparece a su derecha un enlace chico **«solo»** que
   deja marcada únicamente esa (como el «Solo» de muchos filtros). El aviso de 25.12 queda: «Ctrl + clic: todas menos
   esta».

Esto es elección del agente, no de Sebastián: va en «Supuestos sin confirmar» de la ficha, no en el registro.

## 2. Alt + deslizar arriba o abajo cambia de módulo (según la barra lateral)

Sebastián: «si presiono Control y con los dos dedos me deslizo para arriba o hacia abajo en el touchpad, o con la
rueda del ratón, que se cambie de módulo según la barra lateral de la izquierda». Se le explicó que Ctrl + rueda es el
zoom del navegador y que pellizcar en el touchpad llega como Ctrl + rueda (no se distinguen); eligió la opción
recomendada: **Alt + deslizar**.

1. **Alt + rueda del ratón, o Alt + dos dedos arriba/abajo en el touchpad:** hacia abajo, el módulo siguiente de la
   barra lateral; hacia arriba, el anterior. Lleva a la portada de ese módulo. Es el par vertical de MV-198 (dos dedos
   de lado = submódulos).
2. **Un módulo por gesto:** hace falta un deslizamiento claro (no un roce) y, tras cambiar, una pausa corta antes de
   aceptar otro, para que un deslizamiento largo no salte tres módulos.
3. Mientras cambia, la barra lateral marca el módulo nuevo y aparece un momento su nombre en el centro (el mismo
   aviso que el gesto de submódulos).
4. **Sin vuelta:** en el primero, hacia arriba no hace nada; en el último, hacia abajo tampoco.
5. Solo recorre los módulos que la persona ve en su barra (los de sus permisos), en el mismo orden.
6. No actúa con una ventana al centro o un panel abierto, ni con el cursor dentro de un campo de texto, una lista con
   su propia barra de desplazamiento o un tablero que se desplaza; ahí Alt + rueda no hace nada especial. Ctrl + rueda
   y pellizcar siguen siendo el zoom.
