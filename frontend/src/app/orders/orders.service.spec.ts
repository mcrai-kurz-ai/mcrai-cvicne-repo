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

  it('exports CSV with the list filters but without paging', () => {
    let received: Blob | undefined;
    service
      .exportCsv({ page: 3, perPage: 50, q: 'web', clientId: 4, assignedTo: 7 })
      .subscribe((blob) => (received = blob));

    const req = http.expectOne((r) => r.url === '/api/orders/export');
    expect(req.request.method).toBe('GET');
    expect(req.request.responseType).toBe('blob');
    expect(req.request.params.get('q')).toBe('web');
    expect(req.request.params.get('clientId')).toBe('4');
    expect(req.request.params.get('assignedTo')).toBe('7');
    expect(req.request.params.has('page')).toBe(false);
    expect(req.request.params.has('perPage')).toBe(false);

    const csv = new Blob(['id;cislo\n1;ZAK-1\n'], { type: 'text/csv' });
    req.flush(csv);
    expect(received).toBe(csv);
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
