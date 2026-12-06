import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClient } from '@angular/common/http';
import { SessionService } from '../../core/services/session.service';

// CU-038..CU-044: Ranking por rol, ganancias/gastos/márgenes (solo Admin) e impresión
@Component({
  selector: 'app-reportes',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="card" *ngIf="session.esAdmin() && ganancias() as g">
      <div style="display:flex; justify-content:space-between; align-items:center;">
        <h3>Reporte de Ganancias, Gastos y Márgenes (CU-041)</h3>
        <button class="btn btn-primary" (click)="imprimir()">Imprimir / Exportar</button>
      </div>
      <div class="grid grid-3">
        <div class="card">Ingresos Netos: <strong>S/ {{ g.ingreso_neto_total | number:'1.2-2' }}</strong></div>
        <div class="card">Costo Histórico: <strong>S/ {{ g.costo_historico_total | number:'1.2-2' }}</strong></div>
        <div class="card">Gastos Operativos: <strong>S/ {{ g.gastos_operativos | number:'1.2-2' }}</strong></div>
        <div class="card">Ganancia del Período: <strong>S/ {{ g.ganancia_periodo | number:'1.2-2' }}</strong></div>
      </div>
    </div>

    <div class="card">
      <h3>Productos Más Vendidos (CU-039)</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Producto</th><th>Unidades Vendidas</th><th>Total Ventas</th></tr></thead>
          <tbody>
            <tr *ngFor="let p of ranking()">
              <td>{{ p.nombre }}</td>
              <td>{{ p.unidades_vendidas }}</td>
              <td>S/ {{ p.total_ventas | number:'1.2-2' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  `
})
export class ReportesComponent implements OnInit {
  http = inject(HttpClient);
  session = inject(SessionService);
  ganancias = signal<any>(null);
  ranking = signal<any[]>([]);

  ngOnInit() {
    this.http.get<any>('/api/v1/reportes/productos-ranking').subscribe((r) => this.ranking.set(r.mas_vendidos || []));
    if (this.session.esAdmin()) {
      this.http.get<any>('/api/v1/reportes/ganancias').subscribe((g) => this.ganancias.set(g));
    }
  }

  imprimir() { window.print(); }
}
