import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';
import { SessionService } from '../../core/services/session.service';
import { NotifyService } from '../../core/services/notify.service';

// CU-023 Abrir/cerrar caja + CU-024 Movimientos manuales y gastos de negocio
@Component({
  selector: 'app-caja',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="card" *ngIf="!caja(); else cajaAbiertaTpl">
      <h3>Apertura de Caja — {{ session.puestoActivo()?.nombre }}</h3>
      <div class="grid grid-2">
        <label>Efectivo Inicial (S/) <input type="number" step="0.10" [(ngModel)]="efectivoInicial" /></label>
        <div style="display:flex; align-items:flex-end;">
          <button class="btn btn-primary" (click)="abrir()">Abrir Turno de Caja</button>
        </div>
      </div>
    </div>

    <ng-template #cajaAbiertaTpl>
      <div class="grid grid-2">
        <div class="card">
          <h3>Turno Abierto — Efectivo Inicial: S/ {{ caja()?.efectivo_inicial | number:'1.2-2' }}</h3>
          <div class="grid">
            <label>Tipo de Movimiento
              <select [(ngModel)]="tipoMov">
                <option value="ingreso_manual">Ingreso Manual</option>
                <option value="egreso_manual">Egreso Manual</option>
                <option *ngIf="session.esAdmin()" value="gasto_negocio">Gasto del Negocio (Solo Admin)</option>
              </select>
            </label>
            <label>Concepto <input [(ngModel)]="concepto" placeholder="Ej. Sencillo o bolsas" /></label>
            <label>Importe (S/) <input type="number" step="0.10" [(ngModel)]="importe" /></label>
            <button class="btn btn-primary" (click)="registrarMovimiento()">Registrar Movimiento</button>
          </div>
        </div>

        <div class="card">
          <h3>Cierre y Arqueo de Caja</h3>
          <div class="grid">
            <label>Efectivo Contado (S/) <input type="number" step="0.10" [(ngModel)]="efectivoContado" /></label>
            <label>Observación (obligatoria si hay diferencia) <textarea [(ngModel)]="observacion"></textarea></label>
            <button class="btn btn-danger" (click)="cerrar()">Cerrar Caja y Guardar Resumen</button>
          </div>
        </div>
      </div>
    </ng-template>
  `
})
export class CajaComponent implements OnInit {
  http = inject(HttpClient);
  session = inject(SessionService);
  notify = inject(NotifyService);

  caja = signal<any>(null);
  efectivoInicial = 50;
  tipoMov = 'ingreso_manual';
  concepto = '';
  importe = 0;
  efectivoContado = 0;
  observacion = '';

  ngOnInit() { this.cargar(); }

  cargar() {
    this.http.get<any>('/api/v1/caja/actual').subscribe((r) => this.caja.set(r.caja));
  }

  abrir() {
    this.http.post('/api/v1/caja/abrir', { efectivo_inicial: Number(this.efectivoInicial) }).subscribe(() => {
      this.notify.show('success', 'Caja abierta correctamente.');
      this.cargar();
    });
  }

  registrarMovimiento() {
    this.http.post('/api/v1/caja/movimientos', {
      tipo: this.tipoMov, metodo_pago_id: 1, concepto: this.concepto, importe: Number(this.importe)
    }).subscribe(() => {
      this.notify.show('success', 'Movimiento de caja registrado.');
      this.concepto = ''; this.importe = 0;
      this.cargar();
    });
  }

  cerrar() {
    this.http.post<any>('/api/v1/caja/cerrar', {
      efectivo_contado: Number(this.efectivoContado), observacion: this.observacion
    }).subscribe((res) => {
      this.notify.show('info', `Caja cerrada. Esperado: S/ ${res.efectivo_esperado} | Diferencia: S/ ${res.diferencia}`);
      this.cargar();
    });
  }
}
