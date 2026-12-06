# Tienda Angela's — Sistema Integral de Gestión de Inventarios y Ventas

Proyecto desarrollado según la documentación de Ingeniería de Software (UNJBG — Escuela Profesional de Ingeniería en Informática y Sistemas, Tacna - Perú).

## Equipo del Proyecto (Desarrolladores ESIS)
- **Alison Khiara Flores Hallasi** — Jefe de proyecto
- **Patricia Mireya Aduvire Huanca** — Analista Funcional / QA
- **River Calizaya Pariguana** — Líder técnico / Code Review
- **Pedro Pablo Ninaja Medina** — Developer Frontend / Backend

## Interesados Directos (Tienda Angela's)
- **Rosa Flores Sacari** — Administradora del sistema
- **Vendedoras** — Operadoras de venta (3 puestos independientes)

## Arquitectura (Sección 8)
- **Frontend:** Angular (SPA responsiva desde 360px — NFRQ-02) con proxy `/api`
- **Backend:** Laravel (PHP 8.3) API REST modular en `/api/v1`
- **Base de datos:** PostgreSQL 16 en red privada con volumen persistente y transacciones con bloqueo de saldos
- **Scheduler:** Proceso programado basado en la imagen de Laravel para respaldos diarios (NFRQ-04) y detección de prendas estancadas > 7 días (CU-015 / FRQ-82)
- **CCTV:** Integración desacoplada del proveedor externo (NFRQ-07 / CU-037)

## Estructura de Carpetas (Sección 8.4)
```text
tienda-angelas/
├── README.md
├── compose.yaml
├── .env.example
├── docs/
├── infra/
│   ├── docker/
│   └── respaldos/
├── backend/
│   ├── app/
│   │   ├── Http/ (Controllers/Api/V1, Requests, Middleware, Resources)
│   │   ├── Models/
│   │   ├── Policies/
│   │   ├── Services/
│   │   └── Console/Commands/
│   ├── database/ (migrations, factories, seeders)
│   ├── routes/ (api.php, console.php)
│   └── tests/ (Feature, Unit)
└── frontend/
    ├── proxy.conf.json
    └── src/app/
        ├── core/
        ├── layout/
        ├── shared/
        └── features/
```

## Puesta en Marcha con Docker Compose
1. Copiar variables de entorno:
   ```bash
   cp .env.example .env
   ```
2. Levantar el entorno completo:
   ```bash
   docker compose up -d --build
   ```
3. Ejecutar migraciones y datos iniciales (3 puestos, roles, cuentas de Rosa Flores y vendedoras, catálogo base):
   ```bash
   docker compose exec backend php artisan migrate --seed
   ```
4. Acceder a la aplicación:
   - **Frontend Angular:** http://localhost:4200
   - **API Laravel v1:** http://localhost:8000/api/v1/health

## Credenciales Iniciales (Entorno de Pruebas / QA)
- **Administradora:** `rosa.flores@tiendaangelas.pe` / `AdminAngelas2026!`
- **Vendedora Puesto 1:** `vendedora1@tiendaangelas.pe` / `VentaAngelas2026!`
- **Vendedora Puesto 2:** `vendedora2@tiendaangelas.pe` / `VentaAngelas2026!`
- **Vendedora Puesto 3:** `vendedora3@tiendaangelas.pe` / `VentaAngelas2026!`
