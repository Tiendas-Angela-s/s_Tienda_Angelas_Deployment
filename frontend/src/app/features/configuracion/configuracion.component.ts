import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClient } from '@angular/common/http';

// CU-027, CU-028, CU-029, CU-045: Puestos, Métodos de pago, Mínimos y Promociones
@Component({
  selector: 'app-configuracion',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="grid grid-2">
      <div class="card">
        <h3>Puestos de Venta (CU-029)</h3>
        <ul>
          <li *ngFor="let p of puestos()">{{ p.codigo }} — {{ p.nombre }} ({{ p.activo ? 'Activo' : 'Inactivo' }})</li>
        </ul>
      </div>
      <div class="card">
        <h3>Métodos de Pago (CU-028)</h3>
        <ul>
          <li *ngFor="let m of metodos()">{{ m.nombre }} ({{ m.activo ? 'Activo' : 'Inactivo' }})</li>
        </ul>
      </div>
    </div>
  `
})
export class ConfiguracionComponent implements OnInit {
  http = inject(HttpClient);
  puestos = signal<any[]>([]);
  metodos = signal<any[]>([]);

  ngOnInit() {
    this.http.get<any[]>('/api/v1/configuracion/puestos').subscribe((r) => this.puestos.set(r));
    this.http.get<any[]>('/api/v1/configuracion/metodos-pago').subscribe((r) => this.metodos.set(r));
  }
}
