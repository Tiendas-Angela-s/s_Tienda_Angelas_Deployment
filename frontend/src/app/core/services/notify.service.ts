import { Injectable, signal } from '@angular/core';

export interface ToastMsg {
  type: 'success' | 'error' | 'warning' | 'info';
  message: string;
  hint?: string;
}

@Injectable({ providedIn: 'root' })
export class NotifyService {
  current = signal<ToastMsg | null>(null);

  show(type: ToastMsg['type'], message: string, hint?: string) {
    this.current.set({ type, message, hint });
    setTimeout(() => this.current.set(null), 5000);
  }
}
