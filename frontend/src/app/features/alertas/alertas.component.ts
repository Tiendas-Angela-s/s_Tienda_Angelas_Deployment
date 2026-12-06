import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClient } from '@angular/common/http';

// CU-014, CU-015, CU-016: Alertas de agotamiento, stock bajo (prioridad M/L), estancamiento >7d y reposición
@Component({
  selector: 'app-alertas',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="card">
      <h3>Alertas Activas y Sugerencias de Reposición</h3>
      <div *ngIf="alertas().length === 0">No existen alertas pendientes en este momento.</div>
      <div *ngFor="let a of alertas()" class="card" style="border-left: 4px solid var(--primary);">
        <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px;">
          <strong>{{ a.tipo | uppercase }} {{ a.prioridad_talla_clave ? '★ PRIORIDAD TALLA M/L' : '' }}</strong>
          <small>{{ a.puesto?.nombre || 'Global' }}</small>
        </div>
        <p style="margin:6px 0;">{{ a.mensaje }}</p>
        <small style="color:var(--muted);">{{ a.reposicion?.sugerencia }}</small>
      </div>
    </div>
  `
})
export class AlertasComponent implements OnInit {
  http = inject(HttpClient);
  alertas = signal<any[]>([]);

  ngOnInit() {
    this.http.get<any[]>('/api/v1/alertas').subscribe((r) => this.alertas.set(r));
  }
}
