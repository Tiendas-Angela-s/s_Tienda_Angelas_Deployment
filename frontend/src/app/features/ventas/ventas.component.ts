import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';
import { NotifyService } from '../../core/services/notify.service';
import { SessionService } from '../../core/services/session.service';
import { NotaVentaModalComponent } from '../../shared/components/nota-venta-modal.component';

// CU-017..CU-022, CU-025, CU-026: POS con idempotencia, beneficio único, cliente opcional e historial
@Component({
  selector: 'app-ventas',
  standalone: true,
  imports: [CommonModule, FormsModule, NotaVentaModalComponent],
  template: `
    <div class="grid grid-2">
      <div class="card">
        <h3>Nueva Venta — {{ session.puestoActivo()?.nombre }}</h3>
        <div class="grid">
          <label>Variante
            <select [(ngModel)]="varianteId">
              <option *ngFor="let e of stockPuesto()" [value]="e.variante_id">
                {{ e.variante?.producto?.nombre }} ({{ e.variante?.talla }}/{{ e.variante?.color }}) — Disp: {{ e.disponible }}
              </option>
            </select>
          </label>
          <div class="grid grid-2">
            <label>Cantidad <input type="number" min="1" [(ngModel)]="cantidad" /></label>
            <label>Precio Unitario (S/) <input type="number" step="0.10" [(ngModel)]="precioUnitario" /></label>
          </div>
          <div class="grid grid-2">
            <label>Beneficio único
              <select [(ngModel)]="tipoBeneficio">
                <option value="ninguno">Sin descuento</option>
                <option value="porcentaje">Descuento %</option>
                <option value="monto_fijo">Descuento fijo (S/)</option>
              </select>
            </label>
            <label>Valor beneficio <input type="number" min="0" [(ngModel)]="valorBeneficio" /></label>
          </div>
          <label>Método de pago
            <select [(ngModel)]="metodoPagoId">
              <option *ngFor="let m of metodosPago()" [value]="m.id">{{ m.nombre }}</option>
            </select>
          </label>
          <div class="grid grid-2">
            <label>Cliente (opcional) <input [(ngModel)]="clienteNombre" placeholder="Nombre del cliente" /></label>
            <label>Contacto (opcional) <input [(ngModel)]="clienteContacto" placeholder="Teléfono" /></label>
          </div>
          <button class="btn btn-primary" (click)="confirmarVenta()">Confirmar Venta y Emitir Nota</button>
        </div>
      </div>

      <div class="card">
        <h3>Historial de Ventas Autorizado</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Nota</th><th>Puesto</th><th>Pago</th><th>Total</th><th>Acción</th></tr></thead>
            <tbody>
              <tr *ngFor="let v of historial()">
                <td>{{ v.correlativo }}</td>
                <td>{{ v.puesto }}</td>
                <td>{{ v.metodo_pago }}</td>
                <td><strong>S/ {{ v.total | number:'1.2-2' }}</strong></td>
                <td><button class="btn" (click)="verNota(v.id)">Reimprimir</button></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <app-nota-venta-modal [nota]="notaActiva()" (cerrar)="notaActiva.set(null)" />
  `
})
export class VentasComponent implements OnInit {
  http = inject(HttpClient);
  notify = inject(NotifyService);
  session = inject(SessionService);

  stockPuesto = signal<any[]>([]);
  metodosPago = signal<any[]>([]);
  historial = signal<any[]>([]);
  notaActiva = signal<any>(null);

  varianteId = 1;
  cantidad = 1;
  precioUnitario = 79.9;
  tipoBeneficio = 'ninguno';
  valorBeneficio = 0;
  metodoPagoId = 1;
  clienteNombre = '';
  clienteContacto = '';

  ngOnInit() { this.cargar(); }

  cargar() {
    const pid = this.session.puestoActivo()?.id;
    this.http.get<any[]>('/api/v1/inventario/stock', { params: pid ? { puesto_id: pid } : {} }).subscribe((r) => {
      this.stockPuesto.set(r);
      if (r.length) {
        this.varianteId = r[0].variante_id;
        this.precioUnitario = Number(r[0].variante?.producto?.precio_sugerido || 79.9);
      }
    });
    this.http.get<any[]>('/api/v1/configuracion/metodos-pago').subscribe((m) => this.metodosPago.set(m.filter((x) => x.activo)));
    this.http.get<any>('/api/v1/ventas').subscribe((r) => this.historial.set(r.data || r));
  }

  confirmarVenta() {
    const payload: any = {
      clave_operacion: `OP-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
      metodo_pago_id: Number(this.metodoPagoId),
      tipo_beneficio: this.tipoBeneficio,
      valor_beneficio: Number(this.valorBeneficio),
      items: [{ variante_id: Number(this.varianteId), cantidad: Number(this.cantidad), precio_unitario: Number(this.precioUnitario) }],
    };
    if (this.clienteNombre.trim()) {
      payload.cliente = { nombre: this.clienteNombre.trim(), contacto: this.clienteContacto.trim() || null };
    }
    this.http.post<any>('/api/v1/ventas', payload).subscribe((res) => {
      const venta = res.data || res;
      this.notify.show('success', `Venta confirmada (${venta.correlativo}) por S/ ${venta.total}.`);
      this.verNota(venta.id);
      this.cargar();
    });
  }

  verNota(ventaId: number) {
    this.http.get<any>(`/api/v1/ventas/${ventaId}/nota`).subscribe((n) => this.notaActiva.set(n.contenido_snapshot));
  }
}
