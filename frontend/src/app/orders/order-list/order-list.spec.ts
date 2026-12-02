import { HttpErrorResponse } from '@angular/common/http';
import { signal } from '@angular/core';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { of, throwError } from 'rxjs';
import { ClientsService } from '../../clients/clients.service';
import { AuthService } from '../../core/auth.service';
import { stubDialogElement } from '../../shared/confirm-dialog/dialog-stub';
import { Order, OrderListResponse } from '../order.model';
import { OrdersService } from '../orders.service';
import { OrderList } from './order-list';

function order(id: number): Order {
  return {
    id,
    number: `Z-2026-000${id}`,
    title: `Zakázka ${id}`,
    description: null,
    status: 'new',
    price: 1000,
    dueDate: null,
    createdAt: '2026-12-01 10:00:00',
    updatedAt: null,
    completedAt: null,
    client: { id: 1, name: 'Klient' },
    assignee: null,
  };
}

function page(items: Order[]): OrderListResponse {
  return { items, total: items.length * 3, page: 1, perPage: 20, pages: items.length ? 3 : 0 };
}

describe('OrderList – hromadná změna stavu', () => {
  let fixture: ComponentFixture<OrderList>;
  let el: HTMLElement;
  let ordersService: {
    list: ReturnType<typeof vi.fn>;
    bulkChangeStatus: ReturnType<typeof vi.fn>;
  };

  async function create(items: Order[] = [order(1), order(2), order(3)]) {
    ordersService.list.mockReturnValue(of(page(items)));
    fixture = TestBed.createComponent(OrderList);
    el = fixture.nativeElement as HTMLElement;
    fixture.autoDetectChanges();
    await fixture.whenStable();
  }

  beforeEach(async () => {
    stubDialogElement();
    ordersService = {
      list: vi.fn(),
      bulkChangeStatus: vi.fn(() => of({ changed: 2 })),
    };

    await TestBed.configureTestingModule({
      imports: [OrderList],
      providers: [
        provideRouter([]),
        { provide: OrdersService, useValue: ordersService },
        { provide: ClientsService, useValue: { getAllClients: () => of([]) } },
        { provide: AuthService, useValue: { user: signal({ id: 2 }) } },
      ],
    }).compileComponents();
  });

  function headerCheckbox(): HTMLInputElement {
    return el.querySelector('input[aria-label="Vybrat vše na stránce"]')!;
  }

  function rowCheckbox(id: number): HTMLInputElement {
    return el.querySelector(`input[aria-label="Vybrat zakázku Z-2026-000${id}"]`)!;
  }

  function bulkBar(): HTMLElement | null {
    return el.querySelector('.bulk-bar');
  }

  function changeButton(): HTMLButtonElement {
    return bulkBar()!.querySelector('button')!;
  }

  function dialog(): HTMLDialogElement {
    return el.querySelector('dialog')!;
  }

  async function click(target: HTMLElement) {
    target.click();
    await fixture.whenStable();
  }

  async function chooseStatus(label: string) {
    const select = bulkBar()!.querySelector('select')!;
    select.selectedIndex = Array.from(select.options).findIndex((o) => o.text.trim() === label);
    select.dispatchEvent(new Event('change'));
    await fixture.whenStable();
  }

  /** Vybere zakázky 1 a 2, zvolí stav a otevře potvrzení. */
  async function prepareChange(label = 'Zrušená') {
    await click(rowCheckbox(1));
    await click(rowCheckbox(2));
    await chooseStatus(label);
    await click(changeButton());
  }

  it('selects a single order', async () => {
    await create();
    expect(bulkBar()).toBeNull();

    await click(rowCheckbox(2));

    expect(rowCheckbox(2).checked).toBe(true);
    expect(rowCheckbox(1).checked).toBe(false);
    expect(bulkBar()!.textContent).toContain('Vybráno: 1');
  });

  it('selects and deselects all orders on the page from the header', async () => {
    await create();

    await click(headerCheckbox());
    expect([1, 2, 3].every((id) => rowCheckbox(id).checked)).toBe(true);
    expect(headerCheckbox().checked).toBe(true);
    expect(bulkBar()!.textContent).toContain('Vybráno: 3');

    await click(headerCheckbox());
    expect([1, 2, 3].some((id) => rowCheckbox(id).checked)).toBe(false);
    expect(bulkBar()).toBeNull();
  });

  it('marks the header checkbox as indeterminate on partial selection', async () => {
    await create();

    await click(rowCheckbox(1));

    expect(headerCheckbox().indeterminate).toBe(true);
    expect(headerCheckbox().checked).toBe(false);
  });

  it('disables the header checkbox on an empty page', async () => {
    await create([]);

    expect(headerCheckbox().checked).toBe(false);
    expect(headerCheckbox().disabled).toBe(true);
  });

  it('enables the change button only after a status is chosen', async () => {
    await create();
    await click(rowCheckbox(1));
    expect(changeButton().disabled).toBe(true);

    await chooseStatus('Hotová');

    expect(changeButton().disabled).toBe(false);
  });

  it('asks for confirmation with the chosen status label', async () => {
    await create();

    await prepareChange('Zrušená');

    expect(dialog().open).toBe(true);
    expect(dialog().textContent).toContain('Změnit stav vybraných zakázek (2) na „Zrušená“?');
    expect(dialog().querySelector('button.primary')!.textContent?.trim()).toBe('Změnit stav');
  });

  it('does nothing when the confirmation is cancelled', async () => {
    await create();
    await prepareChange();

    const cancel = Array.from(dialog().querySelectorAll('button')).find(
      (b) => b.textContent?.trim() === 'Zrušit',
    )!;
    await click(cancel);

    expect(ordersService.bulkChangeStatus).not.toHaveBeenCalled();
    expect(dialog().open).toBe(false);
    expect(bulkBar()!.textContent).toContain('Vybráno: 2');
  });

  it('changes the status, shows a notice, clears selection and reloads', async () => {
    await create();
    expect(ordersService.list).toHaveBeenCalledTimes(1);
    await prepareChange('Zrušená');

    await click(dialog().querySelector<HTMLButtonElement>('button.primary')!);

    expect(ordersService.bulkChangeStatus).toHaveBeenCalledWith([1, 2], 'cancelled');
    expect(dialog().open).toBe(false);
    expect(el.querySelector('.success')!.textContent).toContain(
      'Stav změněn. Počet změněných zakázek: 2.',
    );
    expect(bulkBar()).toBeNull();
    expect(rowCheckbox(1).checked).toBe(false);
    expect(ordersService.list).toHaveBeenCalledTimes(2);
  });

  it('shows the API error and keeps the selection on 422', async () => {
    ordersService.bulkChangeStatus.mockReturnValue(
      throwError(
        () =>
          new HttpErrorResponse({
            status: 422,
            error: {
              message: 'Stav zakázek nelze změnit.',
              errors: { ids: 'Zakázky neexistují: 2.' },
            },
          }),
      ),
    );
    await create();
    await prepareChange();

    await click(dialog().querySelector<HTMLButtonElement>('button.primary')!);

    expect(el.querySelector('.error')!.textContent).toContain('Zakázky neexistují: 2.');
    expect(bulkBar()!.textContent).toContain('Vybráno: 2');
    expect(rowCheckbox(1).checked).toBe(true);
    expect(changeButton().disabled).toBe(false);
    expect(ordersService.list).toHaveBeenCalledTimes(1);
  });

  it('clears the previous notice on a new action', async () => {
    await create();
    await prepareChange();
    await click(dialog().querySelector<HTMLButtonElement>('button.primary')!);
    expect(el.querySelector('.success')).not.toBeNull();

    await click(rowCheckbox(3));

    expect(el.querySelector('.success')).toBeNull();
  });

  it('clears selection and messages after a page change', async () => {
    ordersService.bulkChangeStatus.mockReturnValue(
      throwError(() => new HttpErrorResponse({ status: 422, error: { message: 'Chyba.' } })),
    );
    await create();
    await prepareChange();
    await click(dialog().querySelector<HTMLButtonElement>('button.primary')!);
    expect(el.querySelector('.error')).not.toBeNull();

    const pageButton = Array.from(
      el.querySelectorAll<HTMLButtonElement>('.pagination button'),
    ).find((b) => b.textContent?.trim() === '2')!;
    await click(pageButton);

    expect(ordersService.list).toHaveBeenLastCalledWith(expect.objectContaining({ page: 2 }));
    expect(el.querySelector('.error')).toBeNull();
    expect(bulkBar()).toBeNull();
  });

  it('clears selection and messages after applying the filter', async () => {
    await create();
    await prepareChange();
    await click(dialog().querySelector<HTMLButtonElement>('button.primary')!);
    await click(rowCheckbox(1));
    await chooseStatus('Hotová');
    await click(changeButton());
    expect(dialog().open).toBe(true);
    await click(
      Array.from(dialog().querySelectorAll('button')).find(
        (b) => b.textContent?.trim() === 'Zrušit',
      )!,
    );
    expect(bulkBar()).not.toBeNull();

    const search = el.querySelector<HTMLInputElement>('input[name="q"]')!;
    search.value = 'web';
    search.dispatchEvent(new Event('input'));
    el.querySelector('form.filters')!.dispatchEvent(new Event('submit'));
    await fixture.whenStable();

    expect(ordersService.list).toHaveBeenLastCalledWith(expect.objectContaining({ q: 'web' }));
    expect(bulkBar()).toBeNull();
    expect(el.querySelector('.success')).toBeNull();
  });
});
