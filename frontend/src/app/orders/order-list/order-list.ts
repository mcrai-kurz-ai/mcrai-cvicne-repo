import { Component, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed, toObservable, toSignal } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { catchError, of, switchMap, tap } from 'rxjs';
import { ClientsService } from '../../clients/clients.service';
import { AuthService } from '../../core/auth.service';
import { Pagination } from '../../shared/pagination/pagination';
import { Order, OrderListFilter, OrderListResponse, OrderStatus } from '../order.model';
import { formatPrice, isOverdue } from '../order-utils';
import { OrdersService } from '../orders.service';

const STATUS_LABELS: Record<OrderStatus, string> = {
  new: 'Nová',
  in_progress: 'Rozpracovaná',
  done: 'Hotová',
  cancelled: 'Zrušená',
};

/** Dnešní datum v lokálním čase ve tvaru RRRR-MM-DD (bez převodu na UTC). */
function todayIso(): string {
  const now = new Date();
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}

function downloadBlob(blob: Blob, fileName: string): void {
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = fileName;
  link.click();
  URL.revokeObjectURL(url);
}

@Component({
  selector: 'app-order-list',
  imports: [FormsModule, RouterLink, Pagination],
  templateUrl: './order-list.html',
})
export class OrderList {
  private readonly ordersService = inject(OrdersService);
  private readonly clientsService = inject(ClientsService);
  private readonly auth = inject(AuthService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly perPageOptions = [10, 20, 50];

  protected readonly filter = signal<OrderListFilter>({ page: 1, perPage: 20 });
  protected readonly loading = signal(false);
  protected readonly exporting = signal(false);
  protected readonly error = signal<string | null>(null);

  protected searchText = '';
  protected clientId: number | null = null;
  protected onlyMine = false;

  protected readonly clients = toSignal(
    this.clientsService.getAllClients().pipe(catchError(() => of([]))),
    { initialValue: [] },
  );

  protected readonly result = toSignal(
    toObservable(this.filter).pipe(
      tap(() => {
        this.loading.set(true);
        this.error.set(null);
      }),
      switchMap((filter) =>
        this.ordersService.list(filter).pipe(
          catchError(() => {
            this.error.set('Zakázky se nepodařilo načíst.');
            return of<OrderListResponse | null>(null);
          }),
        ),
      ),
      tap(() => this.loading.set(false)),
    ),
    { initialValue: null },
  );

  protected readonly orders = computed(() => this.result()?.items ?? []);

  constructor() {
    this.route.queryParamMap.pipe(takeUntilDestroyed()).subscribe((params) => {
      const clientId = Number(params.get('clientId')) || null;
      const mine = params.get('mine') === '1';
      this.clientId = clientId;
      this.onlyMine = mine;
      this.searchText = params.get('q') ?? '';
      this.filter.update((f) => ({
        ...f,
        page: Number(params.get('page')) || 1,
        q: this.searchText || undefined,
        clientId,
        assignedTo: mine ? (this.auth.user()?.id ?? null) : null,
      }));
    });
  }

  protected applyFilter(): void {
    this.navigate({ page: 1 });
  }

  protected resetFilter(): void {
    this.searchText = '';
    this.clientId = null;
    this.onlyMine = false;
    this.navigate({ page: 1 });
  }

  protected changePage(page: number): void {
    this.navigate({ page });
  }

  protected exportCsv(): void {
    this.exporting.set(true);
    this.error.set(null);
    this.ordersService.exportCsv(this.filter()).subscribe({
      next: (blob) => {
        this.exporting.set(false);
        downloadBlob(blob, `zakazky-${todayIso()}.csv`);
      },
      error: () => {
        this.exporting.set(false);
        this.error.set('Export se nepodařil.');
      },
    });
  }

  protected changePerPage(perPage: number): void {
    this.filter.update((f) => ({ ...f, perPage, page: 1 }));
  }

  protected statusLabel(status: OrderStatus): string {
    return STATUS_LABELS[status] ?? status;
  }

  protected isOverdue(order: Order): boolean {
    return isOverdue(order);
  }

  protected formatPrice(value: number): string {
    return formatPrice(value);
  }

  protected formatDate(value: string | null): string {
    if (!value) {
      return '–';
    }
    const [year, month, day] = value.split('-');
    return `${Number(day)}. ${Number(month)}. ${year}`;
  }

  private navigate(changes: { page: number }): void {
    void this.router.navigate([], {
      relativeTo: this.route,
      queryParams: {
        page: changes.page > 1 ? changes.page : null,
        q: this.searchText.trim() || null,
        clientId: this.clientId || null,
        mine: this.onlyMine ? 1 : null,
      },
    });
  }
}
