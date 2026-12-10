# Ficha · Personas y empresas con la cuenta adentro

- **Estado:** en curso (v3, observaciones-18)
- **Versión:** v3 (2026-12-10, MV-155: sin la barra de pestañas por tipo; v2, MV-122: sin las dos cajas al entrar, los
  dos papeles en un menú a la izquierda; v1: dos cajas internas y, dentro, pestañas para pasar a la otra)
- **Tramo de la ruta:** ronda de cambios 1, paso 3
- **Fuentes del diseño:** MV-022; la ficha de la cuenta del CRM (plan 2.20) y la de Personas y empresas (plan 1.4m).

## Qué hace

La caja Cuentas desaparece. Personas y empresas separa dos papeles (v2: en un menú a la izquierda), «Clientes y entidades» (papeles cliente y
entidad) y «Proveedores y colaboradores» (proveedor y colaborador); una empresa con los dos papeles sale en las dos. La
ficha de una empresa con RUC muestra lo que tenía la ficha de la cuenta.

## Decisiones de Sebastián

- **MV-155** (ficha) · Sin la barra de pestañas por tipo («Todos · Cliente · Entidad pública», «Todos · Colaborador · Proveedor») en las dos vistas: la tabla muestra todas las fichas del papel elegido, sin división.
- **MV-122** (ficha) · Sin las dos cajas: se entra directo a la lista (Clientes y entidades, o el último papel que usó la persona); los dos papeles en un menú lateral angosto a la izquierda (ícono, nombre, cantidad; el elegido resaltado con el color del proceso); en pantallas angostas, arriba y lado a lado. Lo demás de la lista, igual.
- **MV-022** (cruza módulos) · Cuentas dentro de Personas y empresas; dos cajas internas por papel.
- **MV-016** (cruza módulos) · Personas y empresas va en Directorio y catálogos.

## Pantallas y navegación

- `/personas` (v2, MV-122): entra directo a la lista, en **Clientes y entidades** o en el último papel que eligió la
  persona (`/personas?papel=clientes|proveedores` elige uno). A la izquierda, un **menú angosto** con los dos papeles,
  uno debajo del otro: ícono, nombre y cuántas fichas activas tiene («Clientes y entidades 19», «Proveedores y
  colaboradores 4»); al pasar el puntero, su descripción; el elegido con fondo suave y texto del color del proceso
  (lila de la franja De Apoyo). Elegir cambia la tabla en el sitio (sin recargar), en su primera página.
  A la derecha, todo el ancho que queda (v3, MV-155: sin pestañas por tipo; la tabla trae todas las fichas del
  papel): los avisos de calidad, la
  tabla con su buscador y filtros, y los últimos cambios, como antes. En pantallas angostas el menú pasa arriba de la
  tabla, una opción al lado de la otra.
- **Ficha** `/personas/{id}`, en empresas con RUC: «Cuenta comercial» (quién atiende, tipo, cliente desde; la
  **Actividad** de la cuenta, pendientes primero, en rojo las vencidas; el **Histórico de precios de la entidad** si
  tiene licitaciones con resultado; botón «Editar, reasignar o marcar cliente» que abre la ficha vieja de la cuenta) y
  las pestañas **Oportunidades** y **Cotizaciones** de la cuenta. Los contactos son los de la ficha, como siempre.
- En la oportunidad, el enlace de la cuenta lleva a la ficha de la persona o empresa.

## Supuestos sin confirmar

- (v2) «La última que usó» se recuerda por persona en el servidor (vale en cualquier navegador); la cantidad de cada
  papel cuenta fichas activas con ese papel vigente hoy.
- Papeles: clientes = `cliente` y `entidad`; proveedores = `proveedor` y `colaborador`. Aliado, banco y competidor
  quedan fuera de las dos cajas (se llega a su ficha por enlaces o el buscador).
- La ficha vieja de la cuenta (`/cuentas/{id}`) y su lista siguen existiendo para sus acciones y los avisos que llevan
  allá; ya no tienen caja.

## Atajos tomados

- (v2) El último papel elegido se guarda en la caché (`nucleo.personas.papel.{usuario}`), no en las preferencias del
  usuario.
- Las pestañas de la cuenta se cuelgan de la ficha con un componente puente que decide cuál dibujar por su nombre.
- La actividad sale de una consulta con joins dentro del servicio de actividades.

## Dónde está en el código

`Nucleo/Filament/Resources/Parties/Pages/ListarParties.php` (PAPELES), vista `parties/papeles-menu.blade.php` (v2; se borraron `papeles` y `papeles-pestanas`);
`Crm/Cuentas/Filament/PestanaCuentaEnFicha.php`, `CuentaComercialDeFicha.php` y su vista; `ActividadesService::deCuenta`.

## Cambios desde la versión anterior

- **v2** (observaciones-13, punto 5, MV-122): sin las dos cajas al entrar; menú de papeles a la izquierda de la tabla.
- **v3** (observaciones-18, punto 1, MV-155): sin la barra de pestañas por tipo; la tabla muestra todo el papel.
