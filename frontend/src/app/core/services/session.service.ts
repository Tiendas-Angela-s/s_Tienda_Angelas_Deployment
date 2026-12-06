import { Injectable, signal } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { tap } from 'rxjs';

export interface UserContext {
  id: number;
  nombre: string;
  email: string;
  role: { codigo: string; nombre: string };
}

export interface Puesto {
  id: number;
  codigo: string;
  nombre: string;
  ubicacion?: string;
  activo: boolean;
}

@Injectable({ providedIn: 'root' })
export class SessionService {
  token = signal<string | null>(localStorage.getItem('angelas_token'));
  user = signal<UserContext | null>(JSON.parse(localStorage.getItem('angelas_user') || 'null'));
  puestoActivo = signal<Puesto | null>(JSON.parse(localStorage.getItem('angelas_puesto') || 'null'));
  puestosAutorizados = signal<Puesto[]>(JSON.parse(localStorage.getItem('angelas_puestos') || '[]'));

  constructor(private http: HttpClient) {}

  esAdmin(): boolean {
    return this.user()?.role?.codigo === 'admin';
  }

  login(email: string, password: string) {
    return this.http.post<any>('/api/v1/auth/login', { email, password }).pipe(
      tap((res) => {
        this.token.set(res.token);
        this.user.set(res.user);
        this.puestosAutorizados.set(res.puestos_autorizados || []);
        localStorage.setItem('angelas_token', res.token);
        localStorage.setItem('angelas_user', JSON.stringify(res.user));
        localStorage.setItem('angelas_puestos', JSON.stringify(res.puestos_autorizados || []));
      })
    );
  }

  seleccionarOCambiarPuesto(puestoId: number, esCambio = false) {
    return this.http.post<any>('/api/v1/sesion/puesto', { puesto_id: puestoId, es_cambio: esCambio }).pipe(
      tap((res) => {
        const puesto = res.sesion?.puesto || null;
        this.puestoActivo.set(puesto);
        localStorage.setItem('angelas_puesto', JSON.stringify(puesto));
      })
    );
  }

  logout() {
    return this.http.post('/api/v1/auth/logout', {}).pipe(
      tap(() => {
        this.token.set(null);
        this.user.set(null);
        this.puestoActivo.set(null);
        localStorage.clear();
      })
    );
  }
}
