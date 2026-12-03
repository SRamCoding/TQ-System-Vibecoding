# Ficha · Tableros de inicio por rol

- **Estado:** en curso (v3, observaciones-14; la v1 quedó aprobada)
- **Versión:** v3 (2026-12-03, MV-126: el tablero de rol con pestañas sale de Mien; sus cifras pasan a «Cómo va lo
  tuyo» de Mien con su «De dónde sale», y lo útil de sus listas a «Para hoy» o «A vigilar»)
- **Tramo de la ruta:** fuera de la ruta (MV-015)
- **Aprobada (v1):** 2026-11-20 · etiqueta `aprobado/t8-tableros-v1`
- **Fuentes del diseño:** `docs/diseno/v4/parte-5-interfaz-roles.md` («Los tableros de inicio»: Jefatura de
  Proyectos, Almacén y Gerencia General; Tesorería en el inicio con mosaicos).

## Qué hace

Cada rol tiene un tablero que responde pocas preguntas: cuatro números arriba y tres listas debajo, con «qué vence»,
«dónde se va el dinero» y «qué espera algo de mí». La regla del v4: lo que el sistema le pide a alguien le devuelve
algo a él, no solo a su jefe. Cada fila lleva a la pantalla donde se resuelve. Los números salen de los mismos cálculos
que las pantallas de cada módulo (dinero del proyecto, contratos, flujo de caja).

## Decisiones de Sebastián

- **MV-126** (cruza módulos) · El tablero de rol con pestañas sale de Mien: cuatro cifras por rol en «Cómo va lo tuyo» (con «De dónde sale» y tendencia) y alertas en «A vigilar»; las listas, como tipos de pendiente de cada módulo. Ver la ficha `op-mien`. Reemplaza en MV-017 el tablero debajo de las tarjetas.
- **MV-017** (cruza módulos) · Mien absorbe el tablero por rol: se ve dentro de Mien, debajo de sus tarjetas.
- **MV-015** (general) · Lo que el v4 tenía y la ruta dejó fuera también entra; tableros por rol.
- **MV-009** (general) · Aprobada sin revisión; los cambios vienen al final.

## Pantallas y navegación

- **v3 (MV-126):** en Mien ya no se ve «El tablero de tu rol»: sus cifras son «Cómo va lo tuyo» y sus alertas «A
  vigilar» (ficha `op-mien`, con cada cifra por rol). `/mi-tablero` sigue llevando a `/mien`. Arreglado: la gerencia
  contaba órdenes en un estado que no existe (`por_aprobar`); ahora cuenta las de `borrador`. Lo que sigue describe
  la v2.
- **Inicio:** ya no tiene caja propia (MV-017): el tablero se ve dentro de Mien, debajo de sus tarjetas, con el título
  «El tablero de tu rol»; `/mi-tablero` lleva a `/mien`.
- **Mi tablero** `/mi-tablero?rol=…`: subtítulo con el rol y la fecha; pestañas con los roles que la persona puede ver
  (si es uno solo, no hay pestañas); cuatro tarjetas (etiqueta, número en color si hay alerta, nota) y tres secciones
  con listas cuyas filas son enlaces (en rojo lo vencido, en ámbar lo que está al límite).
  - **Jefatura de Proyectos:** mis proyectos activos (con lo que suman sus contratos), hitos en 14 días (cuántos
    vencidos), partidas al límite (90 % o más comprometido), penalidad en riesgo. Listas: Qué vence (hitos del
    contrato), Dónde se va el costo (partidas al límite con su %), Esperan algo de mí (tareos sin cerrar,
    requerimientos por aprobar, partidas sin responsable, cartas fianza que vencen en 30 días).
  - **Almacén:** por recibir (órdenes de compra con saldo, atrasadas y con saldo de más de 30 días aparte), recibido
    hoy, despachos pendientes (requerimientos aprobados), inventario valorizado y series en almacén. Listas: Qué entra,
    Qué sale, Últimos movimientos.
  - **Tesorería:** pagos de esta semana, facturas por programar (vencidas y con diferencia), caja (y movimientos sin
    conciliar), cartas fianza vigentes. Listas: Qué pago, Qué cobro, La caja de los próximos meses.
  - **Comercial:** oportunidades abiertas (monto en juego), ganado en el año, hitos de licitaciones en 14 días (y
    convocatorias nuevas del SEACE), oportunidades sin contacto en 30 días. Listas: Qué cierra pronto, Licitaciones
    que vencen, Mi agenda de la semana.
  - **Gerencia General:** contratos en ejecución, margen ponderado, penalidad en riesgo, por cobrar a más de 60 días.
    Listas: Margen por proyecto (de menor a mayor), Caja por mes, Esperan mi firma (cotizaciones por aprobar, órdenes
    y requerimientos por aprobar, contratos pasados de plazo).

