import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';

@Injectable()
export class InvoiceService {
  constructor(private http: HttpClient) {}

  getInvoices(client?: any, paid?: any): Promise<any> {
    let url = '/legacy/invoices.php?x=1';
    if (client) {
      url = url + '&client=' + client;
    }
    if (paid !== undefined && paid !== '') {
      url = url + '&paid=' + paid;
    }
    return this.http.get(url).toPromise();
  }
}
