import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter, Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { HttpErrorResponse } from '@angular/common/http';
import { ClientsService } from '../../clients/clients.service';
import { Order } from '../order.model';
import { OrdersService } from '../orders.service';
import { OrderForm } from './order-form';

describe('OrderForm', () => {
  let fixture: ComponentFixture<OrderForm>;
  let ordersService: {
    users: ReturnType<typeof vi.fn>;
    get: ReturnType<typeof vi.fn>;
    create: ReturnType<typeof vi.fn>;
    update: ReturnType<typeof vi.fn>;
  };

  const savedOrder = { id: 42, number: 'Z-2026-0042' } as Order;

  beforeEach(async () => {
    ordersService = {
      users: vi.fn(() => of([{ id: 2, name: 'Jana Nováková' }])),
      get: vi.fn(),
      create: vi.fn(() => of(savedOrder)),
      update: vi.fn(() => of(savedOrder)),
    };

    await TestBed.configureTestingModule({
      imports: [OrderForm],
      providers: [
        provideRouter([]),
        { provide: OrdersService, useValue: ordersService },
        {
          provide: ClientsService,
          useValue: { getAllClients: () => of([{ id: 1, name: 'Pekárna U Mlýna s.r.o.' }]) },
        },
      ],
    }).compileComponents();

    fixture = TestBed.createComponent(OrderForm);
    fixture.autoDetectChanges();
    await fixture.whenStable();
  });

  function form() {
    return (fixture.componentInstance as unknown as { form: OrderForm['form'] }).form;
  }

  function submit(): void {
    (fixture.nativeElement as HTMLElement)
      .querySelector('form')!
      .dispatchEvent(new Event('submit'));
  }

  it('does not submit an empty form and shows errors', async () => {
    submit();
    await fixture.whenStable();

    expect(ordersService.create).not.toHaveBeenCalled();
    const text = (fixture.nativeElement as HTMLElement).textContent;
    expect(text).toContain('Vyplňte název.');
    expect(text).toContain('Vyberte klienta.');
    expect(text).toContain('Vyplňte cenu.');
  });

  it('rejects negative price', () => {
    form().controls.price.setValue(-10);
    expect(form().controls.price.hasError('min')).toBe(true);
  });

  it('rejects due date in the past for a new order', () => {
    form().controls.dueDate.setValue('2020-01-01');
    expect(form().controls.dueDate.hasError('notInPast')).toBe(true);
  });

  it('creates order and navigates to its detail', async () => {
    const router = TestBed.inject(Router);
    const navigate = vi.spyOn(router, 'navigate').mockResolvedValue(true);

    form().setValue({
      title: '  Nový web ',
      description: '',
      clientId: 1,
      assigneeId: 2,
      status: 'new',
      price: 15000,
      dueDate: null,
    });
    submit();
    await fixture.whenStable();

    expect(ordersService.create).toHaveBeenCalledWith({
      title: 'Nový web',
      description: null,
      clientId: 1,
      assigneeId: 2,
      status: 'new',
      price: 15000,
      dueDate: null,
    });
    expect(navigate).toHaveBeenCalledWith(['/orders', 42]);
  });

  it('shows validation errors returned by the API', async () => {
    ordersService.create.mockReturnValue(
      throwError(
        () =>
          new HttpErrorResponse({
            status: 422,
            error: { message: 'Zakázku nelze uložit.', errors: { clientId: 'Klient neexistuje.' } },
          }),
      ),
    );

    form().patchValue({ title: 'Web', clientId: 99, price: 100 });
    submit();
    await fixture.whenStable();

    const text = (fixture.nativeElement as HTMLElement).textContent;
    expect(text).toContain('Zakázku nelze uložit.');
    expect(text).toContain('Klient neexistuje.');
  });
});
