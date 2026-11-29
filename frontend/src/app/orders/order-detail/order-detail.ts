import { Component, OnInit, inject, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { readApiError } from '../../core/api-error';
import { Order, OrderNote, OrderStatus } from '../order.model';
import { formatPrice, isOverdue } from '../order-utils';
import { OrdersService } from '../orders.service';

@Component({
  selector: 'app-order-detail',
  imports: [FormsModule, RouterLink],
  templateUrl: './order-detail.html',
})
export class OrderDetail implements OnInit {
  private readonly ordersService = inject(OrdersService);

  /** Z parametru routy :id */
  readonly id = input.required<string>();

  protected readonly order = signal<Order | null>(null);
  protected readonly notes = signal<OrderNote[]>([]);
  protected readonly error = signal<string | null>(null);
  protected readonly noteError = signal<string | null>(null);
  protected noteText = '';

  private readonly statusLabels: Record<OrderStatus, string> = {
    new: 'Nová',
    in_progress: 'Rozpracovaná',
    done: 'Hotová',
    cancelled: 'Zrušená',
  };

  ngOnInit(): void {
    const id = Number(this.id());
    this.ordersService.get(id).subscribe({
      next: (order) => this.order.set(order),
      error: (e: unknown) => this.error.set(readApiError(e).message),
    });
    this.ordersService.notes(id).subscribe({
      next: (notes) => this.notes.set(notes),
    });
  }

  protected addNote(): void {
    const order = this.order();
    if (!order || !this.noteText.trim()) {
      return;
    }
    this.ordersService.addNote(order.id, this.noteText).subscribe({
      next: (note) => {
        this.notes.update((notes) => [note, ...notes]);
        this.noteText = '';
        this.noteError.set(null);
      },
      error: (e: unknown) => {
        const apiError = readApiError(e);
        this.noteError.set(apiError.errors['text'] ?? apiError.message);
      },
    });
  }

  protected statusLabel(status: OrderStatus): string {
    return this.statusLabels[status];
  }

  protected isOverdue(order: Order): boolean {
    return isOverdue(order);
  }

  protected formatPrice(value: number): string {
    return formatPrice(value);
  }

  protected formatDateTime(value: string | null): string {
    if (!value) {
      return '–';
    }
    return new Date(value.replace(' ', 'T')).toLocaleString('cs-CZ', {
      dateStyle: 'medium',
      timeStyle: 'short',
    });
  }
}
