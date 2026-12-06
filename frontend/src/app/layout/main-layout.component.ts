import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { SessionService } from '../core/services/session.service';
import { NotifyService } from '../core/services/notify.service';

@Component({
  selector: 'app-main-layout',
  standalone: true,
  imports: [CommonModule, RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    <div class="shell">
      <header class="topbar">
        <div class="brand">
          <strong>Tienda Angela's</strong>
          <span class="badge">{{ session.user()?.role?.nombre }}</span>
        </div>
        <div class="controls">
          <select [value]="session.puestoActivo()?.id" (change)="cambiarPuesto($event)" aria-label="Puesto activo">
            <option *ngFor="let p of session.puestosAutorizados()" [value]="p.id">{{ p.nombre }}</option>
          </select>
          <button class="btn" (click)="salir()">Salir</button>
        </div>
      </header>

      <nav class="nav">
        <a routerLink="/ventas" routerLinkActive="active">Ventas y Notas</a>
        <a routerLink="/caja" routerLinkActive="active">Caja</a>
        <a routerLink="/mercaderia" routerLinkActive="active">Mercadería</a>
        <a routerLink="/inventario" routerLinkActive="active">Inventario</a>
        <a routerLink="/alertas" routerLinkActive="active">Alertas</a>
        <a routerLink="/reportes" routerLinkActive="active">Reportes</a>
        <ng-container *ngIf="session.esAdmin()">
          <a routerLink="/configuracion" routerLinkActive="active">Configuración</a>
          <a routerLink="/seguridad" routerLinkActive="active">Seguridad</a>
          <a routerLink="/cctv" routerLinkActive="active">CCTV</a>
        </ng-container>
      </nav>

      <main class="content">
        <router-outlet />
      </main>
    </div>
  `,
  styles: [`
    .topbar { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; padding:12px 16px; background:var(--primary); color:#fff; }
    .brand { display:flex; align-items:center; gap:8px; }
    .badge { background:rgba(255,255,255,.2); padding:2px 8px; border-radius:99px; font-size:12px; }
    .controls { display:flex; gap:8px; align-items:center; }
    .controls select { width:auto; background:#fff; }
    .nav { display:flex; gap:4px; overflow-x:auto; padding:8px 16px; background:#fff; border-bottom:1px solid var(--border); }
    .nav a { text-decoration:none; color:var(--text); padding:6px 10px; border-radius:8px; white-space:nowrap; font-weight:500; }
    .nav a.active { background:var(--primary); color:#fff; }
    .content { padding:16px; max-width:1280px; margin:0 auto; }
  `]
})
export class MainLayoutComponent {
  session = inject(SessionService);
  notify = inject(NotifyService);
  router = inject(Router);

  cambiarPuesto(event: Event) {
    const id = Number((event.target as HTMLSelectElement).value);
    this.session.seleccionarOCambiarPuesto(id, true).subscribe((res) => {
      this.notify.show('info', `Puesto cambiado a ${res.sesion?.puesto?.nombre}.`, res.aviso || undefined);
    });
  }

  salir() {
    this.session.logout().subscribe(() => this.router.navigate(['/acceso']));
  }
}
