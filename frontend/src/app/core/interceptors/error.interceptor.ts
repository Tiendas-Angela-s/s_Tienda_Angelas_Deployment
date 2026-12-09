import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { catchError, throwError } from 'rxjs';
import { NotifyService } from '../services/notify.service';

// NFRQ-03: Claridad de errores mostrando causa operativa y acción sugerida
export const errorInterceptor: HttpInterceptorFn = (req, next) => {
  const notify = inject(NotifyService);
  return next(req).pipe(
    catchError((err) => {
      const noHayConexion = err?.status === 0;
      const msg = noHayConexion
        ? 'No se pudo conectar con el servidor. Verifique que la API esté activa en http://localhost:8000.'
        : err?.error?.message || 'No se pudo completar la operación. Verifique su conexión o intente de nuevo.';
      const hint = noHayConexion ? 'Compruebe el estado del backend y vuelva a intentarlo.' : err?.error?.action_hint;
      notify.show('error', msg, hint);
      return throwError(() => err);
    })
  );
};
