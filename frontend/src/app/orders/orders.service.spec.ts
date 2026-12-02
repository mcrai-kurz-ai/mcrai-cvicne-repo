import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { OrdersService } from './orders.service';

describe('OrdersService', () => {
  let service: OrdersService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(OrdersService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('sends only filled filter params', () => {
    service.list({ page: 2, perPage: 20, q: 'web', clientId: null }).subscribe();

    const req = http.expectOne((r) => r.url === '/api/orders');
    expect(req.request.params.get('page')).toBe('2');
    expect(req.request.params.get('perPage')).toBe('20');
    expect(req.request.params.get('q')).toBe('web');
    expect(req.request.params.has('clientId')).toBe(false);
    expect(req.request.params.has('assignedTo')).toBe(false);
    req.flush({ items: [], total: 0, page: 2, perPage: 20, pages: 0 });
  });

  it('posts bulk status change', () => {
    let changed: number | undefined;
    service.bulkChangeStatus([3, 1], 'done').subscribe((r) => (changed = r.changed));

    const req = http.expectOne('/api/orders/bulk-status');
    expect(req.request.method).toBe('POST');
    expect(req.request.body).toEqual({ ids: [3, 1], status: 'done' });
    req.flush({ changed: 2 });

    expect(changed).toBe(2);
  });

  it('unwraps notes from the response', () => {
    let texts: string[] = [];
    service.notes(5).subscribe((notes) => (texts = notes.map((n) => n.text)));

    http
      .expectOne('/api/orders/5/notes')
      .flush({ items: [{ id: 1, text: 'Ahoj', createdAt: '2026-12-01 10:00:00', author: null }] });

    expect(texts).toEqual(['Ahoj']);
  });
});
