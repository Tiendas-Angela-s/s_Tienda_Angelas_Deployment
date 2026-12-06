# Matriz de Permisos (Sección 4.4)

Los permisos se validan estrictamente en el servidor (`Laravel Policies` y `Middleware`).

| Operación | Administradora (Rosa Flores) | Vendedora (Operadora de Venta) |
| :--- | :--- | :--- |
| **Acceso y cambio de puesto** | Puestos activos autorizados. Una sesión operativa por cuenta. | Puestos activos autorizados. Una sesión operativa por cuenta. |
| **Catálogo, costos y promociones** | Gestiona fichas, atributos, proveedores, costos, rangos y promociones. | Consulta catálogo y precios de venta. Aplica beneficios autorizados. |
| **Inventario y transferencias** | Consulta todos los puestos, registra ingresos y ajustes y resuelve incidencias. | Consulta disponibilidad de puestos activos. Envía desde su puesto activo y recibe allí si es responsable. |
| **Ventas, caja y notas** | Opera en el puesto activo. Consulta historial global y corrige ventas (CU-022). | Opera con caja abierta en el puesto activo. Consulta y reimprime solo sus propias ventas. |
| **Movimientos y gastos** | Registra movimientos y gastos del negocio conforme al turno activo. | Registra ingresos y egresos manuales del turno en su puesto (sin gastos de negocio). |
| **Clientes** | Consulta registros según permiso y finalidad. | Accede solo a datos mínimos de una venta propia o en curso. |
| **Reportes** | Consulta y exporta todos los reportes, incluidos costos, márgenes y desempeño. | Consulta reportes agregados de su puesto activo (ventas y productos). Sin costos, márgenes ni exportación. |
| **Configuración, auditoría y CCTV** | Administra usuarios, puestos, medios de pago y mínimos. Consulta auditoría y cámaras. | Accede solo a sus operaciones y alertas autorizadas. Sin acceso a CCTV ni auditoría global. |