## Operaciones

Ninguna: solo lectura. Cada fila lleva a la pantalla del módulo.

## Datos

Sin tablas nuevas. Qué pestañas ve cada quien sale de los permisos de ver que ya existen: Jefatura con
`erp.contratos.ver`, Almacén con `erp.compras.ver`, Tesorería y Gerencia con `erp.finanzas.ver`, Comercial con
`crm.licitaciones.ver`.

## Reglas y números

- **Partida al límite:** comprometido ≥ 90 % de lo presupuestado; en rojo si pasó el 100 %.
- **Penalidad en riesgo:** por cada contrato vigente pasado de su fin vigente, días de atraso × penalidad diaria (sin
  tope; el tope se aplica al registrar la penalidad, ficha `t2-contratos`).
- **Margen ponderado:** suma de márgenes proyectados (o previstos) ÷ suma de lo vendido, de los proyectos en ejecución.
  Demo: 5.5 % (hospital 4.0 %, Plaza de Armas 6.5 %, GORE 8.4 %); en ámbar bajo 10 %.
- **Caja:** el flujo de `t5-finanzas` (3 meses en Tesorería, 4 en Gerencia); en rojo el mes con neto negativo (demo:
  diciembre −4,955.87).
- Demo: Jefatura ve 4 proyectos, 2 hitos de la Plaza de Armas, 6 partidas al límite, el tareo sin cerrar y la carta
  fianza de P8 que vence el 12/12; Almacén, la OC del cable por recibir y los dos requerimientos por despachar.

## Supuestos sin confirmar

- Los roles del tablero se deducen de los permisos de ver (no hay un rol «tablero» por persona); la persona de
  desarrollo ve las cinco pestañas.
- Jefatura muestra todos los proyectos en ejecución, no solo los del jefe que entra (el servicio acepta el filtro por
  jefe; con la persona de desarrollo saldría vacío). Igual Comercial con el ejecutivo.
- «Continuar donde te quedaste», el inicio con mosaicos y la versión del celular quedan fuera.
- Las órdenes con saldo de hace más de 30 días se cuentan aparte para no tapar lo que llega esta semana.

## Atajos tomados

- El servicio consulta tablas de otros módulos directamente (`DB`) en vez de pedirles un servicio a cada uno; solo
  dinero del proyecto, contratos y flujo usan su servicio.
- Se recalcula todo en cada visita, sin caché.
- «Mi tablero» no reemplaza el inicio: es una caja más.

## Dónde está en el código

`app/Modules/Erp/Tableros/` (`Services/TablerosService.php`, `Filament/Pages/MiTablero.php`,
`resources/views/tablero.blade.php`, provider registrado en `bootstrap/providers.php`).

## Cambios desde la versión anterior

- **v3** (observaciones-14, MV-126): sale de Mien como tablero con pestañas; sus cifras y alertas pasan a Mien.
- **v2** (ronda 1, MV-017): «Mi tablero» deja de ser caja del inicio. El tablero por rol se ve dentro de Mien
  (`/mien`), debajo de sus tarjetas, con las mismas pestañas (`/mien?rol=…`). `/mi-tablero` lleva a Mien.
