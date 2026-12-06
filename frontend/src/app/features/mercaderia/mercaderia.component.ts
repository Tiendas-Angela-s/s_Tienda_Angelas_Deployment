import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';
import { SessionService } from '../../core/services/session.service';
import { NotifyService } from '../../core/services/notify.service';

// CU-001..CU-007: Catálogo, búsqueda/filtros, clonado sin stock, costos y rangos
@Component({
  selector: 'app-mercaderia',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="card">
      <h3>Catálogo de Mercadería</h3>
      <div class="grid grid-3">
        <input [(ngModel)]="q" placeholder="Buscar por nombre o código..." (input)="cargar()" />
        <select [(ngModel)]="talla" (change)="cargar()">
          <option value="">Todas las tallas</option>
          <option value="S">S</option><option value="M">M</option><option value="L">L</option><option value="XL">XL</option>
        </select>
        <input [(ngModel)]="color" placeholder="Filtrar por color..." (input)="cargar()" />
      </div>
    </div>

    <div class="card table-wrap">
      <table>
        <thead>
          <tr><th>Código</th><th>Producto</th><th>Categoría</th><th>Precio Sugerido</th><th>Rango Permitido</th><th>Variantes</th><th *ngIf="session.esAdmin()">Acciones</th></tr>
        </thead>
        <tbody>
          <tr *ngFor="let p of productos()">
            <td><strong>{{ p.codigo }}</strong></td>
            <td>{{ p.nombre }}</td>
            <td>{{ p.categoria?.nombre }}</td>
            <td>S/ {{ p.precio_sugerido | number:'1.2-2' }}</td>
            <td>S/ {{ p.precio_minimo }} – S/ {{ p.precio_maximo }}</td>
            <td>{{ p.variantes?.length || 0 }} tallas/colores</td>
            <td *ngIf="session.esAdmin()">
              <button class="btn" (click)="clonar(p)">Clonar ficha</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  `
})
export class MercaderiaComponent implements OnInit {
  http = inject(HttpClient);
  session = inject(SessionService);
  notify = inject(NotifyService);
  productos = signal<any[]>([]);
  q = '';
  talla = '';
  color = '';

  ngOnInit() { this.cargar(); }

  cargar() {
    const params: any = {};
    if (this.q) params.q = this.q;
    if (this.talla) params.talla = this.talla;
    if (this.color) params.color = this.color;
    this.http.get<any[]>('/api/v1/productos', { params }).subscribe((r) => this.productos.set(r));
  }

  clonar(prod: any) {
    const nuevoCodigo = prompt(`Nuevo código único para clonar ${prod.codigo}:`, `${prod.codigo}-C`);
    if (!nuevoCodigo) return;
    this.http.post(`/api/v1/productos/${prod.id}/clonar`, { codigo: nuevoCodigo }).subscribe(() => {
      this.notify.show('success', 'Producto clonado sin arrastrar existencias ni historial.');
      this.cargar();
    });
  }
}
