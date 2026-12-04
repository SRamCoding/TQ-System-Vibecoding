# Ficha · Techquk, el proceso de Gerencia

- **Estado:** en curso
- **Versión:** v1 (2026-12-03, observaciones-16, puntos 2 y 3)
- **Tramo de la ruta:** ronda de cambios (observaciones-16)
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-16.md` (punto 2), validado por Sebastián con una maqueta.
  Cada caja tiene además su ficha: «¿Cuánto se ganó?» en `t5-finanzas.md`, «Presupuesto de la empresa» en
  `t2-presupuesto-empresa.md`, «Lo aprendido» en `t9-cierre.md`, «Reglas del negocio» en `r1-inicio-procesos.md`.

## Qué hace

Techquk es el lugar de Gerencia para ver la empresa entera y decidir (Mien es «lo mío de hoy»; Techquk es «la
empresa»). Su portada, «Así va Techquk», muestra en una pantalla cómo va el año, la caja de los próximos meses y lo que
viene; sus cinco cajas responden cuánto se ganó y por qué, las metas del año, el presupuesto de la empresa, lo aprendido
y las reglas del negocio.

## Decisiones de Sebastián

- **MV-138** (cruza módulos) · Techquk con portada propia «Así va Techquk · <año>»: las cinco cajas arriba, cuatro
  cifras del año con barra fina y nota, la caja de los próximos 6 meses contra el colchón y «Lo que viene». El
  lenguaje visual de Gerencia: cifras arriba, chips, tarjetas, panel al clic, colores que dicen bien o mal.
- **MV-140** (ficha `t5-finanzas.md`) · «¿Cuánto se ganó?» con cifras del año, chips de vista y filtro, tarjetas con
  su margen y su causa, y el panel «Del margen presupuestado al real».
- **MV-139** (núcleo) · «Así va Techquk» es una caja más, la primera de la barra del proceso, y la que se abre al
  entrar a Techquk; un proceso no tiene portada con contenido propio. Reemplaza en MV-138 la portada aparte.

## Pantallas y navegación

- **Entrar (MV-139):** la caja Techquk del inicio y de la barra lateral (`/procesos/techquk`) abre la caja **Así va
  Techquk** (`/techquk`, ícono de tablero con gráfico), la primera de la barra del proceso, marcada. Las cajas, en
  este orden: Así va Techquk, ¿Cuánto se ganó?, Metas del año, Presupuesto de la empresa, Lo aprendido, Reglas del
  negocio. Desde cualquiera, un clic en «Así va Techquk» vuelve al resumen. Debajo de la barra, la frase «Así va
  Techquk.» y el logo, como en todo proceso.
- **«Año 2026 · los proyectos en ejecución o que empezaron en el año»** y las **cuatro cifras**, cada una con su barra
  fina y una nota; toda la tarjeta se toca y abre su «De dónde sale» (panel deslizante con la fórmula, la cuenta con
  los números de hoy y las filas, cada una con su enlace):
  - **Vendido** «S/ 3.81 M», barra = % de la meta de ventas, nota «85 % de la meta de S/ 4.50 M · lo esperado a hoy
    92 %».
  - **Facturado** «S/ 2.95 M», barra y nota = % de lo vendido.
  - **Cobrado** «S/ 2.12 M», barra = % de lo facturado; si hay facturas emitidas hace más de 60 días por cobrar, la
    nota en ámbar «S/ 615 k lleva más de 60 días por cobrar» y el borde ámbar.
  - **Margen real** «−8.9 %»: coral si es negativo, ámbar si está bajo la meta, verde si la alcanza; la nota «perdiendo
    S/ 262 k · meta 15.0 %» y el borde del mismo color.
- **«La caja de los próximos 6 meses»** (este mes y los 5 siguientes): barras de ingresos (verde agua) y egresos
  (coral suave) por mes, lo proyectado más tenue, la línea del saldo con un punto por mes, la línea punteada del
  colchón y, si el saldo queda debajo, el punto de ese mes en coral más grande y arriba la frase «En febrero el saldo
  queda bajo el colchón de S/ 50 k (− S/ 139 k)». Al pasar el mouse, cada barra y punto dicen su monto.
- **«Lo que viene»:** Oportunidades ponderadas (S/ y cuántas abiertas) → Oportunidades; Licitaciones en evaluación
  (cuántas y lo ofertado) → Licitaciones; Contratos por firmar (cuántos y su monto) → Contratos; Cartas fianza por
  vencer en 30 días (en ámbar si hay) → Contratos.

## Operaciones

Ninguna en la portada: solo lee.

## Datos

- `metas_empresa` (anio, clave `ventas` | `margen` | `cobranza`, valor decimal(14,2), linea_solucion_id y sede_id
  opcionales, versión, auditoría; única por año + clave + línea + sede) y `metas_empresa_cambios` (meta, antes,
  después, motivo, quién, cuándo). Las metas por vendedor y trimestre siguen en `metas_comerciales`.
- Parámetro `finanzas.colchon_caja` (decimal, S/ 50,000.00): el colchón de caja (regla del negocio).
- Demo (`TechqukCasosSeeder`): metas 2026 de ventas S/ 4,500,000.00 (antes 4,000,000.00), margen 15 % (antes 12 %) y
  cobranza 45 días, con su historial.

## Reglas y números

- **Proyectos del año:** no internos, en ejecución hoy o con fecha de inicio en el año, que tengan venta
  presupuestada. Sus cifras salen de `FinanzasService::resultado()` (el mismo cálculo de «¿Cuánto se ganó?»).
- **Vendido** = Σ venta presupuestada sin IGV. **Facturado** = Σ facturas de venta no anuladas sin IGV. **Cobrado** =
  Σ total de las facturas cobradas. **Margen real** = Σ (facturado − penalidades − costo real) ÷ Σ facturado.
- **Lo esperado a hoy** = día del año ÷ días del año.
- **Colchón:** el primer mes (de este en adelante) con saldo proyectado menor que `finanzas.colchon_caja`.
- **Oportunidades ponderadas** = Σ monto estimado × probabilidad de su etapa (la misma de Mien). **Licitaciones en
  evaluación** = estado «presentada». **Contratos por firmar** = estado «borrador». **Cartas fianza por vencer** =
  vigentes que vencen en los próximos 30 días.

## Supuestos sin confirmar

- Qué cuenta como «del año» (en ejecución hoy o empezó en el año). Un proyecto que empezó el año pasado y se cerró este
  año no entra.
- La barra de Margen real llega al 100 % cuando el margen alcanza la meta.

## Atajos tomados

- Las cifras se calculan al abrir la pantalla, proyecto por proyecto (sin tabla de resumen).

## Dónde está en el código

- `app/Modules/Erp/Tableros/Filament/Pages/AsiVaTechquk.php`, `Services/AsiVaTechquk.php`, `Services/MetasEmpresa.php`,
  la vista `tableros::techquk.portada` y el estilo compartido `nucleo::filament.gerencia.estilos`.
- La caja `asi-va-techquk` la registra `TablerosServiceProvider`; `Proceso::cajaInicial()` dice con qué caja abre el
  proceso (si no, la del medio) y `PortadaProceso` redirige ahí.
