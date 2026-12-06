import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';
import { SessionService } from '../../core/services/session.service';
import { NotifyService } from '../../core/services/notify.service';

// CU-008..CU-013: Stock (existente, reservado, disponible), ajustes y transferencias entre puestos
@Component({
  selector: 'app-inventario',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="card">
      <h3>Existencias por Puesto</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Puesto</th><th>SKU</th><th>Prenda</th><th>Talla/Color</th><th>Saldo</th><th>Reservado</th><th>Disponible</th></tr></thead>
          <tbody>
            <tr *ngFor="let e of existencias()">
              <td>{{ e.puesto?.nombre }}</td>
              <td>{{ e.variante?.sku }}</td>
              <td>{{ e.variante?.producto?.nombre }}</td>
              <td>{{ e.variante?.talla }} / {{ e.variante?.color }}</td>
              <td>{{ e.saldo }}</td>
              <td>{{ e.reservado }}</td>
              <td><strong>{{ e.disponible }}</strong></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h3>Transferencias entre Puestos (CU-011)</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Código</th><th>Origen</th><th>Destino</th><th>Estado</th><th>Acción</th></tr></thead>
          <tbody>
            <tr *ngFor="let t of transferencias()">
              <td>{{ t.codigo }}</td>
              <td>{{ t.puesto_origen?.nombre }}</td>
              <td>{{ t.puesto_destino?.nombre }}</td>
              <td><strong>{{ t.estado }}</strong></td>
              <td>
                <button *ngIf="t.estado === 'pendiente' && t.puesto_destino_id === session.puestoActivo()?.id"
                        class="btn btn-primary" (click)="confirmarRecepcion(t)">Confirmar Recepción</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  `
})
export class InventarioComponent implements OnInit {
  http = inject(HttpClient);
  session = inject(SessionService);
  notify = inject(NotifyService);
  existencias = signal<any[]>([]);
  transferencias = signal<any[]>([]);

  ngOnInit() { this.cargar(); }

  cargar() {
    this.http.get<any[]>('/api/v1/inventario/stock').subscribe((r) => this.existencias.set(r));
    this.http.get<any[]>('/api/v1/transferencias').subscribe((r) => this.transferencias.set(r));
  }

  confirmarRecepcion(t: any) {
    const conteos: Record<number, number> = {};
    for (const d of t.detalles || []) {
      const val = prompt(`Cantidad recibida para variante #${d.variante_id} (enviadas: ${d.cantidad_solicitada}):`, String(d.cantidad_solicitada));
      if (val === null) return;
      conteos[d.variante_id] = Number(val);
    }
    this.http.post(`/api/v1/transferencias/${t.id}/recepcion`, { conteos }).subscribe(() => {
      this.notify.show('success', 'Recepción procesada correctamente.');
      this.cargar();
    });
  }
}
