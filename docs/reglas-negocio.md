# Reglas de Negocio — Tienda Angela's

1. **Catálogo y Variantes (FRQ-01..FRQ-13, FRQ-84):**
   - El catálogo es común para los 3 puestos.
   - Cada variante posee SKU único y combinación única `(producto_id, talla, color)`.
   - Al clonar un producto (FRQ-08 / CU-001), se genera nuevo identificador/SKU y **no se copian existencias ni historial**.
   - El rango de precios exige `precio_minimo <= precio_maximo`.
   - El costo unitario vigente al confirmar una venta se copia como `costo_unitario_historico` en el detalle de venta (FRQ-13).

2. **Inventario y Transferencias (FRQ-14..FRQ-24, FRQ-81, FRQ-82):**
   - `disponible = saldo - reservado`; ambos siempre `>= 0`.
   - Los ajustes de stock (FRQ-15 / CU-010) exigen motivo y no pueden dejar `saldo < reservado`.
   - Transferencias (FRQ-17..19 / CU-011): origen y destino deben ser distintos y activos. Al registrar, reserva unidades en origen (`pendiente`). Al confirmar recepción exacta en destino, descuenta origen, libera reserva e incrementa destino una sola vez (idempotente). Si hay diferencia, pasa a `en_revision` manteniendo la reserva hasta resolución administrativa.
   - Precedencia de stock mínimo (FRQ-22 / CU-027): `Variante > Producto > Categoría > General`.
   - Alertas (CU-014, CU-015): Agotamiento (`disponible = 0`) prevalece sobre stock bajo. Tallas clave **M** y **L** tienen prioridad (FRQ-81). Sin duplicados activos por variante y puesto. Estancamiento a los **7 días** sin ventas con stock disponible (FRQ-82), sin alterar precios automáticamente.

3. **Ventas, Caja y Correcciones (FRQ-25..FRQ-52, FRQ-67..69, FRQ-85):**
   - Solo una caja abierta por puesto (FRQ-42 / CU-023).
   - Confirmación de venta (CU-017): valida sesión operativa, caja abierta, método de pago activo y stock disponible; usa clave de operación (`clave_operacion`) para idempotencia (PC-02).
   - Un solo beneficio por venta: descuento porcentual (0-100%), monto fijo (`<= subtotal`) o promoción vigente (CU-019), con distribución determinista del redondeo a 2 decimales.
   - Precio manual fuera de rango (CU-018 / CU-020): advierte al usuario; si se confirma, registra incidencia en `operaciones_inusuales` dentro de la misma transacción.
   - Corrección de venta (CU-022 / FRQ-35..37): solo Administradora, dentro del plazo `T` desde confirmación inicial y con la caja original abierta. Concilia diferencia de stock en puesto original, caja, nueva versión de nota manteniendo correlativo y auditoría.
   - Gastos del negocio (FRQ-44 / CU-024): exclusivos de Administradora; contabilizados una sola vez en ganancias.

4. **Sesiones, Seguridad y Protección de Datos (FRQ-53..FRQ-66, NFRQ-05..07):**
   - Una sola sesión operativa vigente por cuenta (FRQ-62 / CU-033). Varias cuentas distintas pueden operar en un mismo puesto.
   - Cambio de puesto (CU-034) cierra la sesión operativa anterior y crea la nueva en una sola transacción, preservando historial y caja del puesto anterior.
   - Intentos fallidos (FRQ-66 / CU-036): se registran sin almacenar contraseñas, con mensaje genérico y bloqueo temporal al superar el umbral.
   - Fallo en auditoría obligatoria revierte la transacción crítica (NFRQ-06 / CU-035).
   - Minimización de datos de cliente (FRQ-51 / Sección 11.3): venta posible sin cliente; cuando proceda, solo nombre y un dato de contacto.
