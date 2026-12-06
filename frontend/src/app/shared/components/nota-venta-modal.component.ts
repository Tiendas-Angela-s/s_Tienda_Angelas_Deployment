import { Component, EventEmitter, Input, Output } from '@angular/core';
import { CommonModule } from '@angular/common';

// CU-025 / FRQ-49, FRQ-50: Vista imprimible de nota de venta con correlativo único
@Component({
  selector: 'app-nota-venta-modal',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="overlay" *ngIf="nota">
      <div class="card ticket">
        <div style="text-align:center; border-bottom:1px dashed #ccc; padding-bottom:8px;">
          <h3 style="margin:0;">{{ nota.tienda }}</h3>
          <div>Nota de Venta: <strong>{{ nota.correlativo }}</strong> (v{{ nota.version }})</div>
          <small>{{ nota.fecha }} — {{ nota.puesto }}</small>
        </div>
        <div style="margin:10px 0; font-size:12px;">
          <div>Atendido por: {{ nota.responsable }}</div>
          <div>Medio de pago: {{ nota.metodo_pago }}</div>
          <div *ngIf="nota.cliente">Cliente: {{ nota.cliente.nombre }} ({{ nota.cliente.contacto || 'Sin contacto' }})</div>
        </div>
        <table>
          <thead><tr><th>Prenda</th><th>Cant</th><th>Neto</th></tr></thead>
          <tbody>
            <tr *ngFor="let it of nota.items">
              <td>{{ it.producto }} ({{ it.talla }}/{{ it.color }})</td>
              <td>{{ it.cantidad }}</td>
              <td>S/ {{ it.subtotal_neto | number:'1.2-2' }}</td>
            </tr>
          </tbody>
        </table>
        <div style="text-align:right; margin-top:10px; font-weight:700;">
          Subtotal: S/ {{ nota.subtotal | number:'1.2-2' }}<br>
          Descuento: -S/ {{ nota.descuento_total | number:'1.2-2' }}<br>
          TOTAL: S/ {{ nota.total | number:'1.2-2' }}
        </div>
        <div style="display:flex; gap:8px; justify-content:flex-end; margin-top:14px;">
          <button class="btn btn-primary" (click)="imprimir()">Imprimir</button>
          <button class="btn" (click)="cerrar.emit()">Cerrar</button>
        </div>
      </div>
    </div>
  `,
  styles: [`
    .overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); display:flex; align-items:center; justify-content:center; padding:16px; z-index:900; }
    .ticket { width:100%; max-width:420px; }
  `]
})
export class NotaVentaModalComponent {
  @Input() nota: any;
  @Output() cerrar = new EventEmitter<void>();
  imprimir() { window.print(); }
}
