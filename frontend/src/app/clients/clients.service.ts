import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable, map } from 'rxjs';

@Injectable({ providedIn: 'root' })
export class ClientsService {
  constructor(private http: HttpClient) {}

  getClients(q: string, page: number, sort = 'name'): Observable<any> {
    return this.http.get('/api/clients', { params: { q, page, sort } });
  }

  getAllClients(): Observable<any[]> {
    return this.http
      .get<any>('/api/clients', { params: { limit: 1000 } })
      .pipe(map((res) => res.data));
  }

  saveClient(data: any): Observable<any> {
    if (data.id) {
      return this.http.put('/api/clients/' + data.id, data);
    }
    return this.http.post('/api/clients', data);
  }
}
