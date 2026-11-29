import { Component, OnInit, inject, input, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import {
  AbstractControl,
  FormBuilder,
  ReactiveFormsModule,
  ValidationErrors,
  ValidatorFn,
  Validators,
} from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { catchError, of } from 'rxjs';
import { ClientsService } from '../../clients/clients.service';
import { readApiError } from '../../core/api-error';
import { ORDER_STATUSES, Order, OrderInput, OrderStatus } from '../order.model';
import { todayIso } from '../order-utils';
import { OrdersService } from '../orders.service';

const STATUS_LABELS: Record<OrderStatus, string> = {
  new: 'Nová',
  in_progress: 'Rozpracovaná',
  done: 'Hotová',
  cancelled: 'Zrušená',
};

export const notInPast: ValidatorFn = (control: AbstractControl): ValidationErrors | null => {
  const value = control.value as string | null;
  if (!value) {
    return null;
  }
  return value < todayIso() ? { notInPast: true } : null;
};

@Component({
  selector: 'app-order-form',
  imports: [ReactiveFormsModule, RouterLink],
  templateUrl: './order-form.html',
})
export class OrderForm implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly ordersService = inject(OrdersService);
  private readonly clientsService = inject(ClientsService);
  private readonly router = inject(Router);

  /** Z parametru routy :id, u nové zakázky chybí. */
  readonly id = input<string>();

  protected readonly statuses = ORDER_STATUSES.map((value) => ({
    value,
    label: STATUS_LABELS[value],
  }));

  protected readonly clients = toSignal(
    this.clientsService.getAllClients().pipe(catchError(() => of([]))),
    { initialValue: [] },
  );
  protected readonly users = toSignal(this.ordersService.users().pipe(catchError(() => of([]))), {
    initialValue: [],
  });

  protected readonly saving = signal(false);
  protected readonly formError = signal<string | null>(null);
  protected readonly order = signal<Order | null>(null);

  protected readonly form = this.fb.group({
    title: this.fb.nonNullable.control('', [Validators.required, Validators.maxLength(190)]),
    description: this.fb.control<string | null>(null, Validators.maxLength(5000)),
    clientId: this.fb.control<number | null>(null, Validators.required),
    assigneeId: this.fb.control<number | null>(null),
    status: this.fb.nonNullable.control<OrderStatus>('new', Validators.required),
    price: this.fb.control<number | null>(null, [Validators.required, Validators.min(0)]),
    dueDate: this.fb.control<string | null>(null, notInPast),
  });

  get isEdit(): boolean {
    return !!this.id();
  }

  ngOnInit(): void {
    const id = this.id();
    if (!id) {
      return;
    }
    this.form.controls.dueDate.removeValidators(notInPast);
    this.ordersService.get(Number(id)).subscribe({
      next: (order) => {
        this.order.set(order);
        this.form.patchValue({
          title: order.title,
          description: order.description,
          clientId: order.client?.id ?? null,
          assigneeId: order.assignee?.id ?? null,
          status: order.status,
          price: order.price,
          dueDate: order.dueDate,
        });
      },
      error: (e: unknown) => this.formError.set(readApiError(e).message),
    });
  }

  protected hasError(field: keyof typeof this.form.controls, error: string): boolean {
    const control = this.form.controls[field];
    return control.hasError(error) && (control.touched || control.dirty);
  }

  protected serverError(field: keyof typeof this.form.controls): string | null {
    const error = this.form.controls[field].getError('server') as string | undefined;
    return error ?? null;
  }

  protected submit(): void {
    this.formError.set(null);
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const value = this.form.getRawValue();
    const input: OrderInput = {
      title: value.title.trim(),
      description: value.description?.trim() || null,
      clientId: value.clientId as number,
      assigneeId: value.assigneeId,
      status: value.status,
      price: Number(value.price),
      dueDate: value.dueDate || null,
    };

    const id = this.id();
    const request = id
      ? this.ordersService.update(Number(id), input)
      : this.ordersService.create(input);

    this.saving.set(true);
    request.subscribe({
      next: (order) => {
        this.saving.set(false);
        void this.router.navigate(['/orders', order.id]);
      },
      error: (e: unknown) => {
        this.saving.set(false);
        const apiError = readApiError(e);
        this.formError.set(apiError.message);
        for (const [field, message] of Object.entries(apiError.errors)) {
          this.form.get(field)?.setErrors({ server: message });
        }
      },
    });
  }
}
