import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map } from 'rxjs';
import {
  EntityRef,
  Order,
  OrderInput,
  OrderListFilter,
  OrderListResponse,
  OrderNote,
} from './order.model';

@Injectable({ providedIn: 'root' })
export class OrdersService {
  private readonly http = inject(HttpClient);

  list(filter: OrderListFilter): Observable<OrderListResponse> {
    const params = this.filterParams(filter)
      .set('page', filter.page)
      .set('perPage', filter.perPage);
    return this.http.get<OrderListResponse>('/api/orders', { params });
  }

  /** CSV soubor se zakázkami odpovídajícími filtru (bez stránkování). */
  exportCsv(filter: OrderListFilter): Observable<Blob> {
    return this.http.get('/api/orders/export', {
      params: this.filterParams(filter),
      responseType: 'blob',
    });
  }

  get(id: number): Observable<Order> {
    return this.http.get<Order>(`/api/orders/${id}`);
  }

  create(input: OrderInput): Observable<Order> {
    return this.http.post<Order>('/api/orders', input);
  }

  update(id: number, input: Partial<OrderInput>): Observable<Order> {
    return this.http.put<Order>(`/api/orders/${id}`, input);
  }

  notes(orderId: number): Observable<OrderNote[]> {
    return this.http
      .get<{ items: OrderNote[] }>(`/api/orders/${orderId}/notes`)
      .pipe(map((response) => response.items));
  }

  addNote(orderId: number, text: string): Observable<OrderNote> {
    return this.http.post<OrderNote>(`/api/orders/${orderId}/notes`, { text });
  }

  users(): Observable<EntityRef[]> {
    return this.http
      .get<{ items: EntityRef[] }>('/api/users')
      .pipe(map((response) => response.items));
  }

  private filterParams(filter: OrderListFilter): HttpParams {
    let params = new HttpParams();
    if (filter.q) {
      params = params.set('q', filter.q);
    }
    if (filter.clientId) {
      params = params.set('clientId', filter.clientId);
    }
    if (filter.assignedTo) {
      params = params.set('assignedTo', filter.assignedTo);
    }
    return params;
  }
}
