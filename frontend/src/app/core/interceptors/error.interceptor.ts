import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { catchError, throwError } from 'rxjs';
import { NotifyService } from '../services/notify.service';

// NFRQ-03: Claridad de errores mostrando causa operativa y acción sugerida
export const errorInterceptor: HttpInterceptorFn = (req, next) => {
  const notify = inject(NotifyService);
  return next(req).pipe(
    catchError((err) => {
      const msg = err?.error?.message || 'No se pudo completar la operación. Verifique su conexión o intente de nuevo.';
      const hint = err?.error?.action_hint;
      notify.show('error', msg, hint);
      return throwError(() => err);
    })
  );
};
