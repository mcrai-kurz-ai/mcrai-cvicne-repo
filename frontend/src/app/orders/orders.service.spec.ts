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

  it('exports filtered orders as CSV without paging params', () => {
    let blob: Blob | null = null;
    service.exportCsv({ q: 'web', clientId: 3, assignedTo: null }).subscribe((b) => (blob = b));

    const req = http.expectOne((r) => r.url === '/api/orders/export');
    expect(req.request.method).toBe('GET');
    expect(req.request.responseType).toBe('blob');
    expect(req.request.params.get('q')).toBe('web');
    expect(req.request.params.get('clientId')).toBe('3');
    expect(req.request.params.has('assignedTo')).toBe(false);
    expect(req.request.params.has('page')).toBe(false);
    expect(req.request.params.has('perPage')).toBe(false);
    const csv = new Blob(['number;title\n'], { type: 'text/csv' });
    req.flush(csv);

    expect(blob).toBe(csv);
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
