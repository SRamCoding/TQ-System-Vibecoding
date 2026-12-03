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
