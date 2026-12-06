import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClient } from '@angular/common/http';

// CU-037 / FRQ-83 / NFRQ-07: Acceso a cámaras independiente de ventas e inventario
@Component({
  selector: 'app-cctv',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center;">
        <h3>Cámaras de Seguridad — Solo Administradora (CU-037)</h3>
        <button class="btn" (click)="cargar()">Reintentar conexión</button>
      </div>

      <div *ngIf="aviso()" class="card" style="background:#fef3c7; border-color:#f59e0b;">
        {{ aviso() }}
      </div>

      <div class="grid grid-3">
        <div *ngFor="let c of camaras()" class="card">
          <strong>{{ c.nombre }}</strong>
          <div style="color:var(--muted); margin:4px 0;">{{ c.puesto?.nombre }}</div>
          <a class="btn btn-primary" [href]="c.url_visor" target="_blank" rel="noopener">Abrir visor autorizado</a>
        </div>
      </div>
    </div>
  `
})
export class CctvComponent implements OnInit {
  http = inject(HttpClient);
  aviso = signal<string | null>(null);
  camaras = signal<any[]>([]);

  ngOnInit() { this.cargar(); }

  cargar() {
    this.http.get<any>('/api/v1/cctv/camaras').subscribe((res) => {
      this.aviso.set(res.aviso || null);
      this.camaras.set(res.camaras || []);
    });
  }
}
