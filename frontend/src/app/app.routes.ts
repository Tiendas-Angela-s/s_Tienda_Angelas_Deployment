import { Routes } from '@angular/router';
import { authGuard } from './core/guards/auth.guard';
import { adminGuard } from './core/guards/admin.guard';
import { MainLayoutComponent } from './layout/main-layout.component';

export const routes: Routes = [
  {
    path: 'acceso',
    loadComponent: () => import('./features/acceso/acceso.component').then((m) => m.AccesoComponent),
  },
  {
    path: '',
    component: MainLayoutComponent,
    canActivate: [authGuard],
    children: [
      { path: '', redirectTo: 'ventas', pathMatch: 'full' },
      { path: 'mercaderia', loadComponent: () => import('./features/mercaderia/mercaderia.component').then((m) => m.MercaderiaComponent) },
      { path: 'inventario', loadComponent: () => import('./features/inventario/inventario.component').then((m) => m.InventarioComponent) },
      { path: 'ventas', loadComponent: () => import('./features/ventas/ventas.component').then((m) => m.VentasComponent) },
      { path: 'caja', loadComponent: () => import('./features/caja/caja.component').then((m) => m.CajaComponent) },
      { path: 'alertas', loadComponent: () => import('./features/alertas/alertas.component').then((m) => m.AlertasComponent) },
      { path: 'reportes', loadComponent: () => import('./features/reportes/reportes.component').then((m) => m.ReportesComponent) },
      { path: 'configuracion', canActivate: [adminGuard], loadComponent: () => import('./features/configuracion/configuracion.component').then((m) => m.ConfiguracionComponent) },
      { path: 'seguridad', canActivate: [adminGuard], loadComponent: () => import('./features/seguridad/seguridad.component').then((m) => m.SeguridadComponent) },
      { path: 'cctv', canActivate: [adminGuard], loadComponent: () => import('./features/cctv/cctv.component').then((m) => m.CctvComponent) },
    ],
  },
  { path: '**', redirectTo: 'acceso' },
];
