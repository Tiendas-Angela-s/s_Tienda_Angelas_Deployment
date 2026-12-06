# Contrato de Integración API REST (`/api/v1`) — Sección 8.3

Todas las respuestas usan JSON. Los errores retornan causa operativa clara (`message`, `code`, `action_hint`) conforme a NFRQ-03.

## Autenticación y Sesión Operativa (CU-032..CU-034)
- `POST /api/v1/auth/login` — Autentica credenciales (mensaje genérico en error, registra intento fallido sin contraseña).
- `POST /api/v1/sesion/puesto` — Inicia sesión operativa en puesto o cambia de puesto en una transacción (impide sesiones simultáneas por cuenta).
- `POST /api/v1/auth/logout` — Cierra sesión operativa y de autenticación.
- `GET /api/v1/auth/me` — Contexto actual (usuario, rol, permisos, puesto activo, estado de caja).

## Mercadería (CU-001..CU-008)
- `GET /api/v1/productos` — Buscar y filtrar catálogo por texto, categoría, talla, color.
- `POST /api/v1/productos` — Registrar producto con variantes y atributos (Admin).
- `POST /api/v1/productos/{id}/clonar` — Clonar ficha sin copiar existencias ni historial (Admin).
- `PUT /api/v1/productos/{id}` — Editar ficha sin alterar ventas/movimientos históricos (Admin).
- `PUT /api/v1/productos/{id}/costo-rango` — Registrar costo vigente y rango min/max (Admin).
- `GET|POST|PUT /api/v1/proveedores` — Gestión de proveedores y vínculo con productos (Admin).
- `GET|POST /api/v1/atributos` y `/api/v1/categorias` — Gestión de atributos y categorías (Admin).

## Inventario y Transferencias (CU-009..CU-016)
- `GET /api/v1/inventario/stock` — Existente, reservado y disponible por variante y puesto.
- `POST /api/v1/inventario/ingresos` — Ingreso de mercadería (Admin).
- `POST /api/v1/inventario/ajustes` — Ajuste motivado validando `saldo >= reservado` (Admin).
- `GET /api/v1/inventario/movimientos` — Historial filtrado de movimientos (Admin).
- `GET|POST /api/v1/transferencias` — Listar y solicitar transferencia con reserva en origen.
- `POST /api/v1/transferencias/{id}/recepcion` — Confirmar recepción en destino (idempotente; discrepancia -> `en_revision`).
- `POST /api/v1/transferencias/{id}/resolver` — Resolver o cancelar incidencia con justificación (Admin).
- `GET /api/v1/alertas` — Alertas de agotamiento, stock bajo (prioridad M/L), estancamiento (>7 días) y sugerencia de reposición.

## Ventas, Caja, Notas y Clientes (CU-017..CU-026)
- `POST /api/v1/ventas` — Confirmar venta transaccional con `clave_operacion` idempotente.
- `GET /api/v1/ventas` — Historial filtrado (Vendedora restringida a sus propias ventas en servidor).
- `PUT /api/v1/ventas/{id}/corregir` — Corregir venta confirmada dentro de plazo `T` y con caja abierta (Admin).
- `GET /api/v1/ventas/{id}/nota` — Consultar/reimprimir nota de venta vigente con correlativo único.
- `GET /api/v1/ventas/operaciones-inusuales` — Incidencias de precios fuera de rango (Admin).
- `POST /api/v1/caja/abrir` | `POST /api/v1/caja/cerrar` | `GET /api/v1/caja/actual` — Gestión de turno y arqueo.
- `POST /api/v1/caja/movimientos` — Ingresos/egresos manuales y gastos de negocio (gastos solo Admin).
- `GET|POST /api/v1/clientes` — Registro opcional con minimización de datos.

## Configuración, Seguridad, Reportes y CCTV (CU-027..CU-045)
- `GET|POST|PUT|PATCH /api/v1/configuracion/puestos`
- `GET|POST|PUT|PATCH /api/v1/configuracion/metodos-pago`
- `GET|POST /api/v1/configuracion/stock-minimos`
- `GET|POST|PATCH /api/v1/configuracion/promociones`
- `GET|POST|PUT|PATCH /api/v1/seguridad/usuarios` | `/roles` | `/auditoria` | `/intentos-fallidos`
- `GET /api/v1/reportes/ventas` | `/productos-ranking` | `/ganancias` | `/inventario` | `/desempeno`
- `GET /api/v1/cctv/camaras` — Acceso administrativo independiente del flujo comercial.
