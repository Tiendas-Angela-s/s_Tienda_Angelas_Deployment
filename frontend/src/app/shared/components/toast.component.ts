import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-toast',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div *ngIf="notify.current() as msg" class="toast" [class]="msg.type">
      <strong>{{ msg.message }}</strong>
      <div *ngIf="msg.hint" style="font-size: 12px; margin-top: 4px;">{{ msg.hint }}</div>
    </div>
  `,
  styles: [`
    .toast {
      position: fixed; bottom: 16px; right: 16px; max-width: 360px; z-index: 9999;
      padding: 12px 16px; border-radius: 10px; color: #fff; box-shadow: 0 8px 24px rgba(0,0,0,.2);
    }
    .success { background: #059669; }
    .error { background: #dc2626; }
    .warning { background: #d97706; }
    .info { background: #2563eb; }
  `]
})
export class ToastComponent {
  notify = inject(NotifyService);
}
