import { HttpErrorResponse } from '@angular/common/http';
import { TestBed } from '@angular/core/testing';
import { provideRouter, Router } from '@angular/router';
import { RouterTestingHarness } from '@angular/router/testing';
import { of, throwError } from 'rxjs';
import { ClientsService } from '../../clients/clients.service';
import { AuthService } from '../../core/auth.service';
import { OrderListFilter } from '../order.model';
import { OrdersService } from '../orders.service';
import { OrderList } from './order-list';

describe('OrderList', () => {
  let harness: RouterTestingHarness;
  let ordersService: { list: ReturnType<typeof vi.fn> };

  const emptyPage = { items: [], total: 0, page: 1, perPage: 20, pages: 0 };

  beforeEach(async () => {
    ordersService = { list: vi.fn(() => of(emptyPage)) };

    TestBed.configureTestingModule({
      providers: [
        provideRouter([{ path: 'orders', component: OrderList }]),
        { provide: OrdersService, useValue: ordersService },
        { provide: ClientsService, useValue: { getAllClients: () => of([]) } },
        { provide: AuthService, useValue: { user: () => ({ id: 7 }) } },
      ],
    });
    harness = await RouterTestingHarness.create();
  });

  async function settle(): Promise<void> {
    await harness.fixture.whenStable();
    harness.detectChanges();
    await harness.fixture.whenStable();
  }

  async function open(url: string): Promise<HTMLElement> {
    await harness.navigateByUrl(url, OrderList);
    await settle();
    return harness.routeNativeElement as HTMLElement;
  }

  function lastFilter(): OrderListFilter {
    return ordersService.list.mock.lastCall![0] as OrderListFilter;
  }

  function currentQuery(): Record<string, string> {
    const router = TestBed.inject(Router);
    return { ...router.parseUrl(router.url).queryParams } as Record<string, string>;
  }

  async function setValue(el: HTMLElement, selector: string, value: string): Promise<void> {
    const input = el.querySelector<HTMLInputElement | HTMLSelectElement>(selector)!;
    if (input instanceof HTMLSelectElement) {
      const option = Array.from(input.options).find((o) => o.textContent?.trim() === value)!;
      input.value = option.value;
      input.dispatchEvent(new Event('change'));
    } else {
      input.value = value;
      input.dispatchEvent(new Event('input'));
    }
    await settle();
  }

  async function submit(el: HTMLElement): Promise<void> {
    el.querySelector('form')!.dispatchEvent(new Event('submit'));
    await settle();
  }

  it('renders status select with "Všechny stavy" and status labels', async () => {
    const el = await open('/orders');

    const options = Array.from(el.querySelectorAll('select[name="status"] option')).map((o) =>
      o.textContent?.trim(),
    );
    expect(options).toEqual(['Všechny stavy', 'Nová', 'Rozpracovaná', 'Hotová', 'Zrušená']);
    expect(el.querySelector('input[name="createdFrom"][type="date"]')).not.toBeNull();
    expect(el.querySelector('input[name="createdTo"][type="date"]')).not.toBeNull();
  });

  it('loads filter from the URL (survives page reload)', async () => {
    const el = await open(
      '/orders?status=in_progress&createdFrom=2026-11-01&createdTo=2026-11-30&page=3',
    );

    expect(lastFilter()).toMatchObject({
      page: 3,
      status: 'in_progress',
      createdFrom: '2026-11-01',
      createdTo: '2026-11-30',
    });
    expect(
      el
        .querySelector<HTMLSelectElement>('select[name="status"]')!
        .selectedOptions[0].textContent!.trim(),
    ).toBe('Rozpracovaná');
    expect(el.querySelector<HTMLInputElement>('input[name="createdFrom"]')!.value).toBe(
      '2026-11-01',
    );
    expect(el.querySelector<HTMLInputElement>('input[name="createdTo"]')!.value).toBe('2026-11-30');
  });

  it('ignores an unknown status in the URL', async () => {
    await open('/orders?status=foo');

    expect(lastFilter().status).toBeNull();
  });

  it('writes filter to the URL and returns to the first page', async () => {
    const el = await open('/orders?page=3');

    await setValue(el, 'select[name="status"]', 'Hotová');
    await setValue(el, 'input[name="createdFrom"]', '2026-11-01');
    await setValue(el, 'input[name="createdTo"]', '2026-11-30');
    await submit(el);

    expect(currentQuery()).toEqual({
      status: 'done',
      createdFrom: '2026-11-01',
      createdTo: '2026-11-30',
    });
    expect(lastFilter()).toMatchObject({
      page: 1,
      status: 'done',
      createdFrom: '2026-11-01',
      createdTo: '2026-11-30',
    });
  });

  it('clears the filter with "Zrušit filtr"', async () => {
    const el = await open('/orders?status=new&createdFrom=2026-11-01&createdTo=2026-11-30&q=web');

    const reset = Array.from(el.querySelectorAll('button')).find(
      (b) => b.textContent?.trim() === 'Zrušit filtr',
    )!;
    reset.click();
    await settle();

    expect(currentQuery()).toEqual({});
    expect(lastFilter()).toMatchObject({
      page: 1,
      status: null,
      createdFrom: undefined,
      createdTo: undefined,
    });
    expect(el.querySelector<HTMLInputElement>('input[name="createdFrom"]')!.value).toBe('');
  });

  it('does not apply a date range where "od" is after "do"', async () => {
    const el = await open('/orders');
    const callsBefore = ordersService.list.mock.calls.length;

    await setValue(el, 'input[name="createdFrom"]', '2026-11-30');
    await setValue(el, 'input[name="createdTo"]', '2026-11-01');
    await submit(el);

    expect(currentQuery()).toEqual({});
    expect(ordersService.list.mock.calls.length).toBe(callsBefore);
    expect(el.textContent).toContain('nesmí být později');
  });

  it('shows validation errors returned by the API (422)', async () => {
    ordersService.list.mockReturnValue(
      throwError(
        () =>
          new HttpErrorResponse({
            status: 422,
            error: { message: 'Neplatný filtr.', errors: { status: 'Neznámý stav.' } },
          }),
      ),
    );

    const el = await open('/orders?createdFrom=2026-13-45');

    expect(el.textContent).toContain('Neplatný filtr.');
    expect(el.textContent).toContain('Neznámý stav.');
  });
});
