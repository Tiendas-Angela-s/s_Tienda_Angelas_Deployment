import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { SessionService } from '../services/session.service';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const token = inject(SessionService).token();
  if (token) {
    req = req.clone({ setHeaders: { Authorization: `Bearer ${token}`, Accept: 'application/json' } });
  }
  return next(req);
};
