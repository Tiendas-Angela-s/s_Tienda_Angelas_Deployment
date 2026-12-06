import { Component, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { SessionService } from '../../core/services/session.service';

// CU-032 Autenticar usuario + CU-033 Iniciar sesión operativa en un puesto
@Component({
  selector: 'app-acceso',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="login-wrap">
      <div class="card login-box">
        <h2 style="margin-top:0; color:var(--primary);">Tienda Angela's</h2>
        <p style="color:var(--muted);">Sistema Integral de Gestión — Tres Puestos</p>

        <form *ngIf="paso() === 1" (ngSubmit)="ingresar()" class="grid">
          <label>Correo electrónico <input [(ngModel)]="email" name="email" type="email" required /></label>
          <label>Contraseña <input [(ngModel)]="password" name="password" type="password" required /></label>
          <button class="btn btn-primary" type="submit">Ingresar</button>
        </form>

        <div *ngIf="paso() === 2" class="grid">
          <p>Bienvenida, <strong>{{ session.user()?.nombre }}</strong>. Seleccione su puesto de operación:</p>
          <button *ngFor="let p of session.puestosAutorizados()" class="btn btn-primary" (click)="elegirPuesto(p.id)">
            {{ p.nombre }} — {{ p.ubicacion }}
          </button>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .login-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center; padding:16px; }
    .login-box { width:100%; max-width:400px; }
  `]
})
export class AccesoComponent {
  session = inject(SessionService);
  router = inject(Router);
  paso = signal(1);
  email = 'rosa.flores@tiendaangelas.pe';
  password = '';

  ingresar() {
    this.session.login(this.email, this.password).subscribe(() => this.paso.set(2));
  }

  elegirPuesto(puestoId: number) {
    this.session.seleccionarOCambiarPuesto(puestoId, false).subscribe(() => this.router.navigate(['/ventas']));
  }
}
