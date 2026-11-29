import { HttpClient } from '@angular/common/http';
import { Component, inject } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { RouterLink } from '@angular/router';
import { catchError, of } from 'rxjs';
import { AuthService } from '../core/auth.service';
import { OrderStatus } from '../orders/order.model';
import { formatAmount } from '../shared/legacy-format';

interface DashboardData {
  byStatus: Record<OrderStatus, number>;
  overdue: number;
  myOpen: number;
  openValue: number;
}

@Component({
  selector: 'app-dashboard',
  imports: [RouterLink],
  templateUrl: './dashboard.html',
})
export class Dashboard {
  private readonly http = inject(HttpClient);
  protected readonly auth = inject(AuthService);

  protected readonly data = toSignal(
    this.http.get<DashboardData>('/api/dashboard').pipe(catchError(() => of(null))),
    { initialValue: null },
  );

  protected readonly formatAmount = formatAmount;
}
