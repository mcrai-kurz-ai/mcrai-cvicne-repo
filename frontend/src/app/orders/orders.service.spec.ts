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
    expect(req.request.params.has('status')).toBe(false);
    expect(req.request.params.has('createdFrom')).toBe(false);
    expect(req.request.params.has('createdTo')).toBe(false);
    req.flush({ items: [], total: 0, page: 2, perPage: 20, pages: 0 });
  });

  it('sends status and created date range params', () => {
    service
      .list({
        page: 1,
        perPage: 20,
        status: 'in_progress',
        createdFrom: '2026-11-01',
        createdTo: '2026-11-30',
      })
      .subscribe();

    const req = http.expectOne((r) => r.url === '/api/orders');
    expect(req.request.params.get('status')).toBe('in_progress');
    expect(req.request.params.get('createdFrom')).toBe('2026-11-01');
    expect(req.request.params.get('createdTo')).toBe('2026-11-30');
    req.flush({ items: [], total: 0, page: 1, perPage: 20, pages: 0 });
  });

  it('skips empty status and dates', () => {
    service
      .list({ page: 1, perPage: 20, status: null, createdFrom: '', createdTo: null })
      .subscribe();

    const req = http.expectOne((r) => r.url === '/api/orders');
    expect(req.request.params.has('status')).toBe(false);
    expect(req.request.params.has('createdFrom')).toBe(false);
    expect(req.request.params.has('createdTo')).toBe(false);
    req.flush({ items: [], total: 0, page: 1, perPage: 20, pages: 0 });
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
