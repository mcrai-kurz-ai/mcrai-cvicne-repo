import { Component, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed, toObservable, toSignal } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { catchError, of, switchMap, tap } from 'rxjs';
import { ClientsService } from '../../clients/clients.service';
import { readApiError } from '../../core/api-error';
import { AuthService } from '../../core/auth.service';
import { ConfirmDialog } from '../../shared/confirm-dialog/confirm-dialog';
import { Pagination } from '../../shared/pagination/pagination';
import {
  ORDER_STATUSES,
  Order,
  OrderListFilter,
  OrderListResponse,
  OrderStatus,
} from '../order.model';
import { formatPrice, isOverdue } from '../order-utils';
import { OrdersService } from '../orders.service';

const STATUS_LABELS: Record<OrderStatus, string> = {
  new: 'Nová',
  in_progress: 'Rozpracovaná',
  done: 'Hotová',
  cancelled: 'Zrušená',
};

@Component({
  selector: 'app-order-list',
  imports: [FormsModule, RouterLink, Pagination, ConfirmDialog],
  templateUrl: './order-list.html',
})
export class OrderList {
  private readonly ordersService = inject(OrdersService);
  private readonly clientsService = inject(ClientsService);
  private readonly auth = inject(AuthService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  protected readonly perPageOptions = [10, 20, 50];
  protected readonly statuses = ORDER_STATUSES;

  protected readonly filter = signal<OrderListFilter>({ page: 1, perPage: 20 });
  protected readonly loading = signal(false);
  protected readonly error = signal<string | null>(null);

  // Hromadná změna stavu
  protected readonly selectedIds = signal<ReadonlySet<number>>(new Set());
  protected readonly targetStatus = signal<OrderStatus | null>(null);
  protected readonly saving = signal(false);
  protected readonly confirmOpen = signal(false);
  /** Hlášky se mažou jen v akcích uživatele, ne při načítání seznamu. */
  protected readonly notice = signal<string | null>(null);
  protected readonly bulkError = signal<string | null>(null);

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
        this.selectedIds.set(new Set());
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

  protected readonly selectedCount = computed(() => this.selectedIds().size);
  protected readonly allOnPageSelected = computed(() => {
    const orders = this.orders();
    const selected = this.selectedIds();
    return orders.length > 0 && orders.every((o) => selected.has(o.id));
  });
  protected readonly someSelected = computed(
    () => this.selectedCount() > 0 && !this.allOnPageSelected(),
  );
  protected readonly confirmMessage = computed(() => {
    const target = this.targetStatus();
    return target
      ? `Změnit stav vybraných zakázek (${this.selectedCount()}) na „${STATUS_LABELS[target]}“?`
      : '';
  });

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

  protected changePerPage(perPage: number): void {
    this.clearMessages();
    this.filter.update((f) => ({ ...f, perPage, page: 1 }));
  }

  protected toggle(id: number): void {
    this.clearMessages();
    this.selectedIds.update((ids) => {
      const next = new Set(ids);
      if (!next.delete(id)) {
        next.add(id);
      }
      return next;
    });
  }

  protected toggleAll(): void {
    this.clearMessages();
    this.selectedIds.set(
      this.allOnPageSelected() ? new Set() : new Set(this.orders().map((o) => o.id)),
    );
  }

  protected openConfirm(): void {
    if (!this.targetStatus() || this.selectedCount() === 0 || this.saving()) {
      return;
    }
    this.clearMessages();
    this.confirmOpen.set(true);
  }

  protected cancelConfirm(): void {
    this.confirmOpen.set(false);
  }

  protected confirmBulkChange(): void {
    const target = this.targetStatus();
    this.confirmOpen.set(false);
    if (!target) {
      return;
    }

    this.saving.set(true);
    this.ordersService.bulkChangeStatus([...this.selectedIds()], target).subscribe({
      next: ({ changed }) => {
        this.saving.set(false);
        this.notice.set(`Stav změněn. Počet změněných zakázek: ${changed}.`);
        this.selectedIds.set(new Set());
        this.filter.update((f) => ({ ...f }));
      },
      error: (e: unknown) => {
        this.saving.set(false);
        const { message, errors } = readApiError(e);
        this.bulkError.set(errors['ids'] ?? errors['status'] ?? message);
      },
    });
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

  private clearMessages(): void {
    this.notice.set(null);
    this.bulkError.set(null);
  }

  private navigate(changes: { page: number }): void {
    this.clearMessages();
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
