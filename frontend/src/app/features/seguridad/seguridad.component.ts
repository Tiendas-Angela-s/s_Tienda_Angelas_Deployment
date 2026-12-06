import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClient } from '@angular/common/http';

// CU-030, CU-031, CU-035, CU-036: Usuarios, Auditoría e Intentos Fallidos
@Component({
  selector: 'app-seguridad',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="card">
      <h3>Usuarios y Roles (CU-030 / CU-031)</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th></tr></thead>
          <tbody>
            <tr *ngFor="let u of usuarios()">
              <td>{{ u.nombre }}</td><td>{{ u.email }}</td><td>{{ u.role?.nombre }}</td><td>{{ u.activo ? 'Activo' : 'Inactivo' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h3>Registro de Auditoría (CU-035 / NFRQ-06)</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Fecha</th><th>Tipo</th><th>Operación</th><th>Usuario ID</th><th>Puesto ID</th></tr></thead>
          <tbody>
            <tr *ngFor="let ev of auditoria()">
              <td>{{ ev.ocurrido_en }}</td><td>{{ ev.tipo }}</td><td>{{ ev.operacion }}</td><td>{{ ev.usuario_id }}</td><td>{{ ev.puesto_id || '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  `
})
export class SeguridadComponent implements OnInit {
  http = inject(HttpClient);
  usuarios = signal<any[]>([]);
  auditoria = signal<any[]>([]);

  ngOnInit() {
    this.http.get<any[]>('/api/v1/seguridad/usuarios').subscribe((r) => this.usuarios.set(r));
    this.http.get<any[]>('/api/v1/seguridad/auditoria').subscribe((r) => this.auditoria.set(r));
  }
}
